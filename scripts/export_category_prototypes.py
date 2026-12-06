#!/usr/bin/env python3
"""Export category prototypes from the Laravel config into the RAG service.

`config/news_categories.php` is the single source of category slugs, labels, and
prototype sentences. The RAG image cannot parse PHP, so this script renders that
file with PHP and writes a deterministic JSON snapshot next to the service code.

Run from the repository root:

    python3 scripts/export_category_prototypes.py
    python3 scripts/export_category_prototypes.py --check   # CI: fail if stale

The output is committed so the image build needs no PHP and no network.
"""

from __future__ import annotations

import argparse
import json
from pathlib import Path
import shutil
import subprocess
import sys


ROOT = Path(__file__).resolve().parents[1]
CONFIG_PATH = ROOT / "config/news_categories.php"
OUTPUT_PATH = ROOT / "rag-service/app/category_prototypes.json"
SCHEMA_VERSION = "1.0.0"

PHP_RENDER = r"""
$config = require $argv[1];
$categories = [];
foreach (($config['categories'] ?? []) as $entry) {
    $categories[] = [
        'slug' => (string) ($entry['slug'] ?? ''),
        'label' => (string) ($entry['label'] ?? ''),
        'prototypes' => array_values(array_map('strval', $entry['prototypes'] ?? [])),
    ];
}
echo json_encode([
    'schema_version' => '1.0.0',
    'version' => (string) ($config['version'] ?? ''),
    'categories' => $categories,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
"""


class ExportError(RuntimeError):
    """The config cannot be rendered or violates the prototype contract."""


def _php_binary() -> str:
    binary = shutil.which("php")
    if binary is None:
        raise ExportError("php_not_found")
    return binary


def render_config(config_path: Path) -> dict:
    try:
        completed = subprocess.run(
            [_php_binary(), "-r", PHP_RENDER, str(config_path)],
            check=True,
            capture_output=True,
            text=True,
            timeout=30,
        )
    except (OSError, subprocess.CalledProcessError, subprocess.TimeoutExpired) as exc:
        raise ExportError("config_render_failed") from exc

    try:
        payload = json.loads(completed.stdout)
    except ValueError as exc:
        raise ExportError("config_render_failed") from exc

    _validate(payload)
    return payload


def _validate(payload: object) -> None:
    if not isinstance(payload, dict):
        raise ExportError("config_malformed")
    if payload.get("schema_version") != SCHEMA_VERSION:
        raise ExportError("config_malformed")
    version = payload.get("version")
    if not isinstance(version, str) or not version.strip():
        raise ExportError("config_malformed")
    categories = payload.get("categories")
    if not isinstance(categories, list) or not categories:
        raise ExportError("config_malformed")

    slugs: set[str] = set()
    for entry in categories:
        if not isinstance(entry, dict):
            raise ExportError("config_malformed")
        slug = entry.get("slug")
        label = entry.get("label")
        prototypes = entry.get("prototypes")
        if not isinstance(slug, str) or not slug.strip() or slug in slugs:
            raise ExportError("config_malformed")
        if not isinstance(label, str) or not label.strip():
            raise ExportError("config_malformed")
        if not isinstance(prototypes, list) or not 1 <= len(prototypes) <= 8:
            raise ExportError("config_malformed")
        if not all(isinstance(item, str) and item.strip() for item in prototypes):
            raise ExportError("config_malformed")
        slugs.add(slug)

    if "lainnya" not in slugs:
        raise ExportError("config_missing_fallback")


def serialize(payload: dict) -> str:
    return json.dumps(payload, ensure_ascii=False, indent=2, sort_keys=False) + "\n"


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument(
        "--check",
        action="store_true",
        help="Fail when the committed snapshot is stale instead of writing it.",
    )
    parser.add_argument("--config", type=Path, default=CONFIG_PATH)
    parser.add_argument("--output", type=Path, default=OUTPUT_PATH)
    args = parser.parse_args(argv)

    try:
        rendered = serialize(render_config(args.config))
    except ExportError as exc:
        print(f"Category prototype export failed: {exc}", file=sys.stderr)
        return 1

    if args.check:
        try:
            current = args.output.read_text(encoding="utf-8")
        except OSError:
            print(f"Category prototype export failed: missing {args.output}", file=sys.stderr)
            return 1
        if current != rendered:
            print(
                "Category prototypes are stale; run scripts/export_category_prototypes.py",
                file=sys.stderr,
            )
            return 1
        print(f"Category prototypes are current: {args.output}")
        return 0

    args.output.parent.mkdir(parents=True, exist_ok=True)
    args.output.write_text(rendered, encoding="utf-8", newline="\n")
    print(f"Wrote {args.output}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
