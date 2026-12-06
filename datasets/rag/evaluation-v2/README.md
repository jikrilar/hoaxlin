# Evaluation set v2

Status: **DRAFT — menunggu persetujuan pemilik (E-5)**.

Set evaluasi retrieval untuk korpus `knowledge-base-v1.2.0` (227 dokumen),
schema `2.0.0`. Berisi 121 query: 77 dapat dijawab korpus, 44 negatif (36,4%).

## Berkas

| Berkas | Isi |
|---|---|
| `queries.jsonl` | 121 baris; `id`, `query`, `answerable`, `judgments`, `judgments_complete` |
| `manifest.json` | versi/schema `2.0.0`, checksum query, binding korpus v1.2.0 |
| `relevance-review.md` | cara judgment dibuat, skala 0/2/3, query negatif, pertanyaan tinjauan pemilik |

## Perbedaan dari evaluation-v1

Schema v1 memakai `relevant_document_ids` dan menolak daftar kosong, sehingga
query negatif tidak mungkin ditulis. Schema v2 memakai:

- `answerable: false` untuk query yang tidak dapat dijawab korpus;
- `judgments` berisi nilai 0/2/3 untuk **seluruh** 227 dokumen;
- `judgments_complete: true` sehingga dokumen yang belum dinilai tidak dihitung
  sebagai tidak relevan.

Metrik yang tersedia: `answerable_hit`, `answerable_recall`, `ndcg`,
`returned_precision`, `direct_evidence_precision`, dan
`no_answer_false_reference_rate` (persentase query negatif yang tetap
mengembalikan dokumen).

## Menjalankan

```sh
docker run --rm --user "$(id -u):$(id -g)" --entrypoint sh \
  -v "$PWD/datasets:/app/datasets:ro" -v "$PWD/reports:/app/reports" \
  -v "$PWD/scripts:/app/scripts:ro" hoaxlin-rag:v1.2.0 \
  -c 'cd /app/rag-service && PYTHONPATH=/app/rag-service:/app \
  python /app/scripts/evaluate_rag_retrieval.py \
  --evaluation-directory /app/datasets/rag/evaluation-v2 \
  --corpus-directory /app/datasets/rag/knowledge-base-v1.2.0 \
  --output /app/reports/revisi-client/rag/baseline/rd2.json'
```

Hasil baseline dan sweep ambang dibahas di
[`reports/revisi-client/rag/`](../../../reports/revisi-client/rag/). Angka tidak
boleh dipakai untuk menetapkan ambang produksi sampai pemilik menyetujui
judgment (E-5) dan memilih ambang (E-6).
