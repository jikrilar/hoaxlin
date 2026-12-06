# Blocker — Revisi Client

Catatan hambatan yang menghentikan atau membatasi tugas, serta keputusan pemilik
yang belum ada. Satu entri per blocker. Jangan menebak nilai yang hilang
(tanggal, ambang, URL); catat sebagai blocker.

Format entri:

```markdown
## YYYY-MM-DD — <tugas>

- **Masalah:** <apa yang menghambat, termasuk perintah/pesan aktual>
- **Yang dibutuhkan:** <keputusan/akses/data dari siapa>
- **Status:** terbuka | tertutup (<tanggal, cara diselesaikan>)
```

## 2026-11-28 — Baseline S0, `npm run build` di host

- **Masalah:** `npm run build` di host gagal:
  `[@tailwindcss/vite:generate:build] Can't resolve
  '../../../../vendor/filament/filament/resources/css/theme.css' in
  'resources/css/filament/admin'`. Host tidak punya `vendor/` (tidak ada
  dependency Composer host, sesuai `AGENTS.md` §6). Ini batasan lingkungan, bukan
  cacat kode.
- **Yang dibutuhkan:** tidak ada keputusan pemilik. Build diverifikasi di image
  `hoaxlin-app:frontend-build` (berisi `node_modules` + `vendor`): lulus, 25
  modul, 4,03 s. Untuk pemeriksaan frontend berikutnya gunakan container, bukan
  host, atau sediakan `vendor/` host.
- **Status:** tertutup (2026-11-28, workaround container; kegagalan host tetap
  dicatat di `baseline.md`).
## 2026-11-28 — Tahap D, perintah evaluasi RD.2/RD.3

- **Masalah:** `scripts/evaluate_rag_retrieval.py` tidak mendukung perintah yang
  ditulis plan. (a) `top_k` hard-coded 5, tidak ada flag `--top-k`, sehingga
  baseline RD.2 "tanpa `min_score`, `top_k=3`" tidak bisa dijalankan apa adanya.
  (b) Kandidat threshold hard-coded `0.0…0.9` langkah 0.1
  (`DEFAULT_THRESHOLD_CANDIDATES`), bukan sweep 0.20–0.70 langkah 0.025 seperti
  RD.3. (c) Skema query v1 menolak `relevant_document_ids: []`
  (`relevant_document_ids_must_be_nonempty`), padahal RD.1 mewajibkan ≥30% query
  negatif; dukungan query negatif hanya ada di skema evaluasi `2.0.0`
  (`answerable`/`judgments`/`judgments_complete`). (d) Manifest menolak versi
  selain `1.0.0`/`2.0.0`, jadi evaluation-v2 harus memakai skema `2.0.0`.
- **Yang dibutuhkan:** keputusan pemilik/implementasi pada Tahap D — perluas
  evaluator (flag `top_k`, sweep parameter, dan/atau pakai skema 2.0.0) sebelum
  RD.2/RD.3 dijalankan. Jangan mengubah laporan historis.
- **Status:** terbuka.

## 2026-11-28 — Tahap C, validator menolak versi KB baru

- **Masalah:** `scripts/validate_rag_knowledge_base.py` membatasi
  `SUPPORTED_VERSIONS = {"1.0.0", "1.1.0", "1.1.1"}`
  (`scripts/validate_rag_knowledge_base.py:19`). Snapshot `1.2.0` yang direncanakan
  RC.5 akan ditolak validator sampai daftar itu diperluas.
- **Yang dibutuhkan:** penambahan `1.2.0` ke `SUPPORTED_VERSIONS` sebagai bagian
  RC.5 (bukan menebak atau memaksa validasi lolos). Belum ada keputusan pemilik
  yang menghalangi; ini pekerjaan implementasi yang harus dijadwalkan.
- **Status:** tertutup (2026-12-05, RC.5 menambahkan `1.2.0` ke
  `SUPPORTED_VERSIONS`; validator melaporkan `227 documents`).

## 2026-11-28 — Tahap B, RD.6 tidak punya sumber data degradasi

