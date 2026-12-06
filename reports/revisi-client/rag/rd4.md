# RD.4 — Eksperimen filter kategori (hasil: tidak diaktifkan)

Tanggal: 2026-12-06. Branch: `feat/revisi-d-rag-relevance`.

## Yang dibangun

Parameter opsional pada `POST /retrieve`, semuanya kompatibel mundur:

| Field | Nilai | Default |
|---|---|---|
| `topics` | daftar slug topik KB, maks 20 | `null` |
| `topic_filter` | `none` \| `hard` \| `soft` | `none` |
| `topic_boost` | −1,0 … 1,0 | `0.0` |

- **`hard`** hanya mengembalikan dokumen dengan topik terpilih; bila hasil kosong
  filter dilepas (fallback ke tanpa-filter).
- **`soft`** menaikkan urutan dokumen bertopik terpilih, tetapi **skor yang
  dilaporkan tetap cosine mentah** agar kontrak `score ∈ [-1, 1]` tidak berubah.
- Tanpa `topics`, perilaku identik dengan sebelumnya — dibuktikan
  `test_retrieve_without_topics_is_unchanged`.

## Metode evaluasi

- Dataset: `evaluation-v2` (121 query, 44 negatif), korpus v1.2.0 (227 dokumen).
- `top_k=3`, `min_score` 0,0 dan 0,60.
- Dua sumber kategori:
  - **kategori emas** — kategori Lampiran A yang diturunkan dari dokumen grade-3;
  - **kategori hasil klasifikasi** — `/categorize` dengan `min_margin=0,02`
    (kondisi produksi).
- Kesesuaian kategori otomatis vs emas: **49/121 = 40,5%**.

## Hasil

| Mode | Recall@3 | nDCG@3 | MRR | Precision@3 | Query negatif mengembalikan dokumen |
|---|---|---|---|---|---|
| **Baseline, `min_score=0`** | **0,8593** | **0,9079** | **0,9610** | **0,2424** | 1,0000 |
| Hard filter, kategori emas | 0,8918 | 0,9318 | 0,9805 | 0,2534 | 1,0000 |
| Hard filter, kategori klasifikasi | 0,6775 | 0,7028 | 0,7468 | 0,1873 | 1,0000 |
| Soft boost 0,25, kategori emas | 0,8918 | 0,9318 | 0,9805 | 0,2534 | 1,0000 |
| Soft boost 0,25, kategori klasifikasi | 0,8203 | 0,8485 | 0,8961 | 0,2286 | 1,0000 |
| **Baseline, `min_score=0,60`** | **0,7706** | **0,8320** | **0,8961** | **0,2121** | **0,0682** |
| Hard filter, kategori emas | 0,7641 | 0,8292 | 0,8961 | 0,2094 | 0,0682 |
| Hard filter, kategori klasifikasi | 0,6277 | 0,6609 | 0,7143 | 0,1708 | 0,0682 |
| Soft boost 0,25, kategori emas | 0,7706 | 0,8320 | 0,8961 | 0,2121 | 0,0682 |
| Soft boost 0,25, kategori klasifikasi | 0,7706 | 0,8298 | 0,8961 | 0,2121 | 0,0682 |

## Keputusan: **tidak diaktifkan**

Kriteria RD.4: pilih hanya bila terbukti memperbaiki presisi **tanpa merusak
recall secara berarti**.

1. **Filter tidak menyentuh masalah utama.** `no_answer_false_reference_rate`
   tetap **1,0000** pada `min_score=0` dan tetap **0,0682** pada `min_score=0,60`
   untuk semua mode. Filter topik tidak membuat query di luar KB menjadi kosong;
   hanya ambang skor yang melakukannya.
2. **Keuntungan hanya muncul dengan kategori emas.** Hard/soft filter menaikkan
   recall 0,859 → 0,892 (+3,8%) — tetapi itu memakai kategori yang **tidak
   tersedia saat runtime**.
3. **Dengan kategori nyata, hasilnya merusak.** Hard filter menjatuhkan recall
   0,859 → 0,678 (−21%) dan nDCG 0,908 → 0,703. Soft boost lebih ringan tetapi
   tetap menurunkan recall 0,859 → 0,820 dan nDCG → 0,849.
4. **Pada ambang produksi 0,60, soft boost dengan kategori nyata tidak
   memperbaiki apa pun** (recall 0,7706 identik; nDCG 0,8320 → 0,8298 sedikit
   lebih buruk). Hard filter tetap merusak: recall 0,771 → 0,628.

Penyebab utamanya kesesuaian kategori 40,5%: filter yang salah membuang dokumen
relevan lebih banyak daripada yang diselamatkannya.

## Failure analysis

- **Contoh kelas kegagalan**: query tentang BPJS/PKH diklasifikasikan
  `bantuan-layanan-publik`, tetapi dokumen yang benar bertopik
  `layanan-publik`/`bantuan-publik`. Ketika kategori jatuh ke `lainnya`
  (28 dari 121 query), filter tidak aktif sama sekali — sehingga soft boost
  kehilangan efeknya dan hard filter jatuh ke fallback.
- **Kategori `lainnya` tidak punya topik**, jadi 28 query tidak mendapat boost
  maupun filter; ini menetralkan sebagian besar potensi perbaikan.
- **Hard filter dengan kategori salah** bisa mengosongkan hasil; fallback
  menyelamatkan dari kekosongan tetapi menghapus seluruh manfaat filter.

## Status kode

Parameter `topics`/`topic_filter`/`topic_boost` **tetap ada** di RAG service
sebagai kemampuan eksplisit yang diuji, tetapi **tidak dipakai** oleh Laravel:
`RetrieveSubmissionEvidence` tidak mengirim `topics`, sehingga runtime berjalan
seperti baseline. Ini adalah hasil negatif yang sah, bukan kegagalan.

Kode tidak dihapus karena (a) sudah diuji dan kompatibel mundur, (b) diperlukan
bila dataset evaluasi diperbesar dan akurasi kategori meningkat. Menghapusnya
akan menghilangkan kemampuan yang terbukti tidak berbahaya.

## Berkas

- `rd4-experiment.json` — angka mentah 10 konfigurasi.
- Test: 5 di `rag-service/tests/test_service.py`.
