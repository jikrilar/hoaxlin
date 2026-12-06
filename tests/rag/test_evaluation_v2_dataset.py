"""Structural contracts for the evaluation-v2 query set.

Judgments are DRAFT (E-5), so these tests only enforce schema, coverage and
provenance. They deliberately do not assert any metric value.
"""

from __future__ import annotations

import hashlib
import json
from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[2]
DATASET = ROOT / "datasets/rag/evaluation-v2"
CORPUS = ROOT / "datasets/rag/knowledge-base-v1.2.0"


def load_queries() -> list[dict]:
    return [
        json.loads(line)
        for line in (DATASET / "queries.jsonl").read_text(encoding="utf-8").splitlines()
        if line.strip()
    ]


def corpus_ids() -> set[str]:
    return {
        json.loads(line)["id"]
        for line in (CORPUS / "documents.jsonl").read_text(encoding="utf-8").splitlines()
        if line.strip()
    }


class EvaluationV2Test(unittest.TestCase):
    def test_manifest_binds_the_v12_corpus(self) -> None:
        manifest = json.loads((DATASET / "manifest.json").read_text(encoding="utf-8"))
        self.assertEqual("2.0.0", manifest["version"])
        self.assertEqual("2.0.0", manifest["schema_version"])
        self.assertEqual("2.0.0", manifest["evaluation_script_version"])
        self.assertEqual("../knowledge-base-v1.2.0", manifest["corpus"]["path"])
        self.assertEqual("1.2.0", manifest["corpus"]["version"])

        digest = hashlib.sha256((DATASET / "queries.jsonl").read_bytes()).hexdigest()
        self.assertEqual(digest, manifest["queries"]["sha256"])
        self.assertEqual(len(load_queries()), manifest["query_count"])

    def test_corpus_checksum_matches_the_bound_snapshot(self) -> None:
        manifest = json.loads((DATASET / "manifest.json").read_text(encoding="utf-8"))
        digest = hashlib.sha256((CORPUS / "documents.jsonl").read_bytes()).hexdigest()
        self.assertEqual(digest, manifest["corpus"]["documents_sha256"])

    def test_every_query_judges_every_corpus_document(self) -> None:
        known = corpus_ids()
        for record in load_queries():
            self.assertTrue(record["judgments_complete"], record["id"])
            self.assertEqual(known, set(record["judgments"]), record["id"])
            for grade in record["judgments"].values():
                self.assertIn(grade, (0, 2, 3), record["id"])

    def test_answerable_flag_follows_the_grades(self) -> None:
        for record in load_queries():
            relevant = [g for g in record["judgments"].values() if g >= 2]
            self.assertEqual(bool(relevant), record["answerable"], record["id"])

    def test_negative_queries_are_at_least_thirty_percent(self) -> None:
        queries = load_queries()
        negative = sum(1 for q in queries if not q["answerable"])
        self.assertGreaterEqual(len(queries), 120)
        self.assertGreaterEqual(negative / len(queries), 0.30)

    def test_ids_and_queries_are_unique(self) -> None:
        queries = load_queries()
        self.assertEqual(len(queries), len({q["id"] for q in queries}))
        self.assertEqual(len(queries), len({q["query"] for q in queries}))

    def test_status_is_draft_until_the_owner_approves(self) -> None:
        review = (DATASET / "relevance-review.md").read_text(encoding="utf-8")
        self.assertIn("DRAFT", review)
        self.assertIn("E-5", review)


if __name__ == "__main__":
    unittest.main()
