"""Category classification tests with injected embeddings; no model download."""

from __future__ import annotations

import json
from pathlib import Path

from fastapi.testclient import TestClient
import numpy as np
import pytest

from app.categorizer import CategoryClassifier, CategorizerError, PrototypeSet
from app.main import create_app


PROTOTYPES = {
    "schema_version": "1.0.0",
    "version": "test-1",
    "categories": [
        {
            "slug": "kesehatan",
            "label": "Kesehatan",
            "prototypes": ["Vaksin baru disebut berbahaya.", "Obat herbal diklaim menyembuhkan."],
        },
        {
            "slug": "bencana-cuaca",
            "label": "Bencana & Cuaca",
            "prototypes": ["Gempa besar disebut akan terjadi.", "Tsunami dikabarkan menerjang pantai."],
        },
        {
            "slug": "ekonomi-keuangan",
            "label": "Ekonomi & Keuangan",
            "prototypes": ["Pajak kendaraan disebut dihapus.", "Harga bahan pokok naik dua kali."],
        },
        {
            "slug": "lainnya",
            "label": "Lainnya",
            "prototypes": ["Pesan berantai tanpa konteks jelas."],
        },
    ],
}


def write_prototypes(directory: Path, payload: dict | None = None) -> Path:
    path = directory / "category_prototypes.json"
    path.write_text(json.dumps(payload or PROTOTYPES), encoding="utf-8")
    return path


class KeywordEmbedding:
    """Deterministic 4-dim backend keyed on a single keyword per axis."""

    dimension = 4

    def encode(self, texts: list[str]) -> np.ndarray:
        vectors = []
        for text in texts:
            lower = text.lower()
            axes = [
                any(word in lower for word in ("vaksin", "obat", "kesehatan")),
                any(word in lower for word in ("gempa", "tsunami", "cuaca")),
                any(word in lower for word in ("pajak", "harga", "ekonomi")),
            ]
            vector = [1.0 if hit else 0.0 for hit in axes]
            if not any(axes):
                vector.append(1.0)  # the "lainnya" axis
            else:
                vector.append(0.0)
            vectors.append(vector)
        return np.asarray(vectors, dtype=np.float32)


def test_classifier_returns_best_category_score_and_margin(tmp_path: Path) -> None:
    path = write_prototypes(tmp_path)
    classifier = CategoryClassifier(PrototypeSet.load(path), KeywordEmbedding())

    result = classifier.classify("Vaksin baru disebut berbahaya bagi anak.")

    assert result.category == "kesehatan"
    assert result.score == pytest.approx(1.0)
    assert 0.0 <= result.margin <= 2.0
    assert result.version == "test-1"


def test_classifier_is_deterministic(tmp_path: Path) -> None:
    path = write_prototypes(tmp_path)
    classifier = CategoryClassifier(PrototypeSet.load(path), KeywordEmbedding())

    first = classifier.classify("Gempa besar disebut akan terjadi besok.")
    second = classifier.classify("Gempa besar disebut akan terjadi besok.")

    assert first == second


def test_classifier_falls_back_to_lainnya_below_the_min_score(tmp_path: Path) -> None:
    path = write_prototypes(tmp_path)
    classifier = CategoryClassifier(
        PrototypeSet.load(path), KeywordEmbedding(), min_score=0.95, min_margin=0.0
    )

    # Matches two axes equally: the best raw score is ~0.707, below the 0.95 floor.
    result = classifier.classify("Vaksin disebut terkait gempa besar.")

    assert result.category == "lainnya"
    assert result.score < 0.95


def test_classifier_falls_back_to_lainnya_below_the_margin(tmp_path: Path) -> None:
    path = write_prototypes(tmp_path)
    classifier = CategoryClassifier(
        PrototypeSet.load(path), KeywordEmbedding(), min_score=0.0, min_margin=0.9
    )

    result = classifier.classify("Vaksin disebut terkait gempa besar.")  # tied on two axes

    assert result.category == "lainnya"


def test_classifier_without_thresholds_returns_the_best_match(tmp_path: Path) -> None:
    path = write_prototypes(tmp_path)
    classifier = CategoryClassifier(PrototypeSet.load(path), KeywordEmbedding())

    result = classifier.classify("Pajak kendaraan disebut dihapus tahun ini.")

    assert result.category == "ekonomi-keuangan"
    assert result.score == pytest.approx(1.0)


