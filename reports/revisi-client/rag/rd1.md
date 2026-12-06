# RD.1 — Set relevansi v2 (DRAFT)

Tanggal: 2026-12-06. Branch: `feat/revisi-d-rag-relevance` (dari `main`
`3715862`, yang sudah memuat Tahap A, B, dan C).

## Yang dibuat

- `datasets/rag/evaluation-v2/queries.jsonl` — 121 query, schema `2.0.0`.
- `datasets/rag/evaluation-v2/manifest.json` — mengikat korpus
  `knowledge-base-v1.2.0` (versi `1.2.0`, 227 dokumen) lewat checksum dokumen.
- `datasets/rag/evaluation-v2/relevance-review.md` — prosedur judgment, skala
  0/2/3, query negatif, pertanyaan tinjauan pemilik.
- `datasets/rag/evaluation-v2/README.md` — cara menjalankan dan batasan.
- `tests/rag/test_evaluation_v2_dataset.py` — 7 test kontrak.

## Angka set

| Item | Nilai |
|---|---|
| Query | 121 |
| `answerable: true` | 77 |
| `answerable: false` (negatif) | 44 (36,4%) |
| Dokumen dinilai per query | 227 (semua) |
| Grade 3 (sumber utama) | 1 per query positif, kecuali beberapa query berbagi dokumen |
| SHA-256 `queries.jsonl` | `08228fc6ac8b7c2490aa755a1555616afb3fee23ffa24b48dda4097701f5136b` |

Sebaran kategori: kesehatan, bencana-cuaca, politik-pemerintahan,
ekonomi-keuangan, penipuan-keamanan-digital, bantuan-layanan-publik, pendidikan,
lingkungan-energi, hiburan-olahraga-gaya-hidup, agama-sosial-budaya, lainnya.
Kategori disimpan di dokumen ini, bukan di `queries.jsonl`, karena schema
`2.0.0` menolak field tambahan.

## Verifikasi

| Pemeriksaan | Hasil |
|---|---|
| `python -m unittest tests.rag.test_evaluation_v2_dataset` | **7 lulus** |
| `load_evaluation_dataset()` pada dataset + korpus nyata | **lulus**; 121 query, 77 answerable, 44 negatif |
| Evaluasi penuh (RD.2 smoke, image `hoaxlin-rag:v1.2.0`) | **selesai**, `status: complete`, `unjudged_rate` 0,0 |

## Hasil smoke RD.2 (bukan keputusan ambang)

Dijalankan untuk membuktikan dataset dapat dievaluasi, bukan untuk menetapkan
ambang. Angka lengkap ada di `baseline/rd2.json`.

| Metrik @5 | Nilai |
|---|---|
| `answerable_hit` | 0,987 |
| `answerable_recall` | 0,879 |
| `ndcg` | 0,915 |
| `fixed_precision` | 0,149 |
| `no_answer_false_reference_rate` | **1,000** |

Temuan penting: **seluruh 44 query negatif tetap mengembalikan dokumen** saat
tanpa ambang. Ini mengonfirmasi masalah yang ingin diselesaikan RD.3, dan
menunjukkan presisi rendah bukan hanya soal korpus kecil.

## Status E-5

Judgment disetujui pemilik (E-5, 2026-12-06). Angka di atas kini menjadi dasar keputusan ambang. Tanpa
persetujuan, angka di atas tidak boleh dipakai untuk memilih ambang produksi.
RD.3 tetap boleh menyiapkan sweep (data sudah ada), tetapi keputusan ambang
menunggu E-6.