- **Masalah:** halaman hasil tidak dapat membedakan "tidak ada referensi relevan"
  dari "layanan referensi tidak tersedia". Kegagalan RAG hanya tercatat sebagai
  event `degraded` (admin), dan `submissions`/`detection_results` tidak punya
  penanda retrieval gagal; `DeteksiController::hasil()` tidak memuat
  `processingEvents`.
- **Yang dibutuhkan:** desain jalur data status retrieval yang aman untuk publik
  (RD.6). Belum ada keputusan pemilik; jangan menebak dengan menampilkan
  "tidak ditemukan" untuk kedua kasus.
- **Status:** terbuka.

## 2026-12-05 — RB.2e, evaluasi kategori dan ambang

- **Masalah:** RB.2e mewajibkan `datasets/category-eval-v1/` (≥12 klaim per
  kategori yang ditulis ulang dari publikasi cek-fakta/instansi publik) dengan
  label kategori yang **disetujui pemilik** (Lampiran E-4), lalu pemilihan
  `min_score_kategori`/`margin` dari hasil evaluasi. Tanpa persetujuan itu,
  label mana pun akan menjadi tebakan agent dan ambangnya angka karangan —
  keduanya dilarang plan dan `AGENTS.md`.
- **Yang dibutuhkan:** keputusan pemilik E-4 atas daftar kategori (Lampiran A /
  `config/news_categories.php`) dan persetujuan label set evaluasi kategori.
  Setelah itu RB.2e dapat membuat set, menjalankan evaluator, dan mengusulkan
  ambang; pemilik memilih nilai akhir.
- **Status:** tertutup (2026-12-06). Pemilik menyetujui 132 label (E-4);
  `datasets/category-eval-v1/` berstatus `OWNER_APPROVED`; ambang
  `CATEGORY_MIN_MARGIN=0.02` dan `CATEGORY_MIN_SCORE=0.0` dipakai, dipilih## 2026-12-06 — E-1, tanggal rilis baseline sudah diputuskan tetapi belum terpasang di runtime

- **Masalah:** pemilik menetapkan `v1.0.0` = `2026-08-21` dan nilai sudah ada di
  `.env` lokal. Container `app` yang berjalan dibuat 2026-11-26, sebelum kode
  Tahap A: `config/services.php` di dalamnya belum punya
  `baseline_released_at` dan migrasi `released_at` belum diterapkan. Karena itu
  seeder/command belum bisa mengisi kolom, dan UI masih menampilkan
  "Belum tersedia".
- **Yang dibutuhkan:** bukan keputusan pemilik lagi, melainkan langkah rilis
  `RE.5`: build ulang image, `up -d --force-recreate app queue scheduler`,
  `php artisan migrate --force`, lalu seeder/command tanggal. Tanpa itu jangan
  mengklaim tanggal tampil.
- **Status:** terbuka (menunggu rilis; bukan blocker desain).

## 2026-12-05 — RC.2/RC.4, cakupan kandidat KB v1.2.0 dan gerbang peninjauan (diperbarui)

- **Pembaruan 2026-12-05 (sore):** pemilik mengizinkan penelusuran manual domain
  instansi dan meminta target 275 dokumen dipertahankan. Realisasi kini 255
  dokumen pada sembilan kategori; 137 lolos saringan otomatis. Persetujuan
  pemilik tercatat hanya untuk sampel 6 dokumen `politik-pemerintahan`;
  kumpulan diperluas (69 dokumen sampel) **belum** ditinjau. Snapshot v1.2.0
  (RC.5) tetap diblokir sampai E-3 diperbarui.
- **Shortfall:** `hiburan-olahraga-gaya-hidup` baru 6 dokumen (target 25);
  `penipuan` dan `agama`/`sosial-budaya` belum punya dokumen yang lolos gate
  otomatis meski seluruh sumbernya terverifikasi. Gate `sufficient_content`
  menolak 107 dokumen karena cakupan istilah/entitas, bukan karena isi salah.
- **Yang dibutuhkan:** persetujuan E-3 untuk kumpulan diperluas; keputusan
  apakah gate otomatis yang konservatif boleh dilonggarkan (mis. mengizinkan
  sinonim/entitas yang disebut tanpa nama lengkap) atau dokumen yang tertahan
  cukup dikeluarkan.
