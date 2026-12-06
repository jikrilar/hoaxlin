# RD.2 — Baseline retrieval (evaluation-v2)

Tanggal: 2026-12-06. Branch: `feat/revisi-d-rag-relevance`.

## Konfigurasi

| Item | Nilai |
|---|---|
| Dataset | `evaluation-v2` versi `2.0.0`, 121 query |
| Query SHA-256 | `08228fc6ac8b7c2490aa755a1555616afb3fee23ffa24b48dda4097701f5136b` |
| Korpus | `knowledge-base-v1.2.0`, versi `1.2.0`, 227 dokumen |
| Corpus SHA-256 | `dc35f9ab853ef361122ec05659674e7dfed0f2758c713b78a6f2370dfbb10d1f` |
| Embedding | `paraphrase-multilingual-MiniLM-L12-v2`, revisi `e8f8c211226b894fcb81acc59f3b34ba3efd5f42` |
| `top_k` | **3** (sesuai `RAG_TOP_K` runtime) |
| `min_score` | tidak diterapkan |
| Kode | `4851537` + perubahan evaluator pada commit RD.2 |

## Hasil

| Metrik @3 | Nilai |
|---|---|
| MRR | **0,9610** |
| `answerable_hit` | 0,9740 |
| `answerable_recall` | 0,8593 |
| `ndcg` | 0,9079 |
| `fixed_precision` | 0,2424 |
| `returned_precision` | 0,2424 |
| `no_answer_false_reference_rate` | **1,0000** |
| `answerable_empty_rate` | 0,0000 |
| `unjudged_rate` | 0,0000 |

Status laporan: `complete` (semua 227 dokumen dinilai untuk setiap query).

## Interpretasi

1. **Peringkat sangat baik.** MRR 0,961 berarti dokumen relevan hampir selalu
   berada di posisi pertama. Hit@3 0,974 berarti 3 dari 4 query positif punya
   dokumen relevan di tiga teratas.
2. **Recall 0,859** — 14% query positif kehilangan minimal satu dokumen relevan
   dari tiga teratas. Ini batas `top_k=3`, bukan kegagalan model.
3. **Presisi 0,242** — hanya ~1 dari 4 dokumen yang ditampilkan benar-benar
   relevan. Penyebab: `top_k=3` memaksa tiga dokumen keluar bahkan saat hanya
   satu yang relevan.
4. **`no_answer_false_reference_rate = 1,0`** — untuk **seluruh 44 query
   negatif**, sistem tetap menampilkan dokumen. Ini masalah nyata yang dirujuk
   klien: referensi muncul meski topik tidak ada di KB.

Angka di atas adalah baseline. Tidak ada ambang yang diterapkan pada tahap ini.

## Berkas

- `baseline/rd2-top3.json` — hasil lengkap (metrik per query, peringkat, metadata).
