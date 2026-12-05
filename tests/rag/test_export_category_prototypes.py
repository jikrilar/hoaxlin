"""The RAG prototype snapshot must stay in sync with the Laravel config."""

from __future__ import annotations

import json
from pathlib import Path
import shutil
import subprocess
import sys
import unittest


ROOT = Path(__file__).resolve().parents[2]
SCRIPT = ROOT / "scripts/export_category_prototypes.py"
OUTPUT = ROOT / "rag-service/app/category_prototypes.json"


class ExportCategoryPrototypesTest(unittest.TestCase):
    def test_committed_snapshot_matches_the_laravel_config(self) -> None:
        # The script renders PHP; the Laravel suite enforces the same equality in
        # the PHP image, so a missing host interpreter skips instead of failing.
        if shutil.which("php") is None:
            self.skipTest("php is unavailable in this environment")

        completed = subprocess.run(
            [sys.executable, str(SCRIPT), "--check"],
            cwd=ROOT,
            capture_output=True,
            text=True,
            timeout=60,
        )

        self.assertEqual(0, completed.returncode, completed.stderr)

    def test_snapshot_shape_matches_the_service_contract(self) -> None:
        payload = json.loads(OUTPUT.read_text(encoding="utf-8"))

        self.assertEqual("1.0.0", payload["schema_version"])
        self.assertTrue(payload["version"].strip())

        categories = payload["categories"]
        self.assertGreaterEqual(len(categories), 2)
        slugs = [entry["slug"] for entry in categories]
        self.assertEqual(len(slugs), len(set(slugs)))
        self.assertIn("lainnya", slugs)

        for entry in categories:
            self.assertTrue(entry["label"].strip())
            self.assertGreaterEqual(len(entry["prototypes"]), 1)
            for prototype in entry["prototypes"]:
                self.assertTrue(prototype.strip())
                self.assertNotIn("\n", prototype)

    def test_snapshot_holds_no_user_or_frozen_evaluation_text(self) -> None:
        payload = json.loads(OUTPUT.read_text(encoding="utf-8"))
        prototypes = [
            prototype.lower()
            for entry in payload["categories"]
            for prototype in entry["prototypes"]
        ]

        for frozen in ("datasets/challenge_set.json", "datasets/rag/evaluation-v1/queries.jsonl"):
            text = (ROOT / frozen).read_text(encoding="utf-8").lower()
            for prototype in prototypes:
                self.assertNotIn(prototype, text, f"{frozen} contains a prototype sentence")


if __name__ == "__main__":
    unittest.main()
