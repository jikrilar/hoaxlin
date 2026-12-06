# Relevance judgments v2 — DRAFT

Status: **OWNER_APPROVED (E-5, 2026-12-06)**. Pemilik meninjau dan menyetujui
121 judgment pada 2026-12-06. Tidak ada label yang diubah oleh agent setelah
persetujuan.

- Dataset: `hoaxlin-rag-retrieval-evaluation` versi `2.0.0`, schema `2.0.0`.
- Query: 121 (`queries.jsonl`), SHA-256 tercatat di `manifest.json`.
- Korpus: `knowledge-base-v1.2.0`, versi `1.2.0`, 227 dokumen, SHA-256
  `dc35f9ab853ef361122ec05659674e7dfed0f2758c713b78a6f2370dfbb10d1f`.
- Model embedding: `paraphrase-multilingual-MiniLM-L12-v2`, revisi
  `e8f8c211226b894fcb81acc59f3b34ba3efd5f42`.
- Sebaran: 77 query `answerable: true`, 44 query `answerable: false` (36,4%).

## Cara judgment dibuat

Judgment dibuat dari **isi dokumen**, bukan dari peringkat atau skor retrieval.
Prosedurnya: dokumen korpus dibaca per topik, lalu tiap query diberi satu
kategori Lampiran A dan dicocokkan ke dokumen yang benar-benar menjawab klaim.

Skala (schema `2.0.0`):

| Nilai | Arti |
|---|---|
| `3` | Dokumen adalah sumber utama/klarifikasi langsung untuk klaim ini |
| `2` | Dokumen relevan dan mendukung klarifikasi, bukan sumber utama |
| `0` | Dokumen tidak menjawab klaim (termasuk semua dokumen di luar topik) |
| `1` | Tidak dipakai: tidak ada dokumen yang dinilai "sedikit relevan" |

`judgments_complete: true` pada setiap query, artinya seluruh 227 dokumen sudah
diberi nilai (0 bila tidak relevan). Ini syarat schema agar precision dan nDCG
tidak dihitung dari dokumen yang belum dinilai.

## Query negatif

44 query sengaja **tidak dapat dijawab** korpus (topik di luar 227 dokumen):
mis. gempa Chile, pemilu Amerika 2028, beasiswa LPDP, kuota haji, kripto,
kejadian luar negeri. Untuk query ini `answerable: false` dan seluruh judgment
bernilai 0. Metrik yang dipakai adalah `no_answer_false_reference_rate`: berapa
persen query negatif yang tetap mengembalikan dokumen. Nilai 1,0 berarti sistem
selalu mengarang rujukan untuk pertanyaan di luar KB.

## Catatan tinjauan pemilik (E-5)

Pemilik menyetujui judgment pada 2026-12-06. Pertanyaan tinjauan dipertahankan
di bawah sebagai catatan:
1. Grade 3 vs 2: grade 3 dipakai hanya bila dokumen itu sendiri yang menjadi
   klarifikasi utama.
2. Query negatif: 44 query memang tidak dapat dijawab korpus.
3. Sebaran kategori: 11 kategori Lampiran A, ~11 query per kategori.

## Batasan yang harus dibaca bersama angka

- Query ditulis oleh agent dengan gaya pesan berantai/judul berita, bukan
  diambil dari trafik pengguna.
- Korpus hanya 227 dokumen; banyak topik umum tidak tercakup. Query negatif
  mengukur batas itu, bukan kesalahan model.
- Judgment adalah penilaian satu penulis (agent) dan belum ditinjau manusia.
- Angka presisi rendah sebagian disebabkan korpus kecil: dokumen relevan yang
  belum ada tidak bisa ditemukan.
