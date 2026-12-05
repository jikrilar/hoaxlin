"""Nearest-prototype news category classification.

The categorizer reuses the retrieval service's pinned embedding model, so it
adds no dependency, no network call, and no model download. Prototype sentences
come from `category_prototypes.json`, generated from `config/news_categories.php`
by `scripts/export_category_prototypes.py`; this module never invents wording.

Category is an automatic estimate, never a fact. When the best cosine score or
the gap to the runner-up is below a configured threshold, the result falls back
to `lainnya` instead of guessing.
"""

from __future__ import annotations

from dataclasses import dataclass
import json
from pathlib import Path

import numpy as np

from app.embedding import EmbeddingBackend


FALLBACK_CATEGORY = "lainnya"
SUPPORTED_AGGREGATES = ("max", "mean")


class CategorizerError(RuntimeError):
    """The prototype set or the embedding output violates the contract."""


@dataclass(frozen=True)
class CategoryPrototype:
    slug: str
    label: str
    prototypes: tuple[str, ...]


@dataclass(frozen=True)
class PrototypeSet:
    version: str
    categories: tuple[CategoryPrototype, ...]

    @classmethod
    def load(cls, path: Path) -> "PrototypeSet":
        try:
            payload = json.loads(Path(path).read_text(encoding="utf-8"))
        except (OSError, UnicodeError, ValueError) as exc:
            raise CategorizerError("prototype_set_unreadable") from exc

        if not isinstance(payload, dict):
            raise CategorizerError("prototype_set_malformed")

        version = payload.get("version")
        if not isinstance(version, str) or not version.strip():
            raise CategorizerError("prototype_set_malformed")

        raw_categories = payload.get("categories")
        if not isinstance(raw_categories, list) or not raw_categories:
            raise CategorizerError("prototype_set_malformed")

        categories: list[CategoryPrototype] = []
        seen: set[str] = set()
        for entry in raw_categories:
            if not isinstance(entry, dict):
                raise CategorizerError("prototype_set_malformed")
            slug = entry.get("slug")
            label = entry.get("label")
            prototypes = entry.get("prototypes")
            if not isinstance(slug, str) or not slug.strip() or slug in seen:
                raise CategorizerError("prototype_set_malformed")
            if not isinstance(label, str) or not label.strip():
                raise CategorizerError("prototype_set_malformed")
            if not isinstance(prototypes, list) or not prototypes:
                raise CategorizerError("prototype_set_malformed")
            if not all(isinstance(item, str) and item.strip() for item in prototypes):
                raise CategorizerError("prototype_set_malformed")
            seen.add(slug)
            categories.append(
                CategoryPrototype(
                    slug=slug.strip(),
                    label=label.strip(),
                    prototypes=tuple(item.strip() for item in prototypes),
                )
            )

        if not any(category.slug == FALLBACK_CATEGORY for category in categories):
            raise CategorizerError("prototype_set_missing_fallback")

        return cls(version=version.strip(), categories=tuple(categories))


@dataclass(frozen=True)
class CategoryResult:
    category: str
    score: float
    margin: float
    version: str


class CategoryClassifier:
    """Cosine similarity between the query and each category's prototypes."""

    def __init__(
        self,
        prototype_set: PrototypeSet,
        embedder: EmbeddingBackend,
        *,
        aggregate: str = "max",
        min_score: float = 0.0,
        min_margin: float = 0.0,
    ) -> None:
        if aggregate not in SUPPORTED_AGGREGATES:
            raise CategorizerError("unsupported_aggregate")
        if not isinstance(embedder.dimension, int) or embedder.dimension < 1:
            raise CategorizerError("invalid_dimension")

        self._prototype_set = prototype_set
        self._embedder = embedder
        self._aggregate = aggregate
        self._min_score = float(min_score)
        self._min_margin = float(min_margin)
        self._dimension = embedder.dimension

        slugs: list[str] = []
        texts: list[str] = []
        sizes: list[int] = []
        for category in prototype_set.categories:
            slugs.append(category.slug)
            texts.extend(category.prototypes)
            sizes.append(len(category.prototypes))

        matrix = self._normalize(embedder.encode(texts), len(texts))
        self._slugs = tuple(slugs)
        self._sizes = tuple(sizes)
        self._matrix = matrix

    @property
    def version(self) -> str:
        return self._prototype_set.version

    def classify(self, text: str) -> CategoryResult:
        query = self._normalize(self._embedder.encode([text]), 1)[0]
        similarities = self._matrix @ query

        scores: list[tuple[str, float]] = []
        offset = 0
        for slug, size in zip(self._slugs, self._sizes):
            window = similarities[offset : offset + size]
            offset += size
            value = float(window.max()) if self._aggregate == "max" else float(window.mean())
            scores.append((slug, float(np.clip(value, -1.0, 1.0))))

        ranked = sorted(scores, key=lambda item: (-item[1], item[0]))
        best_slug, best_score = ranked[0]
        runner_up = ranked[1][1] if len(ranked) > 1 else -1.0
        margin = float(max(0.0, best_score - runner_up))

        if best_score < self._min_score or margin < self._min_margin:
            best_slug = FALLBACK_CATEGORY

        return CategoryResult(
            category=best_slug,
            score=best_score,
            margin=margin,
            version=self._prototype_set.version,
        )

    def _normalize(self, value: object, rows: int) -> np.ndarray:
        try:
            vectors = np.asarray(value, dtype=np.float32)
        except (TypeError, ValueError) as exc:
            raise CategorizerError("malformed_vectors") from exc
        if vectors.shape != (rows, self._dimension) or not np.isfinite(vectors).all():
            raise CategorizerError("malformed_vectors")
        lengths = np.linalg.norm(vectors, axis=1)
        if not np.isfinite(lengths).all() or np.any(lengths <= 0):
            raise CategorizerError("malformed_vectors")
        return vectors / lengths[:, np.newaxis]
