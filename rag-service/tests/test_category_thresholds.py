"""Configured category thresholds must reach the live classifier.

The values come from the owner-approved evaluation in
`reports/revisi-client/category-eval/report.md`; the module-level app must pick
them up from the environment, not from a hard-coded default.
"""

from __future__ import annotations

import importlib
import sys
from pathlib import Path

from fastapi.testclient import TestClient
import numpy as np

ROOT = Path(__file__).resolve().parents[2]


def _write_prototypes(tmp_path: Path) -> Path:
    path = tmp_path / "prototypes.json"
    path.write_text(
        '{"schema_version":"1.0.0","version":"t1","categories":['
        '{"slug":"kesehatan","label":"Kesehatan","prototypes":["vaksin berbahaya"]},'
        '{"slug":"bencana-cuaca","label":"Bencana","prototypes":["gempa besar"]},'
        '{"slug":"lainnya","label":"Lainnya","prototypes":["kabar tanpa topik"]}'
        "]}",
        encoding="utf-8",
    )
    return path


class KeywordEmbedding:
    dimension = 3

    def encode(self, texts):
        rows = []
        for text in texts:
            lowered = text.lower()
            rows.append(
                [
                    1.0 if "vaksin" in lowered else 0.0,
                    1.0 if "gempa" in lowered else 0.0,
                    1.0 if "kabar" in lowered else 0.0,
                ]
            )
        return np.asarray(rows, dtype=np.float32)


def _reload_main(monkeypatch, tmp_path: Path, **env: str):
    for key, value in env.items():
        monkeypatch.setenv(key, value)
    monkeypatch.setattr("app.main.SentenceTransformerEmbedding", KeywordEmbedding)
    monkeypatch.setattr("app.main.CATEGORY_PROTOTYPES_PATH", _write_prototypes(tmp_path))
    monkeypatch.setattr(
        "app.main.KNOWLEDGE_BASE_DIRECTORY",
        ROOT / "datasets/rag/knowledge-base-v1.2.0",
    )
    import app.main as main

    return importlib.reload(main)


def test_environment_sets_the_category_margin(monkeypatch, tmp_path):
    main = _reload_main(
        monkeypatch,
        tmp_path,
        CATEGORY_MIN_MARGIN="0.02",
        CATEGORY_MIN_SCORE="0.0",
    )
    assert main.CATEGORY_MIN_MARGIN == 0.02

    app = main.create_app(
        embedding_factory=KeywordEmbedding,
        category_prototypes_path=_write_prototypes(tmp_path),
        category_min_margin=main.CATEGORY_MIN_MARGIN,
        category_min_score=main.CATEGORY_MIN_SCORE,
    )
    with TestClient(app) as client:
        tied = client.post("/categorize", json={"text": "vaksin dan gempa"})
        clear = client.post("/categorize", json={"text": "vaksin berbahaya"})

    # A tie between two categories has margin 0, below the configured 0.02.
    assert tied.json()["category"] == "lainnya"
    assert clear.json()["category"] == "kesehatan"


def test_missing_environment_keeps_the_conservative_default(monkeypatch, tmp_path):
    monkeypatch.delenv("CATEGORY_MIN_MARGIN", raising=False)
    monkeypatch.delenv("CATEGORY_MIN_SCORE", raising=False)
    main = _reload_main(monkeypatch, tmp_path)
    assert main.CATEGORY_MIN_MARGIN == 0.02
    assert main.CATEGORY_MIN_SCORE == 0.0
