# Evaluasi kategori berita v1 — DRAFT

Status: **label disetujui pemilik (E-4, 2026-12-06)**. Ambang yang dipakai:
`CATEGORY_MIN_SCORE=0.0`, `CATEGORY_MIN_MARGIN=0.02`.

Tanggal: 2026-12-06. Dataset: `category-eval-v1` versi `1.0.0`, 132 klaim
(12 per kategori Lampiran A), SHA-256 query
`9fd1e6b53e9ca41b24bd1b91d2024c68b826e9557730a1ca6ca8918989a440ee`.
Prototipe: `category_prototypes.json` versi `1`, agregasi `max`.
Model embedding: `paraphrase-multilingual-MiniLM-L12-v2`, revisi
`e8f8c211226b894fcb81acc59f3b34ba3efd5f42` (sama dengan layanan RAG runtime).

## Hasil baseline (`min_score=0`, `min_margin=0`)

| Metrik | Nilai |
|---|---|
| Akurasi keseluruhan | **0,4470** (59/132) |
| Tingkat fallback `lainnya` | 0,0000 |
| Akurasi kategori selain `lainnya` | 0,4917 (59/120) |

Per kategori:

| Kategori | Benar | Akurasi |
|---|---|---|
| `bencana-cuaca` | 11/12 | 0,917 |
| `kesehatan` | 9/12 | 0,750 |
| `pendidikan` | 9/12 | 0,750 |
| `agama-sosial-budaya` | 8/12 | 0,667 |
| `hiburan-olahraga-gaya-hidup` | 8/12 | 0,667 |
| `penipuan-keamanan-digital` | 4/12 | 0,333 |
| `ekonomi-keuangan` | 3/12 | 0,250 |
| `lingkungan-energi` | 3/12 | 0,250 |
| `politik-pemerintahan` | 3/12 | 0,250 |
| `bantuan-layanan-publik` | 1/12 | 0,083 |
| `lainnya` | 0/12 | 0,000 |

## Sweep ambang (64 kombinasi)

Agregasi `max`/`mean` × `min_score` 0,00–0,50 × `min_margin` 0,00–0,08.
Hasil terbaik:

| Agregasi | min_score | min_margin | Akurasi | Fallback | Recall `lainnya` |
|---|---|---|---|---|---|
| `max` | 0,00 | 0,02 | **0,4697** | 0,167 | 0,417 |
| `max` | 0,20 | 0,02 | 0,4621 | 0,189 | 0,417 |
| `max` | 0,25 | 0,00 | 0,4621 | 0,114 | 0,250 |
| `max` | 0,00 | 0,00 | 0,4470 | 0,000 | 0,000 |

Tidak ada kombinasi yang melampaui **0,47**. Kenaikan terbesar berasal dari
`min_margin=0,02`, yang menaikkan recall `lainnya` dari 0 menjadi 0,417 dengan
biaya fallback 16,7% pada klaim yang sebenarnya berkategori.

## Ambang yang dipakai

Setelah label disetujui pemilik, `min_margin = 0,02` diterapkan (skor dasar tetap
0). Dasar pemilihannya:

- Menaikkan akurasi 0,4470 → **0,4697** dan recall `lainnya` 0 → **0,417**.
- Biayanya 16,7% klaim berkategori jatuh ke `lainnya`; akurasi kategori selain
  `lainnya` turun tipis 0,4917 → 0,4750.
- Stabil: pada leave-one-out 132 kali, konfigurasi ini lebih baik di **132/132**
  lipatan (rerata 0,4697, sd 0,0038), sedangkan baseline 0,4470.
- Tidak ada nilai `min_score` > 0 yang menaikkan akurasi, jadi skor dasar
  dibiarkan 0.

Verifikasi ulang dengan ambang diterapkan menghasilkan **62/132 = 0,4697**
(`reports/revisi-client/category-eval/adopted/results.json`).

## Kesimpulan

1. **Ambang ditetapkan dari data**, bukan ditebak: `margin = 0,02`, skor dasar 0.
   Angka ini konservatif; ia menukar sedikit akurasi kategori dengan kemampuan
   menyatakan `lainnya` saat dua kategori berdekatan.
2. **Pendekatan prototipe belum memadai untuk 11 kategori.** Kategori yang
   prototipenya konkret dan sempit (`bencana-cuaca`, `kesehatan`, `pendidikan`)
   bekerja; kategori yang berbagi kosakata luas (`bantuan-layanan-publik`,
   `politik-pemerintahan`, `ekonomi-keuangan`, `penipuan`) saling tertukar.
   `lainnya` tidak pernah diprediksi tanpa ambang karena selalu ada kategori
   dengan skor kosinus tertinggi.
3. **Runtime berubah hanya pada ambang.** `category_version` tetap `"1"`;
   layanan RAG kini memakai `CATEGORY_MIN_MARGIN=0.02`; lencana publik tetap
   menyebut "perkiraan otomatis" karena akurasi 0,47 belum cukup untuk klaim
   lebih kuat.

## Catatan untuk pemilik

- Label sudah disetujui (E-4, 2026-12-06). Perubahan label berikutnya memerlukan
  persetujuan ulang.
- Akurasi 0,47 tetap rendah. Kategori masih ditampilkan sebagai "perkiraan
  otomatis"; jika angka ini tidak memadai untuk fitur publik, keputusan
  berikutnya adalah mengganti pendekatan atau menyembunyikan kategori di UI —
  bukan menurunkan ambang tanpa data baru.
- Set hanya bersumber dari MAFINDO; memperluas sumber akan menguji kosakata yang
  lebih beragam.

## Berkas

- `results.json` — hasil per klaim pada baseline (termasuk `predictions`).
- `sweep.json` — 64 kombinasi ambang.
- `adopted/results.json` — hasil ulang dengan ambang `margin=0.02` diterapkan.
- `report.md` — dokumen ini.
