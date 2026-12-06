# Ringkasan Revisi Client

Tanggal: 2026-12-06. Acuan: [`PLAN-revisi-client.md`](../../PLAN-revisi-client.md).

## Status per tahap

| Tahap | Isi | Status | Branch |
|---|---|---|---|
| S0 | Rencana, baseline, verifikasi asumsi | selesai | `docs/revisi-client-s0` |
| A | Tanggal rilis model BERT (`released_at`) | selesai | `feat/revisi-a-model-release-date` |
| B | Kategori berita + statistik per kategori | selesai | `feat/revisi-b-news-category` |
| C | KB v1.2.0 (227 dokumen) | selesai | `feat/revisi-c-kb-v1-2-0` |
| D | Relevansi referensi RAG (`min_score=0.60`) | selesai | `feat/revisi-d-rag-relevance` |
| E | Verifikasi (regresi, tumpukan nyata, MySQL, QA, runbook) | selesai | `chore/revisi-e-verification` |

30 dari 33 grup tugas di plan berstatus selesai. Sisa: satu item kondisional RD.5
(tidak berlaku) dan §0.2 (definisi, bukan tugas).

## Keputusan pemilik yang tercatat

| Gerbang | Keputusan | Tanggal | Bukti |
|---|---|---|---|
| E-1 | Tanggal rilis baseline `v1.0.0` = **2026-08-21** | — | `stage-a.md`, `BERT_BASELINE_RELEASED_AT` |
| E-3 | Sampel KB v1.2.0 (29 dokumen) disetujui | 2026-12-05 | `kb-v1.2.0/` laporan RC |
| E-4 | 132 label set evaluasi kategori disetujui; `margin=0.02` (akurasi 0,4697) | 2026-12-06 | `category-eval/report.md` |
| E-5 | Judgment `evaluation-v2` disetujui | 2026-12-06 | `rag/rd1.md` |
| E-6 | `min_score = 0.600` | 2026-12-06 | `rag/threshold-decision.md` |

## Keadaan runtime yang dituju

| Aspek | Nilai |
|---|---|
| Classifier | IndoBERT `v1.0.0`, frozen, threshold tidak berubah |
| KB runtime | **v1.2.0, 227 dokumen** (61 dari v1.1.1 + 166 tambahan) |
| `RAG_MIN_SCORE` | **0.60** |
| `RAG_TOP_K` | 3 |
| Kategori berita | 11 kategori, `margin=0.02`, `min_score=0.0`, perkiraan otomatis |
| Tanggal rilis baseline | **2026-08-21** |
| Filter kategori pada retrieval | **tidak diaktifkan** (RD.4: tidak memperbaiki presisi tanpa merusak recall) |

## Angka verifikasi akhir

| Pemeriksaan | Hasil |
|---|---|
| Laravel full suite | 1212 lulus, 4 skip (BERT tidak terjangkau), 25 warning pre-existing, 8734 assertion |
| Pint | PASS, 361 file |
| Node tests | 126 lulus |
| RAG pytest | 66 lulus, 2 warning |
| RAG unittest | 65 lulus |
| Validator KB | 227 dokumen valid |
| QA visual | 20 tangkapan 375/768/1280, 0 pelanggaran kontras, 0 overflow |
| MySQL 8 | migrasi additive + reversible, `whereBetween` efektif |

Tidak ada test yang sebelumnya hijau menjadi merah.

## Batasan yang harus disebut

- **Judgment relevansi** disetujui untuk `evaluation-v2`, bukan untuk seluruh 227
  dokumen. Precision dapat terpengaruh dokumen relevan yang belum dinilai.
- **Kategori berita** akurasi 0,4697 (46,97%) terhadap kategori emas pada set 132 klaim; UI harus tetap
  menyebut "perkiraan otomatis". Bukan fakta, bukan kelas model.
- **`min_score=0.60`** menurunkan recall: `answerable_recall` 0,8593 → 0,7706
  (turun 10,3%), sementara 93,2% query negatif kini menghasilkan nol dokumen.
  Sebagian klaim yang sebenarnya ada di KB akan tampil "tidak ditemukan" —
  trade-off yang dipilih pemilik (E-6).
- **Explanation** bergantung pada kredensial OpenAI yang valid. Kunci tidak valid
  membuat submission `failed`, bukan degradasi (temuan RE.2).
- **RAG tanpa autentikasi**; jangan diekspos ke internet.
- Angka akurasi/retrieval di atas **bukan** klaim peningkatan kualitas produk.

## Item tertunda dan alasannya

| Item | Alasan |
|---|---|
| RD.5 — kirim `topics` dari kategori ke `RetrieveSubmissionEvidence` | RD.4 memutuskan filter kategori **tidak diaktifkan**; item ini kondisional dan tidak berlaku |
| E-7 — syarat penggunaan ulang konten | Tidak memblokir rilis; setiap dokumen sudah diringkas + diatribusikan |
| E-8 — kategori tampil di hasil publik | Sudah diputuskan **ya** dan diimplementasikan (RB.7) |

## Rilis

Langkah rilis ada di [`deploy-runbook.md`](deploy-runbook.md). Agent **tidak**
menjalankannya. Backup MySQL lebih dulu; migrasi additive; rollback tersedia.

## Berkas bukti

| Dokumen | Isi |
|---|---|
| `baseline.md` | baseline S0 |
| `verifikasi.md` | konfirmasi asumsi plan |
| `stage-a.md`, `stage-b.md` | laporan Tahap A dan B (C/D ada di `rag/` dan laporan RC) |
| `final.md` | regresi penuh RE.1 |
| `re2.md`, `re3.md`, `re4.md` | tumpukan nyata, MySQL, QA visual |
| `after/re4/` | 20 tangkapan layar |
| `rag/` | evaluasi retrieval, threshold, filter, ringkasan |
| `category-eval/` | evaluasi kategori |
| `deploy-runbook.md` | runbook pemilik |