- **Status:** tertutup (2026-12-05). Pemilik menyetujui 69 dokumen sampel;
  snapshot v1.2.0 dibuat dengan 227 dokumen (137 lolos gate + 29 dari sampel).
  Shortfall 255-vs-275 dan gate yang menahan 107 dokumen tetap dicatat sebagai
  keterbatasan, bukan blocker.

## 2026-12-05 — RC.2/RC.4, cakupan kandidat KB v1.2.0 dan gerbang peninjauan

- **Masalah:** baru kategori `politik-pemerintahan` yang terkumpul (31 dokumen
  dari `turnbackhoax.id`). Target kerja 275 dokumen untuk 10 kategori belum
  tercapai, dan beberapa domain prioritas tidak dapat dipakai karena
  pembatasan/penolakan yang tidak dapat diverifikasi: `bnpb.go.id` memuat
  content-signal `ai-train=no` plus `Disallow` untuk ClaudeBot/GPTBot/CCBot
  (ditolak), sedangkan `komdigi.go.id`, `kemensos.go.id`, `ojk.go.id`,
  `bi.go.id`, dan `bmkg.go.id` menolak akses `robots.txt` sehingga tidak dapat
  dipastikan diizinkan. Detail per domain ada di
  `datasets/rag/knowledge-base-v1.2.0-candidates/sources-review.md`.
- **Masalah (lanjutan):** RC.4 adalah gerbang pemilik (E-3). `human-review-sample.md`
  sudah disiapkan tetapi belum ditinjau; snapshot v1.2.0 (RC.5) tidak boleh
  dibuat sebelum persetujuan tercatat.
- **Yang dibutuhkan:** (a) keputusan pemilik E-3 atas sampel di
  `datasets/rag/knowledge-base-v1.2.0-candidates/human-review-sample.md`;
  (b) keputusan pemilik apakah sumber tingkat-2 selain MAFINDO (mis.
  `cekfakta.com`, Liputan6/Tempo Cek Fakta) dan domain instansi yang saat ini
  memblokir akses otomatis boleh dipakai lewat penelusuran manual; (c) arahan
  apakah target 275 dokumen dipertahankan atau diturunkan.
- **Status:** tertutup (2026-12-05, disusul persetujuan E-3 dan RC.5). Tidak ada
  training yang dijalankan; model aktif tidak berubah.

## 2026-12-05 — RC.5, build image `rag-service` gagal karena konflik dependency lama

- **Masalah:** `docker build -f rag-service/Dockerfile` gagal pada langkah pip:
  `ResolutionImpossible` karena `torch==2.13.0+cpu` butuh `filelock`, sedangkan
  `rag-service/constraints-runtime.txt` mengunci `filelock==4.2.7` dan versi itu
  tidak tersedia di index `download.pytorch.org/whl/cpu` (HTTP 403).
  Konflik ini **sudah ada sebelum tugas ini**: `constraints-runtime.txt` dan
  `Dockerfile` tidak diubah oleh RC.5, dan kegagalan yang sama tereproduksi dengan
  `python:3.12.12-slim-bookworm` polos memakai berkas constraint yang sama.
  Image `hoaxlin-rag-test:local` yang ada (dibuat 2026-11-26) hanya memuat
  dependensi test, bukan `torch`/`filelock`, sehingga tidak membuktikan langkah
  pip produksi pernah berhasil dengan pin saat ini.
- **Yang dibutuhkan:** tidak lagi.
- **Status:** tertutup (2026-12-05). Pemilik mengizinkan penyesuaian pin;
  `filelock==4.2.7` dinaikkan ke `4.3.3` di `constraints-runtime.txt` dan
  `requirements.txt`, dan `--extra-index-url https://pypi.org/simple` ditambahkan
  pada langkah instalasi `torch` di `rag-service/Dockerfile` agar paket non-torch
  dapat diambil dari PyPI. `docker build -f rag-service/Dockerfile` berhasil;
  image `hoaxlin-rag:v1.2.0` menjalankan service, `/version` = `1.2.0`, 227
  dokumen, `/health/ready` = ready, `/retrieve` 200.

## 2026-12-06 — RE.2, kredensial OpenAI tidak valid di stack uji

