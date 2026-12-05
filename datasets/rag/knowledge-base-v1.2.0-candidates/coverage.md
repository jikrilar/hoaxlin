# Coverage kandidat KB v1.2.0

Status: **AUTOMATED_CHECKS_ONLY**. Angka di bawah adalah realisasi pengumpulan,
bukan hasil evaluasi dan bukan bukti kualitas. Tidak ada human review atau
persetujuan pemilik pada tahap ini (gerbang RC.4 / E-3 belum dijalankan).

Target kerja (RC.1, Lampiran A/B): **≥ 25 dokumen per kategori utama**, total
≈ 275–300. Angka target adalah angka kerja, bukan janji hasil.

## Target vs realisasi per kategori

| # | Kategori (Lampiran A) | Topic KB | Target | Realisasi | Status |
|---|---|---|---:|---:|---|
| 1 | `kesehatan` | `kesehatan` | 25 | 0 | belum dikumpulkan |
| 2 | `bencana-cuaca` | `bencana-cuaca` | 25 | 0 | belum dikumpulkan |
| 3 | `politik-pemerintahan` | `pemerintahan` | 25 | **31** | terkumpul, menunggu RC.3 |
| 4 | `ekonomi-keuangan` | `ekonomi-keuangan`, `keuangan-digital`, `pajak` | 25 | 0 | belum dikumpulkan |
| 5 | `penipuan-keamanan-digital` | `keamanan-digital`, `penipuan` | 25 | 0 | belum dikumpulkan |
| 6 | `bantuan-layanan-publik` | `bantuan-publik`, `layanan-publik` | 25 | 0 | belum dikumpulkan |
| 7 | `pendidikan` | `pendidikan` | 25 | 0 | belum dikumpulkan |
| 8 | `lingkungan-energi` | `lingkungan`, `energi` | 25 | 0 | belum dikumpulkan |
| 9 | `hiburan-olahraga-gaya-hidup` | `olahraga`, `hiburan`, `gaya-hidup` | 25 | 0 | belum dikumpulkan |
| 10 | `agama-sosial-budaya` | `agama`, `sosial-budaya` | 25 | 0 | belum dikumpulkan |
| 11 | `lainnya` | — (cadangan) | — | 0 | tidak ditargetkan |
| | **Total** | | **275** | **31** | 11% dari target kerja |

## Realisasi per sumber

| Sumber | Domain | Dokumen |
|---|---|---:|
| MAFINDO / TurnBackHoax.ID | `turnbackhoax.id` | 31 |

Tidak ada dokumen dari domain yang ditolak di `sources-review.md`
(`bnpb.go.id`, `komdigi.go.id`, `kemensos.go.id`, `ojk.go.id`, `bi.go.id`,
`bmkg.go.id`, ANTARA).

## Realisasi per topic KB (`politik-pemerintahan`)

Seluruh 31 dokumen memakai `topic: "pemerintahan"` sesuai pemetaan Lampiran A
untuk kategori ini. Dokumen yang isinya menyentuh tema lain (mis. gaji dokter,
BPJS, harga BBM) **tidak** dimasukkan ke kategori ini dan tidak dimasukkan ke
batch ini, agar pemetaan topik tetap konsisten.

## Catatan kualitas

- 31/31 dokumen lolos `python scripts/validate_rag_knowledge_base.py --candidates`
  (skema, `id` unik, URL HTTP/HTTPS, tanggal valid, tidak ada duplikat
  `id`/konten ternormalisasi).
- Panjang ringkasan 61–75 kata (rentang wajib 60–120).
- Semua `source_url` adalah URL artikel yang dibuka dan dibaca saat pengumpulan.
- `published_at` berasal dari metadata halaman (rentang 2026-09-29 … 2026-12-05);
  tidak ada tanggal yang ditebak dan tidak ada tanggal di masa depan relatif
  terhadap tanggal pengumpulan (2026-12-05).
- Ringkasan memuat satu klaim + klarifikasi. Nama individu non-pejabat tidak
  dimuat; pejabat disebut lewat jabatan/lembaga bila perlu.
- Klaim yang bergantung pada tuduhan pidana terhadap individu tertentu **tidak**
  diambil, sesuai aturan netralitas kategori Politik & Pemerintahan.

## Hasil pemeriksaan otomatis (RC.3)

Dijalankan `scripts/verify_rag_knowledge_base.py` pada berkas kandidat, output
ke direktori baru (`review-report.md` di folder ini). Status laporan:
**`AUTOMATED_CHECKS_ONLY`**.

| Hasil | Jumlah |
|---|---:|
| `APPROVED_BY_AUTOMATED_CHECKS` | 24 |
| `EXCLUDED_BY_AUTOMATED_CHECKS` | 6 |
| `REVIEW_REQUIRED` | 1 |

Seluruh 31 halaman sumber dapat diakses (`SOURCE_VERIFIED`), tanpa
ketidaksesuaian domain/penerbit/judul. Dokumen `EXCLUDED` dan `REVIEW_REQUIRED`
**tidak** masuk snapshot calon; alasan per dokumen ada di `review-report.md`.

Catatan: gate otomatis bersifat konservatif pada cakupan istilah dan entitas.
Tujuh dokumen yang tertahan/tertolak tetap disimpan di `candidates.jsonl`
sebagai kandidat; perbaikan atau pengeluaran final menunggu peninjauan manusia
(RC.4), bukan diputuskan otomatis di sini.

## Dokumen yang diragukan

| ID | Alasan |
|---|---|
| `mafindo-20261204-sugiono-wapres` | Ringkasan menyebut proses pengisian jabatan wakil presiden tanpa merinci mekanisme; perlu peninjauan manusia apakah cukup setia pada sumber. |
| `mafindo-20261123-mantan-kapolri` | Sumber menyebut daftar lengkap mantan Kapolri; ringkasan sengaja tidak memuat nama agar netral. Perlu konfirmasi bahwa pemangkasan ini dapat diterima. |
| `mafindo-20261105-wisma-mpr` | Judul asli memakai ejaan gaya angka (leetspeak). Judul dipertahankan apa adanya sesuai aturan `title` = judul asli. |
