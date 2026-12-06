"""Evaluate the news-category endpoint against a labelled claim set.

Runs inside the RAG service image so the pinned embedding model and the
committed prototype snapshot are the same ones production uses. Nothing here
downloads a model or calls a network endpoint.
"""

from __future__ import annotations

import argparse
from collections import Counter, defaultdict
import json
from pathlib import Path
import sys


DEFAULT_DATASET = Path("datasets/category-eval-v1")
DEFAULT_OUTPUT = Path("reports/revisi-client/category-eval")
FALLBACK = "lainnya"


class EvaluationError(RuntimeError):
    """The dataset or the prototype snapshot violates the contract."""


def load_queries(directory: Path) -> list[dict]:
    path = directory / "queries.jsonl"
    try:
        lines = path.read_text(encoding="utf-8").splitlines()
    except OSError as exc:
        raise EvaluationError(f"cannot read {path}: {exc}") from exc

    rows: list[dict] = []
    seen: set[str] = set()
    for number, line in enumerate(lines, 1):
        if not line.strip():
            continue
        try:
            record = json.loads(line)
        except ValueError as exc:
            raise EvaluationError(f"{path}:{number}: {exc}") from exc
        for field in ("id", "category", "query"):
            if not isinstance(record.get(field), str) or not record[field].strip():
                raise EvaluationError(f"{path}:{number}: missing {field}")
        if record["id"] in seen:
            raise EvaluationError(f"{path}:{number}: duplicate id {record['id']}")
        seen.add(record["id"])
        rows.append(record)
    if not rows:
        raise EvaluationError(f"{path}: no records")
    return rows


def evaluate(rows: list[dict], classifier) -> dict:
    predictions = []
    for record in rows:
        result = classifier.classify(record["query"])
        predictions.append(
            {
                "id": record["id"],
                "expected": record["category"],
                "predicted": result.category,
                "score": round(float(result.score), 6),
                "margin": round(float(result.margin), 6),
                "correct": result.category == record["category"],
            }
        )

    total = len(predictions)
    correct = sum(1 for item in predictions if item["correct"])
    per_category: dict[str, dict[str, int]] = defaultdict(lambda: {"support": 0, "correct": 0})
    confusion: dict[str, Counter] = defaultdict(Counter)
    for item in predictions:
        per_category[item["expected"]]["support"] += 1
        per_category[item["expected"]]["correct"] += int(item["correct"])
        confusion[item["expected"]][item["predicted"]] += 1

    return {
        "query_count": total,
        "correct": correct,
        "accuracy": round(correct / total, 6),
        "fallback_rate": round(
            sum(1 for item in predictions if item["predicted"] == FALLBACK) / total, 6
        ),
        "per_category": {
            slug: {
                "support": value["support"],
                "correct": value["correct"],
                "accuracy": round(value["correct"] / value["support"], 6),
            }
            for slug, value in sorted(per_category.items())
        },
        "confusion": {slug: dict(sorted(counter.items())) for slug, counter in sorted(confusion.items())},
        "predictions": predictions,
    }


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--dataset-directory", type=Path, default=DEFAULT_DATASET)
    parser.add_argument("--output-directory", type=Path, default=DEFAULT_OUTPUT)
    parser.add_argument("--prototypes", type=Path, default=None)
    parser.add_argument("--min-score", type=float, default=0.0)
    parser.add_argument("--min-margin", type=float, default=0.0)
    parser.add_argument("--aggregate", choices=("max", "mean"), default="max")
    args = parser.parse_args()

    try:
        from app.categorizer import CategoryClassifier, PrototypeSet
        from app.config import CATEGORY_PROTOTYPES_PATH
        from app.embedding import SentenceTransformerEmbedding

        rows = load_queries(args.dataset_directory)
        prototypes = PrototypeSet.load(args.prototypes or CATEGORY_PROTOTYPES_PATH)
        embedder = SentenceTransformerEmbedding()
        classifier = CategoryClassifier(
            prototypes,
            embedder,
            aggregate=args.aggregate,
            min_score=args.min_score,
            min_margin=args.min_margin,
        )
        result = evaluate(rows, classifier)
    except EvaluationError as exc:
        parser.exit(1, f"category evaluation failed: {exc}\n")

    result["prototypes"] = {
        "version": classifier.version,
        "aggregate": args.aggregate,
        "min_score": args.min_score,
        "min_margin": args.min_margin,
    }
    args.output_directory.mkdir(parents=True, exist_ok=True)
    (args.output_directory / "results.json").write_text(
        json.dumps(result, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
    )
    print(json.dumps({k: v for k, v in result.items() if k != "predictions"}, indent=2, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