- **Masalah:** seluruh 16 pemeriksaan pada stack terisolasi gagal di tahap
  explanation dengan `PROVIDER_REQUEST_REJECTED` (HTTP 401 dari OpenAI).
  Klasifikasi, kategori, dan retrieval berjalan normal sebelum kegagalan itu.
- **Yang dibutuhkan:** kredensial OpenAI yang valid untuk uji tumpukan nyata
  penuh. Bukan keputusan desain; tidak ada kode yang perlu diubah.
- **Status:** terbuka. Tampilan hasil diverifikasi dengan tiga submission yang
  diubah ke `completed` memakai explanation placeholder di database uji
  terpisah; kualitas explanation tidak diklaim.

## 2026-12-06 — RD.6, tampilan "tidak ditemukan" (tertutup)

- **Masalah:** halaman hasil menampilkan pesan "tidak ditemukan referensi" yang
  sama ketika knowledge base kosong hasilnya maupun ketika layanan RAG gagal.
  Kondisi kedua menyiratkan "tidak ada bukti" padahal pencarian tidak selesai.
- **Perbaikan:** `DetectionPresentation::evidenceUnavailable()` membaca event
  `retrieving` berstatus `degraded`/`failed`; kedua controller eager-load
  `processingEvents`; view menampilkan dua pesan berbeda. Bukti visual 375/768/
  1280 px di `reports/revisi-client/after/rd6/`.
- **Status:** tertutup (2026-12-06).

## 2026-12-06 — RD.4, filter kategori tidak diaktifkan (hasil negatif)

- **Masalah:** filter topik (`hard`/`soft`) sudah diimplementasikan dan dievaluasi,
  tetapi dengan kategori otomatis (kesesuaian 40,5%) filter merusak recall
  (hard −21%, soft −4,5%) dan **tidak** mengubah tingkat referensi palsu untuk
  query di luar KB. Filter hanya membantu bila memakai kategori emas, yang tidak
  tersedia saat runtime.
- **Yang dibutuhkan:** tidak ada keputusan pemilik. Ini hasil negatif yang sah
  sesuai kriteria RD.4. Filter tetap ada di service sebagai kemampuan teruji dan
  tidak dikirim oleh Laravel.
- **Status:** tertutup (2026-12-06, keputusan: tidak diaktifkan).

## 2026-12-06 — RD.3, pemilihan ambang menunggu E-6

- **Pembaruan 2026-12-06:** pemilih memilih `min_score=0,600` (E-6). Ambang diterapkan ke runtime pada RD.5.
- **Masalah: sweep 21 kandidat (0,200–0,700) sudah dijalankan. Dua nilai
  memenuhi kriteria RD.3: `min_score=0,600` (recall −10,3%, query negatif bersih
  93,2%) dan `0,625` (recall −14,1%, bersih 97,7%). Plan mewajibkan **pemilik**
  memilih; agent hanya mengusulkan 0,600.
- **Yang dibutuhkan:** keputusan E-6: terima 0,600, terima 0,625, atau tolak
  keduanya. Persetujuan judgment (E-5) harus mendahului keputusan ini.
- **Status:** tertutup (2026-12-06, keputusan E-6 = 0,600; RD.5 menerapkan).

## 2026-12-06 — RD.1, judgment evaluation-v2 menunggu E-5

- **Pembaruan 2026-12-06:** pemilik menyetujui 121 judgment (E-5). Status dataset menjadi `OWNER_APPROVED`.
- **Masalah: `datasets/rag/evaluation-v2/` sudah berisi 121 query (77
  answerable, 44 negatif) dengan judgment lengkap untuk 227 dokumen, tetapi
  judgment dibuat oleh agent dan **belum ditinjau pemilik**. Sesuai plan, status
  tetap `DRAFT`.
- **Yang dibutuhkan:** pemilik meninjau `datasets/rag/evaluation-v2/relevance-review.md`
  dan memutuskan: (a) setujui judgment sehingga RD.3 boleh memilih ambang,
  (b) minta sebagian query dinilai ulang, atau (c) set diperbesar dulu.
- **Status:** tertutup (2026-12-06, persetujuan E-5).