def test_aggregation_can_be_mean_or_max(tmp_path: Path) -> None:
    path = write_prototypes(tmp_path)
    prototypes = PrototypeSet.load(path)

    mean = CategoryClassifier(prototypes, KeywordEmbedding(), aggregate="mean")
    maximum = CategoryClassifier(prototypes, KeywordEmbedding(), aggregate="max")

    text = "Obat herbal diklaim menyembuhkan penyakit."
    assert mean.classify(text).score == pytest.approx(1.0)
    assert maximum.classify(text).score == pytest.approx(1.0)

    with pytest.raises(CategorizerError):
        CategoryClassifier(prototypes, KeywordEmbedding(), aggregate="median")


def test_prototype_set_rejects_malformed_files(tmp_path: Path) -> None:
    broken = tmp_path / "category_prototypes.json"

    broken.write_text("{not json}", encoding="utf-8")
    with pytest.raises(CategorizerError):
        PrototypeSet.load(broken)

    broken.write_text(json.dumps({"version": "1", "categories": []}), encoding="utf-8")
    with pytest.raises(CategorizerError):
        PrototypeSet.load(broken)

    broken.write_text(
        json.dumps({"version": "1", "categories": [{"slug": "x", "prototypes": []}]}),
        encoding="utf-8",
    )
    with pytest.raises(CategorizerError):
        PrototypeSet.load(broken)

    with pytest.raises(CategorizerError):
        PrototypeSet.load(tmp_path / "missing.json")


def test_categorize_endpoint_returns_the_contract(tmp_path: Path) -> None:
    prototypes_path = write_prototypes(tmp_path)
    app = create_app(
        embedding_factory=KeywordEmbedding,
        category_prototypes_path=prototypes_path,
    )

    with TestClient(app) as client:
        response = client.post("/categorize", json={"text": "Vaksin baru disebut berbahaya."})

    assert response.status_code == 200
    body = response.json()
    assert set(body) == {"category", "score", "margin", "version"}
    assert body["category"] == "kesehatan"
    assert body["version"] == "test-1"
    assert -1.0 <= body["score"] <= 1.0
    assert 0.0 <= body["margin"] <= 2.0


def test_categorize_endpoint_applies_configured_thresholds(tmp_path: Path) -> None:
    prototypes_path = write_prototypes(tmp_path)
    app = create_app(
        embedding_factory=KeywordEmbedding,
        category_prototypes_path=prototypes_path,
        category_min_score=0.95,
        category_min_margin=0.5,
    )

    with TestClient(app) as client:
        matched = client.post("/categorize", json={"text": "Gempa besar disebut terjadi."})
        unknown = client.post("/categorize", json={"text": "Teks tanpa kata kunci."})

    assert matched.json()["category"] == "bencana-cuaca"
    assert unknown.json()["category"] == "lainnya"


def test_categorize_request_validation_matches_retrieve(tmp_path: Path) -> None:
    prototypes_path = write_prototypes(tmp_path)
    app = create_app(
        embedding_factory=KeywordEmbedding,
        category_prototypes_path=prototypes_path,
    )

    with TestClient(app) as client:
        for payload in (
            {},
            {"text": ""},
            {"text": "   "},
            {"text": "x" * 4001},
            {"text": "vaksin", "top_k": 3},
            {"text": "vaksin", "prototypes_path": "/etc/passwd"},
            {"text": 123},
        ):
            assert client.post("/categorize", json=payload).status_code == 422, payload

        # Trimmed text within the limit is accepted, and Unicode survives.
        assert client.post("/categorize", json={"text": "  vaksin  "}).status_code == 200
        unicode = client.post(
            "/categorize", json={"text": "Obat herbal “ajaib” diklaim menyembuhkan — vaksin."}
        )
        assert unicode.status_code == 200
        assert unicode.json()["category"] == "kesehatan"


def test_categorize_is_unavailable_without_a_prototype_file(tmp_path: Path) -> None:
    app = create_app(
        embedding_factory=KeywordEmbedding,
        category_prototypes_path=tmp_path / "missing.json",
    )

    with TestClient(app) as client:
        response = client.post("/categorize", json={"text": "vaksin"})
        # Retrieval is unaffected by a missing categorization asset.
        assert client.get("/health/ready").status_code == 200
        assert client.post("/retrieve", json={"text": "alpha"}).status_code in (200, 503)

    assert response.status_code == 503
    assert response.json() == {"detail": "categorization_unavailable"}


def test_retrieve_contract_is_unchanged(tmp_path: Path) -> None:
    prototypes_path = write_prototypes(tmp_path)
    app = create_app(
        embedding_factory=KeywordEmbedding,
        category_prototypes_path=prototypes_path,
    )

    with TestClient(app) as client:
        response = client.post("/retrieve", json={"text": "vaksin", "top_k": 3})

    assert response.status_code == 200
    assert set(response.json()) == {"results"}
