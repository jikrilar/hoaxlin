"""Local invariants for the KB v1.2.0 candidate work files (RC.3).

These checks are deterministic and run without network access. They are a
supplement to the source-verification report, not a substitute for human review.
"""

from __future__ import annotations

import collections
import datetime
import json
from pathlib import Path
import re
import sys
import unittest


ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT))
from scripts.validate_rag_knowledge_base import validate_candidate_file  # noqa: E402

CANDIDATE_DIRECTORY = ROOT / "datasets/rag/knowledge-base-v1.2.0-candidates"
CANDIDATE_FILE = CANDIDATE_DIRECTORY / "candidates.jsonl"
ID_PATTERN = re.compile(r"[a-z]+-\d{8}-[a-z0-9-]+")
TOPICS = frozenset(
    {
        "kesehatan",
        "bencana-cuaca",
        "pemerintahan",
        "ekonomi-keuangan",
        "keuangan-digital",
        "pajak",
        "keamanan-digital",
        "penipuan",
        "bantuan-publik",
        "layanan-publik",
        "pendidikan",
        "lingkungan",
        "energi",
        "olahraga",
        "hiburan",
        "gaya-hidup",
        "agama",
        "sosial-budaya",
    }
)


def load_candidates() -> list[dict]:
    return [
        json.loads(line)
        for line in CANDIDATE_FILE.read_text(encoding="utf-8").splitlines()
        if line.strip()
    ]


class CandidateChecksTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.documents = load_candidates()

    def test_candidate_file_satisfies_the_document_contract(self) -> None:
        self.assertEqual(validate_candidate_file(CANDIDATE_FILE), [doc["id"] for doc in self.documents])

    def test_ids_are_stable_slugs_and_unique(self) -> None:
        ids = [doc["id"] for doc in self.documents]
        self.assertEqual(len(ids), len(set(ids)))
        for document_id in ids:
            with self.subTest(document_id=document_id):
                self.assertRegex(document_id, ID_PATTERN)

    def test_topics_are_known_slugs(self) -> None:
        for document in self.documents:
            with self.subTest(document_id=document["id"]):
                self.assertIn(document["topic"], TOPICS)

    def test_source_urls_are_https(self) -> None:
        for document in self.documents:
            with self.subTest(document_id=document["id"]):
                self.assertTrue(document["source_url"].startswith("https://"))

    def test_no_duplicate_source_urls_or_titles(self) -> None:
        urls = collections.Counter(doc["source_url"] for doc in self.documents)
        titles = collections.Counter(" ".join(doc["title"].casefold().split()) for doc in self.documents)
        self.assertEqual([url for url, count in urls.items() if count > 1], [])
        self.assertEqual([title for title, count in titles.items() if count > 1], [])

    def test_published_at_is_not_in_the_future(self) -> None:
        collected_at = {doc["collected_at"] for doc in self.documents}
        self.assertEqual(len(collected_at), 1)
        reference = datetime.date.fromisoformat(collected_at.pop())
        for document in self.documents:
            if document["published_at"] is None:
                continue
            with self.subTest(document_id=document["id"]):
                self.assertLessEqual(datetime.date.fromisoformat(document["published_at"]), reference)

    def test_summary_length_is_a_warning_not_a_failure(self) -> None:
        outside = {
            doc["id"]: len(doc["content"].split())
            for doc in self.documents
            if not 60 <= len(doc["content"].split()) <= 120
        }
        self.assertEqual(outside, {}, f"summaries outside the 60-120 word working range: {outside}")

    def test_review_status_marks_unreviewed_work(self) -> None:
        statuses = {doc["review_status"] for doc in self.documents}
        self.assertEqual(statuses, {"COLLECTED_PENDING_AUTOMATED_CHECKS"})


if __name__ == "__main__":
    unittest.main()
