"""Contract checks for the news-category evaluation set.

The labels are pending owner review (E-4); these tests only enforce structure,
provenance and non-leakage, never an accuracy figure.
"""

from __future__ import annotations

import hashlib
import json
from pathlib import Path
import unittest
from urllib.parse import urlsplit

ROOT = Path(__file__).resolve().parents[2]
DATASET = ROOT / "datasets/category-eval-v1"
CONFIG = ROOT / "config/news_categories.php"
CHALLENGE = ROOT / "datasets/challenge"
KB_ROOT = ROOT / "datasets/rag"


def load_queries() -> list[dict]:
    path = DATASET / "queries.jsonl"
    return [json.loads(line) for line in path.read_text(encoding="utf-8").splitlines() if line.strip()]


def config_slugs() -> set[str]:
    text = CONFIG.read_text(encoding="utf-8")
    slugs: set[str] = set()
    for chunk in text.split("'slug' =>"):
        fragment = chunk.strip()
        if fragment.startswith("'"):
            slugs.add(fragment.split("'")[1])
    return slugs


class CategoryEvalDatasetTest(unittest.TestCase):
    def test_every_record_has_the_required_fields(self) -> None:
        for record in load_queries():
            for field in ("id", "category", "query", "source_url", "source_title", "source_published_at"):
                self.assertIsInstance(record.get(field), str, record.get("id"))
                self.assertTrue(record[field].strip(), f"{record['id']}: empty {field}")

    def test_ids_and_sources_are_unique(self) -> None:
        records = load_queries()
        self.assertEqual(len(records), len({r["id"] for r in records}))
        self.assertEqual(len(records), len({r["source_url"] for r in records}))
        self.assertEqual(len(records), len({r["query"] for r in records}))

    def test_labels_use_configured_slugs_only(self) -> None:
        allowed = config_slugs()
        self.assertIn("lainnya", allowed)
        for record in load_queries():
            self.assertIn(record["category"], allowed, record["id"])

    def test_each_category_has_twelve_claims(self) -> None:
        counts: dict[str, int] = {}
        for record in load_queries():
            counts[record["category"]] = counts.get(record["category"], 0) + 1
        self.assertEqual(set(counts), config_slugs())
        for slug, count in counts.items():
            self.assertEqual(12, count, slug)

    def test_sources_are_https_and_dated_in_the_past(self) -> None:
        for record in load_queries():
            parts = urlsplit(record["source_url"])
            self.assertEqual("https", parts.scheme, record["id"])
            self.assertTrue(parts.hostname, record["id"])
            self.assertRegex(record["source_published_at"], r"\A\d{4}-\d{2}-\d{2}\Z")
            self.assertLess(record["source_published_at"], "2026-12-07", record["id"])

    def test_manifest_checksum_matches_the_query_file(self) -> None:
        manifest = json.loads((DATASET / "manifest.json").read_text(encoding="utf-8"))
        digest = hashlib.sha256((DATASET / "queries.jsonl").read_bytes()).hexdigest()
        self.assertEqual(digest, manifest["queries"]["sha256"])
        self.assertEqual(len(load_queries()), manifest["query_count"])

    def test_manifest_records_the_owner_approval(self) -> None:
        manifest = json.loads((DATASET / "manifest.json").read_text(encoding="utf-8"))
        self.assertEqual("APPROVED", manifest["status"])
        self.assertEqual("OWNER_APPROVED", manifest["labels"]["status"])
        self.assertEqual("E-4", manifest["labels"]["owner_decision"])
        self.assertRegex(manifest["labels"]["approved_at"], r"\A\d{4}-\d{2}-\d{2}\Z")

    def test_no_claim_is_copied_from_the_challenge_or_knowledge_base(self) -> None:
        queries = [r["query"].strip().lower() for r in load_queries()]
        corpus: list[str] = []
        if CHALLENGE.is_dir():
            for path in CHALLENGE.rglob("*.csv"):
                corpus.append(path.read_text(encoding="utf-8", errors="ignore").lower())
        for path in KB_ROOT.glob("knowledge-base-v*/documents.jsonl"):
            corpus.append(path.read_text(encoding="utf-8", errors="ignore").lower())
        blob = "\n".join(corpus)
        if not blob:
            self.skipTest("no challenge or knowledge-base text is available in this environment")
        for record, query in zip(load_queries(), queries):
            self.assertNotIn(query, blob, f"{record['id']}: claim duplicates stored text")


if __name__ == "__main__":
    unittest.main()
