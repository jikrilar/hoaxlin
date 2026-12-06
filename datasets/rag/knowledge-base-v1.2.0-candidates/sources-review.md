# Review domain sumber — kandidat KB v1.2.0

Status: **AUTOMATED_CHECKS_ONLY**. Dokumen ini mencatat pemeriksaan halaman
kebijakan/`robots.txt` per domain sebelum pengumpulan. Ini bukan human review,
bukan persetujuan pemilik, dan bukan penilaian kualitas editorial.

Diperiksa: 2026-12-05. Preseden pengecualian: ANTARA (notice larangan crawl/
indeks AI tanpa izin tertulis) tercatat di
[`../evaluation-v1/relevance-review.md`](../evaluation-v1/relevance-review.md).

Aturan yang dipakai: domain dengan larangan eksplisit (notice, `robots.txt`,
`ai.txt`, atau content-signal) untuk crawl/indeks AI atau penggunaan ulang
**tidak dipakai**. Keraguan dicatat sebagai penolakan, bukan diabaikan.

| Domain | Bukti yang dibaca | Larangan crawl AI / penggunaan ulang | Keputusan |
|---|---|---|---|
| `turnbackhoax.id` | `https://turnbackhoax.id/robots.txt` (200, `User-agent: *` / `Disallow:` kosong); `https://turnbackhoax.id/ai.txt` (404); halaman `ketentuan-layanan` (200); `tentang-kami` (200) | Tidak ada. `robots.txt` mengizinkan seluruh path; `ai.txt` tidak ada; halaman ketentuan memuat klaim kepemilikan materi (klausul kekayaan intelektual umum) tetapi tidak memuat larangan crawl, indeks AI, atau penggunaan ulang. Tidak ditemukan notice larangan seperti pada ANTARA. | **Dipakai**, terbatas: ringkasan sendiri + atribusi `source`/`source_url`, tanpa menyalin teks. |
| `kpu.go.id` | `robots.txt` (200, `User-agent: *` / `Disallow:` kosong); halaman berita (200) | Tidak ada larangan. | Boleh dipakai. Belum dipakai pada batch ini: daftar berita dirender JavaScript dan hanya satu URL artikel terlihat, sehingga tidak ada klarifikasi hoaks yang bisa dipastikan halaman aslinya. |
| `bawaslu.go.id` | `robots.txt` (200, 2027 byte, Disallow hanya `/core/`, `/admin/`, `/search/`, `/user/register`, dsb.) | Tidak ada larangan crawl AI; path publik berita diizinkan. | Boleh dipakai. Belum dipakai pada batch ini: siaran pers yang terdaftar berisi kegiatan pengawasan, bukan klarifikasi klaim yang beredar. |
| `kemenag.go.id` | `robots.txt` (200, `Allow: /`, Disallow `/admin/` dan `/private/`) | Tidak ada larangan crawl AI. | Boleh dipakai. Tidak dipakai pada batch ini (tidak ada klarifikasi klaim politik yang terverifikasi). |
| `bnpb.go.id` | `robots.txt` (200, 2676 byte) memuat Cloudflare content signals: `Content-Signal: search=yes,ai-train=no,use=reference` dan daftar `Disallow: /` untuk ClaudeBot, anthropic-ai, GPTBot, CCBot, Google-Extended, dan crawler latih lain | **Ada pembatasan eksplisit** untuk `ai-train` dan untuk crawler latih yang disebut namanya. `ai-input` tidak dinyatakan `yes`. | **Tidak dipakai.** Pembatasan tertulis pada content-signal diperlakukan sebagai larangan (aturan konservatif). |
| `komdigi.go.id` | `robots.txt` (403, halaman "Access Denied" dari CDN); halaman berita hoaks (403) | Tidak bisa dibaca; penolakan berasal dari CDN, bukan isi kebijakan. | **Tidak dipakai pada batch ini.** Tidak dapat diverifikasi, jadi tidak diklaim diizinkan. Catatan: 6 dokumen Komdigi lama tetap ada di snapshot v1.1.1 dan tidak diubah. |
| `kemensos.go.id` | `robots.txt` (403, halaman challenge Cloudflare) | Tidak bisa dibaca. | **Tidak dipakai.** Tidak terverifikasi. |
| `ojk.go.id` | `robots.txt` (200, tetapi isinya halaman "Request Rejected") | Tidak bisa dibaca. | **Tidak dipakai.** Tidak terverifikasi. |
| `pajak.go.id` | `robots.txt` (200, `Allow: /`, Disallow `/api/`, `/healthz`, `/readyz`) | Tidak ada larangan crawl AI. | Boleh dipakai. Tidak dipakai pada batch ini. |
| `bi.go.id` | `robots.txt` tidak dapat diambil (koneksi di-reset saat fetch) | Tidak bisa dibaca. | **Tidak dipakai.** Tidak terverifikasi. |
| `bmkg.go.id` | `robots.txt` (403, body JSON `Forbidden`) | Tidak bisa dibaca. | **Tidak dipakai.** Tidak terverifikasi (domain ini sudah ada di snapshot lama; tidak diubah). |
| `kemkes.go.id` | `robots.txt` (404, halaman 404 situs) | Tidak ada `robots.txt`; tidak ada larangan tertulis yang ditemukan. | Boleh dipakai. Tidak dipakai pada batch ini. |
| `cekfakta.com` | `robots.txt` (200, `User-agent: *` / `Disallow:` kosong) | Tidak ada larangan. | Boleh dipakai sebagai pelengkap. Tidak dipakai pada batch ini (tidak ada halaman klarifikasi spesifik yang berhasil dipastikan). |
| `antara` (semua subdomain) | Preseden `../evaluation-v1/relevance-review.md` | Ada notice larangan crawl/indeks AI tanpa izin tertulis. | **Dikecualikan** (tidak dipakai sebagai `source_url`, termasuk artikel ANTARA yang dikutip sebagai referensi di dalam cek fakta). |

## Catatan pemakaian

- Satu klaim per dokumen, diringkas dengan kata sendiri; tidak menyalin kalimat
  sumber lebih dari frasa pendek.
- `source_url` selalu URL publikasi asli halaman yang dibuka dan dibaca saat
  pengumpulan, bukan URL agregator, PDF kompilasi, atau URL hasil tebakan.
- `published_at` diambil dari metadata `datePublished` halaman; bila tidak ada,
  ditulis `null`. Tidak ada tanggal yang ditebak.
- Tidak ada HTML mentah yang disimpan di repository.
- Kompilasi "Isu Hoaks Harian" milik dinas daerah tidak dipakai sebagai
  `source_url`; tidak ada dokumen dari jenis itu pada batch ini.
- Status dokumen pada `candidates.jsonl` adalah
  `COLLECTED_PENDING_AUTOMATED_CHECKS` sampai RC.3 dijalankan.
