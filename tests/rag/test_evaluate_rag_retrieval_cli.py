"""The retrieval evaluator must expose the knobs RD.2/RD.3 rely on.

These tests never load an embedding model; they check the CLI contract and the
threshold-candidate arithmetic only.
"""

from __future__ import annotations

import subprocess
import sys
from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[2]
SCRIPT = ROOT / "scripts/evaluate_rag_retrieval.py"


class EvaluatorCliTest(unittest.TestCase):
    def run_help(self) -> str:
        completed = subprocess.run(
            [sys.executable, str(SCRIPT), "--help"],
            cwd=ROOT, capture_output=True, text=True, timeout=60,
        )
        self.assertEqual(0, completed.returncode, completed.stderr)
        return completed.stdout

    def test_help_documents_the_sweep_and_depth_flags(self) -> None:
        help_text = self.run_help()
        for flag in ("--top-k", "--threshold-min", "--threshold-max", "--threshold-step"):
            self.assertIn(flag, help_text)

    def test_partial_sweep_flags_are_rejected(self) -> None:
        completed = subprocess.run(
            [sys.executable, str(SCRIPT), "--threshold-min", "0.2"],
            cwd=ROOT, capture_output=True, text=True, timeout=60,
        )
        self.assertNotEqual(0, completed.returncode)
        self.assertIn("must be given together", completed.stderr)

    def test_non_positive_step_is_rejected(self) -> None:
        completed = subprocess.run(
            [sys.executable, str(SCRIPT), "--threshold-min", "0.2",
             "--threshold-max", "0.6", "--threshold-step", "0"],
            cwd=ROOT, capture_output=True, text=True, timeout=60,
        )
        self.assertNotEqual(0, completed.returncode)
        self.assertIn("positive", completed.stderr)


if __name__ == "__main__":
    unittest.main()
