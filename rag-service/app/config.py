import os
from pathlib import Path


SERVICE_VERSION = "0.1.0"
MODEL_ID = "sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2"
MODEL_REVISION = "e8f8c211226b894fcb81acc59f3b34ba3efd5f42"
KNOWLEDGE_BASE_DIRECTORY = (
    Path(__file__).resolve().parents[2] / "datasets/rag/knowledge-base-v1.2.0"
)
CATEGORY_PROTOTYPES_PATH = Path(__file__).resolve().parent / "category_prototypes.json"
MAX_QUERY_LENGTH = 4000
MAX_TOP_K = 10

# Category fallback thresholds. Chosen from the owner-approved evaluation in
# reports/revisi-client/category-eval/report.md: a 0.02 margin kept accuracy at
# 0.4697 versus 0.4470 with no margin, and raised `lainnya` recall from 0.0 to
# 0.417. The score floor stays at 0 because no sweep value above it improved
# accuracy. Environment overrides exist for experiments, not for production.
CATEGORY_MIN_SCORE = float(os.environ.get("CATEGORY_MIN_SCORE", "0.0"))
CATEGORY_MIN_MARGIN = float(os.environ.get("CATEGORY_MIN_MARGIN", "0.02"))
