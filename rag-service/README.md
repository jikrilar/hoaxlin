# Hoaxlin local RAG retrieval service

Setup/operations for Docker, Linux/Fish and Windows are consolidated in the
[main README](../README.md). Active direction: KB v1.2.0 is the runtime corpus (227 documents). It adds 166
documents from the v1.2.0 candidate set; relevance judgments and retrieval
thresholds are still those of the earlier snapshots, so no accuracy improvement
is established by the larger corpus.

This service reads only `../datasets/rag/knowledge-base-v1.2.0/` by default. It validates the
R2 manifest and document schema before building an in-memory index. It does
not classify claims, change IndoBERT results, fetch evidence from the web, or
generate text. Evidence metadata and snippets come directly from the validated
documents.

## Model and index

The CPU embedding backend uses the pretrained
[`sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2`](https://huggingface.co/sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2)
model at the revision pinned in `app/config.py`. The model covers Indonesian
and English and produces 384-dimensional embeddings. There is no training or
fine-tuning. Model files are downloaded only by the explicit preparation
command below; service startup uses the local cache and retrieval requests
never fetch them.

The replaceable `EmbeddingBackend` and `CosineIndex` are independent of FastAPI.
The index splits each document into overlapping 90-word chunks, embeds its
title with each chunk, L2-normalizes vectors, then ranks by cosine similarity.
It keeps only the best chunk per document, so a document appears at most once.
Ties are resolved by document ID and chunk position. The index is rebuilt from
the pinned model and validated knowledge base at startup; no FAISS or persisted
vector artifact is needed at this scale.

## Run locally (Python 3.10+)

From `rag-service/`:

```powershell
python -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
.\.venv\Scripts\python.exe -m app.prepare_model
.\.venv\Scripts\python.exe -m uvicorn app.main:app --host 127.0.0.1 --port 8002
```

For Linux use `.venv/bin/python` in place of the Windows interpreter. No virtualenv
activation is required. The model preparation step requires internet access once. Runtime startup and
`/retrieve` use cached files only. `requirements-dev.txt` adds the test
client and runner on top of runtime requirements; all dependencies remain local
to this service. The root guide installs CPU torch first for runtime development.

## Docker image

From the repository root, `docker compose build rag` builds the internal-only
service image. The build installs `requirements.txt` and explicitly runs
`python -m app.prepare_model`, downloading the model at the pinned revision
into `/opt/huggingface`. This build step requires network access; the image
contains the prepared cache, and its runtime sets `HF_HUB_OFFLINE=1` and
`TRANSFORMERS_OFFLINE=1`. The embedding backend also uses
`local_files_only=True`, so service startup and requests do not download model
files.

The image runs as a non-root user and listens on port 8002 inside the
`hoaxlin` network without publishing a host port. Its build context allowlist
contains only the RAG service source and requirements, the knowledge-base
`documents.jsonl` and `manifest.json`, and the validator imported by the
service. The image places the corpus at `/app/datasets/rag/knowledge-base-v1.2.0/`,
which is the path resolved by `app.config.KNOWLEDGE_BASE_DIRECTORY`. The
container healthcheck uses `/health/live`; an empty corpus can therefore keep
the process healthy while `/health/ready` reports `knowledge_base_empty`.

The active v1.2.0 corpus snapshot has **227 documents**: all 61 records of
v1.1.1 preserved byte-for-byte, plus 166 documents from the v1.2.0 candidate
set. The owner approved the candidate review sample on 2026-12-05; the 166
additions are those that either passed the deterministic source/content screen
or appeared in that approved sample. Passing the automated screen is not a
truth label. The v1.1.1 review report still describes its own 61-document
snapshot; the retained v1.0.0 snapshot (24 documents) remains the corpus used
by the approved R11 evaluation. The local
service needs the pinned model cache prepared before it can build vectors; it
does not download model files on request. A genuinely empty corpus remains a
supported state: liveness stays healthy, readiness reports
`knowledge_base_empty`, version metadata reports zero documents and no vector
dimension, and valid retrieval requests return `{"results": []}`. Empty-corpus
behavior is tested using a temporary fixture, not by replacing production
documents. If a populated knowledge base or index is invalid, readiness is 503
and retrieval is 503 with a generic public error. Internal exception details
stay in server logs.

## API

| Endpoint | Response |
| --- | --- |
| `GET /health/live` | `{"status":"live"}` |
| `GET /health/ready` | `{"status":"ready","reason":null}` (200), or `{"status":"not_ready","reason":"..."}` (503) |
| `GET /version` | `service_version`, `embedding_model_id`, `embedding_model_revision`, `knowledge_base_version`, `document_count`, `embedding_dimension`, `vector_count` |
| `POST /retrieve` | `{"results":[...]}` or 503 when retrieval is unavailable |
| `POST /categorize` | `{"category","score","margin","version"}` or 503 when categorization is unavailable |

`/retrieve` accepts JSON with `text` (1–4000 characters after trimming),
`top_k` (integer 1–10, default 3), and optional `min_score` (cosine value from
-1 to 1). Laravel sends `min_score=0.60` by default (owner decision E-6,
2026-12-06); the service itself applies no minimum when the field is absent.
Unknown request fields are rejected; there is no request parameter for a model,
URL, or filesystem path.

Three optional topic parameters exist for experiments:
`topics` (list of KB topic slugs, max 20), `topic_filter` (`none`, `hard`,
`soft`; default `none`), and `topic_boost` (float, default `0.0`).

- `hard` returns only documents whose topic is listed, and falls back to the
  unfiltered ranking when that would return nothing.
- `soft` reorders by adding `topic_boost` to matching documents. The reported
  `score` stays the raw cosine similarity, so the response contract is unchanged.
- Omitting `topics` reproduces the previous behaviour exactly.

Laravel does **not** send these parameters. The evaluation in
`reports/revisi-client/rag/rd4.md` found that filtering with the automatic
category (40.5% agreement with the gold category) costs 21% recall for the hard
mode and 4.5% for the soft mode, and never changes the out-of-KB
false-reference rate. The capability is kept for future evaluation, not used in
production.

Each result contains `document_id`, `title`, `source`, `source_url`,
`published_at` (date or null), `snippet`, `score` (cosine similarity), and
`rank` (starting at 1). Similarity describes relevance, not factual truth.
An empty `results` array means no document met the requested filter or the
knowledge base is empty.

`/categorize` accepts JSON with `text` (1–4000 characters after trimming) and
rejects unknown fields. It scores the text against the prototype sentences in
`app/category_prototypes.json` (generated from `config/news_categories.php` by
`scripts/export_category_prototypes.py`) using the same pinned embedding model,
and returns the best category, its cosine score, the margin to the runner-up, and
the prototype-set version. When the score or margin is below the configured
threshold — or the prototype file is unusable — the category is `lainnya`; a
missing or broken prototype file returns 503 `categorization_unavailable` and
never affects `/retrieve`. Category is an automatic estimate, not a fact and not
a classifier label.

There is currently no enforced bearer authentication in this service. Docker
network isolation / loopback binding is required; Laravel's `RAG_SERVICE_TOKEN`
header does not make a publicly exposed RAG endpoint safe.

## Test

```powershell
.\.venv\Scripts\python.exe -m pip install -r requirements-test.txt
.\.venv\Scripts\python.exe -m pytest tests
python ..\scripts\validate_rag_knowledge_base.py
python -m unittest discover -s ..\tests\rag -p 'test_*.py'
python ..\scripts\export_category_prototypes.py --check
```

Tests use synthetic fixtures in temporary directories and a deterministic
test embedding backend. No test record is added to the production corpus.
`requirements-test.txt` is sufficient for offline unit tests without torch or
embedding downloads; `requirements-dev.txt` also includes the runtime stack.

## Retrieval evaluation

The versioned retrieval evaluation dataset, metric definitions, corpus binding,
and current production status are documented in
[`datasets/rag/README.md`](../datasets/rag/README.md). Run the evaluator from
the repository root with:

```powershell
.\rag-service\.venv\Scripts\python.exe scripts\evaluate_rag_retrieval.py --evaluation-directory datasets/rag/evaluation-v1 --corpus-directory datasets/rag/knowledge-base-v1 --output "$env:TEMP/hoaxlin-rag-r11-reproduction.json"
```

Choose a fresh output path; the evaluator writes its destination and must not
overwrite retained reports. Defaults still bind R11 v1.0.0, not runtime v1.2.0.
Changing only the corpus flag is rejected by the manifest checksum binding. A representative new relevance set/manifest is future work, not supplied
by this command. The historical artifact is `reports/rag-retrieval-evaluation-v1.json`. Its approved run is
bound to the approved v1.0.0 evaluation snapshot (20 queries) and the
knowledge-base v1.0.0 corpus (24 documents) by manifest checksums. It reports
Hit Rate@3/@5 1.0, Precision@3 0.4, Precision@5 0.25, Recall@3 0.975,
Recall@5 1.0, and MRR 0.95. Threshold candidates are exploratory: 0.4 retains
baseline hit rate and recall with Precision@5 0.334167; 0.5 raises
Precision@5 to 0.635833 while Hit Rate@3/@5 falls to 0.95; 0.6 raises
Precision@5 to 0.8 with coverage and Recall@5 at 0.95. This 20-query set is
not sufficient to set a robust production threshold, so `RAG_MIN_SCORE` (now set to 0.60 by the Laravel app per E-6)
remains unset. Synthetic corpora are used only in automated tests; they are
not presented as production retrieval evaluation.

The separate R14 artifact `reports/rag-retrieval-evaluation-v1.1.1.json`
re-runs the same 20 query records on the 61-document v1.1.1 corpus using this
service's `CosineIndex` and pinned embedding revision. It reports Hit Rate@3/@5
1.0, Precision@3 0.383333, Precision@5 0.25, Recall@3 0.958333, Recall@5 1.0,
and MRR 0.95. The query judgments were owner-approved only against v1.0.0;
new corpus documents have no independent relevance judgments, so this result
is limited and precision may be affected by unjudged relevant documents. The
20-query set is not universal, and cross-corpus metric differences do not
establish an absolute quality increase or decrease. `RAG_MIN_SCORE` is now 0.60 (E-6, 2026-12-06); the sweep basis is in the Laravel repo at `reports/revisi-client/rag/threshold-decision.md`. It remains
unset; no production threshold is selected.
