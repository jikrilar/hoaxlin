"""The category evaluator must stay importable and honest about its inputs."""

from __future__ import annotations

import importlib.util
import json
from pathlib import Path
import sys
import types
import unittest

import numpy as np

ROOT = Path(__file__).resolve().parents[2]
SCRIPT = ROOT / "scripts/evaluate_news_categories.py"


class _Stub:
    """Minimal stand-in so the script imports without torch or a model download."""

    class CategoryResult:
        def __init__(self, category: str, score: float, margin: float, version: str) -> None:
            self.category = category
            self.score = score
            self.margin = margin
            self.version = version

    class CategoryClassifier:
        def __init__(self, prototypes, embedder, *, aggregate="max", min_score=0.0, min_margin=0.0):
            self.version = "test"
            self._categories = ["kesehatan", "lainnya"]

        def classify(self, text: str):
            slug = self._categories[0] if "vaksin" in text.lower() else self._categories[-1]
            return _Stub.CategoryResult(slug, 0.5, 0.1, "test")

    class PrototypeSet:
        @classmethod
        def load(cls, path):
            return types.SimpleNamespace(
                categories=[types.SimpleNamespace(slug=s) for s in ("kesehatan", "lainnya")]
            )

    class Embedding:
        dimension = 4

        def encode(self, texts):
            return np.zeros((len(texts), 4), dtype=np.float32)


def load_module():
    app = types.ModuleType("app")
    app.__path__ = []
    for name in ("categorizer", "config", "embedding"):
        module = types.ModuleType(f"app.{name}")
        sys.modules[f"app.{name}"] = module
    sys.modules["app"] = app
    sys.modules["app.categorizer"].CategoryClassifier = _Stub.CategoryClassifier
    sys.modules["app.categorizer"].PrototypeSet = _Stub.PrototypeSet
    sys.modules["app.config"].CATEGORY_PROTOTYPES_PATH = Path("unused.json")
    sys.modules["app.embedding"].SentenceTransformerEmbedding = _Stub.Embedding

    spec = importlib.util.spec_from_file_location("evaluate_news_categories", SCRIPT)
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


class EvaluateNewsCategoriesTest(unittest.TestCase):
    def setUp(self) -> None:
        self.module = load_module()
        self.rows = [
            {"id": "a", "category": "kesehatan", "query": "vaksin baru berbahaya"},
            {"id": "b", "category": "lainnya", "query": "kabar tanpa topik jelas"},
            {"id": "c", "category": "pendidikan", "query": "kabar tanpa topik jelas"},
        ]

    def test_per_category_counts_and_confusion(self) -> None:
        result = self.module.evaluate(self.rows, _Stub.CategoryClassifier(None, None))
        self.assertEqual(3, result["query_count"])
        self.assertEqual(2, result["correct"])
        self.assertEqual(round(2 / 3, 6), result["accuracy"])
        self.assertEqual({"kesehatan": 1}, result["confusion"]["kesehatan"])
        self.assertEqual({"lainnya": 1}, result["confusion"]["lainnya"])
        self.assertEqual({"lainnya": 1}, result["confusion"]["pendidikan"])
        self.assertEqual(0.0, result["per_category"]["pendidikan"]["accuracy"])

    def test_fallback_rate_counts_only_the_fallback_slug(self) -> None:
        result = self.module.evaluate(self.rows, _Stub.CategoryClassifier(None, None))
        self.assertEqual(round(2 / 3, 6), result["fallback_rate"])

    def test_loader_rejects_duplicate_ids(self) -> None:
        import tempfile

        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory)
            (path / "queries.jsonl").write_text(
                "\n".join(json.dumps(r) for r in [self.rows[0], self.rows[0]]), encoding="utf-8"
            )
            with self.assertRaises(self.module.EvaluationError):
                self.module.load_queries(path)

    def test_loader_rejects_a_missing_field(self) -> None:
        import tempfile

        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory)
            (path / "queries.jsonl").write_text(json.dumps({"id": "x", "query": "q"}), encoding="utf-8")
            with self.assertRaises(self.module.EvaluationError):
                self.module.load_queries(path)


if __name__ == "__main__":
    unittest.main()
