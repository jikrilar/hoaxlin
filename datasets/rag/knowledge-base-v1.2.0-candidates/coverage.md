# Coverage kandidat KB v1.2.0

Status: **AUTOMATED_CHECKS_ONLY**. Angka di bawah adalah realisasi pengumpulan dan
hasil saringan otomatis, bukan hasil evaluasi dan bukan bukti kualitas. Tidak ada
klaim human review untuk kumpulan yang diperluas; persetujuan pemilik pada
2026-12-05 hanya mencakup sampel 6 dokumen kategori `politik-pemerintahan`
(lihat `human-review-sample.md`).

Target kerja (RC.1, Lampiran A/B): **≥ 25 dokumen per kategori utama**, total
≈ 275–300. Angka target adalah angka kerja, bukan janji hasil.

## Target vs realisasi

`Terkumpul` = dokumen di `candidates.jsonl`. `Lolos otomatis` =
`APPROVED_BY_AUTOMATED_CHECKS` pada `review-report.md`.

| # | Kategori (Lampiran A) | Topic KB | Target | Terkumpul | Lolos otomatis |
|---|---|---|---:|---:|---:|
| 1 | `kesehatan` | `kesehatan` | 25 | 35 | 27 |
| 2 | `bencana-cuaca` | `bencana-cuaca` | 25 | 29 | 25 |
| 3 | `politik-pemerintahan` | `pemerintahan` | 25 | 31 | 24 |
| 4 | `ekonomi-keuangan` | `ekonomi-keuangan` (+ `pajak`) | 25 | 30 | 24 |
| 5 | `penipuan-keamanan-digital` | `penipuan` (+ `keamanan-digital`) | 25 | 27 | 0 |
| 6 | `bantuan-layanan-publik` | `bantuan-publik`, `layanan-publik` | 25 | 17 | 9 |
| 7 | `pendidikan` | `pendidikan` | 25 | 21 | 10 |
| 8 | `lingkungan-energi` | `lingkungan`, `energi` | 25 | 23 | 15 |
| 9 | `hiburan-olahraga-gaya-hidup` | `olahraga`, `hiburan`, `gaya-hidup` | 25 | 6 | 3 |
| 10 | `agama-sosial-budaya` | `agama`, `sosial-budaya` | 25 | 36 | 0 |
| 11 | `lainnya` | — (cadangan) | — | 0 | 0 |
| | **Total** | | **275** | **255** | **137** |

## Realisasi per sumber

| Sumber | Domain | Terkumpul | Lolos otomatis |
|---|---|---:|---:|
| MAFINDO / TurnBackHoax.ID | `turnbackhoax.id` | 255 | 137 |

Tidak ada dokumen dari domain yang ditolak di `sources-review.md`
(`bnpb.go.id`, `komdigi.go.id`, `kemensos.go.id`, `ojk.go.id`, `bi.go.id`,
`bmkg.go.id`, ANTARA).

## Hasil saringan otomatis (RC.3)

Dijalankan `scripts/verify_rag_knowledge_base.py` pada berkas kandidat, output ke
direktori baru (`review-report.md` di folder ini). Status laporan:
**`AUTOMATED_CHECKS_ONLY`**.

| Hasil | Jumlah |
|---|---:|
| `SOURCE_VERIFIED` | 255 |
| `CONTENT_SUPPORTED` | 137 |
| `CONTENT_PARTIALLY_SUPPORTED` | 118 |
| `CONTENT_UNSUPPORTED` | 0 |
| `APPROVED_BY_AUTOMATED_CHECKS` | 137 |
| `EXCLUDED_BY_AUTOMATED_CHECKS` | 107 |
| `REVIEW_REQUIRED` | 11 |

Semua 255 halaman sumber dapat diakses dan cocok domain/penerbit/judulnya. Tidak
ada satu pun dokumen yang `CONTENT_UNSUPPORTED`, jadi tidak ada ringkasan yang
memuat angka yang tidak ada di sumber. Penolakan hampir seluruhnya berasal dari
gate konservatif `sufficient_content` (cakupan istilah/entitas di bawah ambang),
bukan dari isi yang salah. Gate itu tidak membedakan "ringkasan kurang panjang"
dari "ringkasan memakai istilah yang tidak persis sama dengan halaman", sehingga
label `TOO_SHORT` pada laporan menyesatkan untuk dokumen 60–90 kata.

Dokumen `EXCLUDED` dan `REVIEW_REQUIRED` **tidak** masuk snapshot calon.

## Catatan kualitas

- 255/255 lolos `python scripts/validate_rag_knowledge_base.py --candidates`
  (skema, `id` unik, URL HTTP/HTTPS, tanggal valid, tidak ada duplikat
  `id`/konten ternormalisasi).
- Panjang ringkasan 60–91 kata (rentang wajib 60–120).
- Semua `source_url` adalah URL artikel yang dibuka dan dibaca saat pengumpulan.
- `published_at` berasal dari metadata halaman (rentang 2026-01-23 … 2026-12-05);
  tidak ada tanggal yang ditebak dan tidak ada tanggal di masa depan relatif
  terhadap tanggal pengumpulan.
- Kategori `politik-pemerintahan`, `agama`, dan `sosial-budaya` hanya memakai
  cek-fakta MAFINDO (penandatangan IFCN, terverifikasi 6/10/2026); tidak ada
  tuduhan pidana terhadap individu yang dijadikan klaim.
- Variasi bentuk klaim: penipuan tautan/lowongan/undian, angka palsu, kutipan
  palsu, video/audio hasil rekayasa AI, konteks waktu dipindahkan, dan dokumen
  palsu.

## Dokumen yang diragukan

| ID | Alasan |
|---|---|
| `mafindo-20261205-kuis-rans` | Tanggal publikasi sama dengan tanggal pengumpulan (batas atas). |
| `mafindo-20261204-sugiono-wapres` | Menyebut mekanisme pengisian jabatan tanpa merinci; perlu peninjauan manusia. |
| `mafindo-20261123-mantan-kapolri` | Sumber memuat daftar nama mantan Kapolri; ringkasan sengaja tidak memuat nama. |
| `mafindo-20261105-wisma-mpr` | Judul asli memakai ejaan gaya angka (leetspeak), dipertahankan apa adanya. |
| `mafindo-20260206-bendera-israel` | Klaim menyentuh simbol negara asing; perlu konfirmasi netralitas. |

## Shortfall

- Target 275 dokumen **belum tercapai** (255 terkumpul). Kekurangan terbesar ada
  pada kategori `hiburan-olahraga-gaya-hidup` (6 dari 25) karena indeks
  TurnBackHoax untuk topik itu terbatas.
- Kategori `penipuan` dan `agama`/`sosial-budaya` belum memiliki dokumen yang
  lolos gate otomatis meskipun seluruh dokumennya `SOURCE_VERIFIED` dan
  `CONTENT_SUPPORTED`/`PARTIALLY_SUPPORTED`; ini efek gate, bukan bukti isi salah.
- Sumber resmi instansi belum dipakai: domain prioritas Tingkat 1 diblokir atau
  dibatasi (lihat `sources-review.md`), dan pemilik mengizinkan penelusuran
  manual, tetapi halaman klarifikasi instansi yang cocok belum ditemukan untuk
  kategori yang tersisa.
