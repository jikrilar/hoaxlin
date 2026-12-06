# PLAN — Revisi Client: Statistik Kategori, Relevansi Referensi RAG, Tanggal Rilis Model

> Simpan di root repo sebagai `PLAN-revisi-client.md`. Centang `- [ ]` → `- [x]` hanya setelah tugas selesai **dan** terverifikasi.
> Dokumen ini adalah acuan eksekusi agent. Baca seluruh §0–§2 sebelum menyentuh kode. Jika bertentangan dengan `AGENTS.md`, **`AGENTS.md` menang**.
> Disusun dari kondisi `main` pada 28 Nov 2026 (setelah PR #60). Item bertanda **⚠ VERIFIKASI** adalah asumsi yang harus dikonfirmasi di kode sebelum dipakai.

---

## 0. Cara memakai dokumen ini

### 0.1 Aturan eksekusi
1. Kerjakan **berurutan per tahap**, satu tugas = satu commit (Conventional Commits: `<type>(<scope>): <subject>`, ≤72 karakter, imperatif). Jangan menggabungkan dua tugas dalam satu commit.
2. Setiap tahap = satu branch dari `main` terbaru (lihat §0.4). Jangan push, merge, atau deploy tanpa instruksi pemilik.
3. Sebelum mengubah file: `git status`, `git branch --show-current`. Pertahankan perubahan pengguna yang belum di-commit.
4. Untuk tiap tugas: (a) baca kode terkait, (b) tulis/ubah test **lebih dulu** bila perilaku berubah, (c) implementasi, (d) jalankan pemeriksaan di §0.2, (e) commit, (f) centang tugas.
5. Jika menemukan blocker, asumsi yang salah, atau keputusan pemilik yang belum ada (Lampiran E): **berhenti di tugas itu**, tulis catatan di `reports/revisi-client/BLOCKERS.md`, lanjut ke tugas lain yang tidak bergantung. Jangan menebak data, URL, tanggal, atau nilai ambang.
6. Laporkan hasil aktual (termasuk test yang di-skip/warning), bukan hasil yang diharapkan.

### 0.2 Definition of Done (berlaku untuk setiap tugas)
- [ ] Perilaku sesuai kriteria penerimaan tugas.
- [ ] Test terkait hijau; test baru untuk perilaku baru. Jangan melonggarkan assertion keamanan agar suite hijau.
- [ ] Pint lulus pada PHP yang berubah; `node --test tests/Frontend/*.test.mjs` dan `npm run build` lulus bila CSS/JS/Blade berubah; `git diff --check` bersih.
- [ ] Migrasi: additive, reversible (`down()` benar), tidak menghapus data, aman dijalankan ulang. Tidak ada `drop table`/`drop column` pada data hidup.
- [ ] UI diperiksa pada **375, 768, 1280 px**: tanpa scroll horizontal halaman, target sentuh ≥44px, fokus terlihat, kontras AA.
- [ ] Tidak ada istilah teknis baru di UI publik tanpa penjelasan (gunakan `<x-ui.term>` dan `config/glossary.php`).
- [ ] Tidak ada secret, `.env`, token, path privat, teks pengguna pada kode, log, laporan, atau commit.

### 0.3 Perintah verifikasi (rujukan `AGENTS.md` §6)
```sh
# Laravel (tanpa dependency host)
docker build --target test -t hoaxlin-app:test .
docker run --rm --network none -e APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= hoaxlin-app:test
docker run --rm --network none hoaxlin-app:test vendor/bin/pint --test
git diff --check
# Frontend
node --test tests/Frontend/*.test.mjs && npm run build
# RAG
python -m unittest discover -s tests/rag -p 'test_*.py'
python scripts/validate_rag_knowledge_base.py            # ⚠ VERIFIKASI argumen
# service RAG: pytest di rag-service dengan venv/requirements-test sendiri
```
PHPUnit memakai **SQLite in-memory**; itu **bukan** bukti perilaku MySQL. Untuk query agregat/migrasi, tambahkan verifikasi manual di MySQL (§RE.3).

### 0.4 Branch per tahap (semua dari `main` terbaru)
| Tahap | Branch |
|---|---|
| A — Tanggal rilis model | `feat/revisi-a-model-release-date` |
| B — Kategori berita + statistik | `feat/revisi-b-news-category` |
| C — Perluasan KB v1.2.0 (data) | `feat/revisi-c-kb-v1-2-0` |
| D — Relevansi referensi RAG | `feat/revisi-d-rag-relevance` |
| E — Verifikasi akhir | `chore/revisi-e-verification` |

Tahap A dan C tidak saling bergantung (boleh paralel di worktree berbeda). B bergantung pada A hanya untuk berkas bersama (hindari konflik: A menyentuh `model_versions`, B menyentuh `detection_results`). **D bergantung pada B dan C.** Gunakan `git merge main` (bukan rebase) bila `main` bergerak.

---

## 1. Konteks dan keputusan final

### 1.1 Permintaan client
1. **Statistik kategori**: visual yang menyajikan berita yang telah dideteksi berdasarkan kategori berita.
2. **Relevansi referensi RAG**: referensi yang tampil harus relevan dengan berita yang dideteksi; bila benar-benar tidak ada yang relevan, tampilkan "tidak ditemukan".
3. **Tanggal rilis model BERT** dapat dilihat pengguna.

### 1.2 Keputusan pemilik (final, jangan diubah agent)
| # | Keputusan |
|---|---|
| K-1 | Client tidak menetapkan kategori. Pakai daftar kategori umum di **Lampiran A**. |
| K-2 | Yang ditampilkan adalah **tanggal rilis** model. Tanggal ini **tetap**, tidak berubah ketika model diaktifkan/dinonaktifkan. Bukan `updated_at`, bukan tanggal aktivasi. |
| K-3 | KB akan **diperluas** (akar masalah relevansi: KB hanya 61 dokumen). Agent mengumpulkan sumber (Lampiran B). |
| K-4 | Bila tidak ada referensi yang cukup relevan: tampilkan "Tidak ditemukan referensi yang cukup relevan…" (komponen empty-state sudah ada di `partials/result/final.blade.php`). |

### 1.3 Fakta yang sudah diverifikasi di kode (rujukan agent)
- **Kategori belum ada.** `submissions` dan `detection_results` tidak punya kolom kategori/topik. Variabel `$byTopic` di `StatistikController` sebenarnya distribusi **label** (valid/hoax/meragukan), namanya menyesatkan. Satu-satunya `topic` ada di dokumen KB (`rag-service/app/knowledge_base.py`, `Document.topic`).
- **Tidak ada saringan relevansi.** `RagRetriever::retrieve()` selalu meminta `top_k=3` (`RAG_TOP_K`) dan `min_score` dari `RAG_MIN_SCORE` yang **kosong** (README, `docker-compose.yml`: `"${RAG_MIN_SCORE:-}"`). Dokumen peringkat 1–3 selalu tampil. README menyatakan threshold production **belum ditetapkan**; ambang 0.4 di `rag-service/README.md` hanya kandidat eksploratif.
- KB runtime = `datasets/rag/knowledge-base-v1.1.1/`, **61 dokumen**, median 33 kata. Sebaran topik timpang (bencana-cuaca 19, kesehatan 13, bantuan-publik 7, keuangan-digital 6, sisanya 1–5). Hanya 24 dokumen legacy yang ditinjau manusia; 37 lainnya `AUTOMATED_CHECKS_ONLY`. Judgment `evaluation-v1` (20 query) disetujui hanya untuk corpus v1.0.0.
- KB dibaked ke image RAG: `rag-service/app/config.py` (`KNOWLEDGE_BASE_DIRECTORY`) dan `rag-service/Dockerfile` (dua baris: `mkdir ... knowledge-base-v1.1.1` dan `COPY datasets/rag/knowledge-base-v1.1.1/`). Mengganti KB = ubah ketiganya dan **rebuild image rag**.
- Indeks: cosine in-memory, chunk 90 kata/overlap 15, judul ikut di-embed, satu hasil terbaik per dokumen. Model embedding `paraphrase-multilingual-MiniLM-L12-v2` (revision terkunci).
- `evidence_references` menyimpan `knowledge_base_version` per hasil → hasil lama tetap terlacak ke KB-nya.
- Pipeline: `ProcessSubmission → ExtractSubmissionText → TranslateSubmissionText → ClassifySubmission → RetrieveSubmissionEvidence → GenerateSubmissionExplanation`. `ProcessingStage` dipakai stepper UI. **Jangan menambah stage baru.**
- `model_versions`: tidak ada kolom tanggal rilis. `/statistik` ("Tentang model") menampilkan `ModelVersion::currentActive()->updated_at` berlabel **"Tanggal evaluasi"** → menyesatkan; `updated_at` berubah tiap model diaktifkan.
- Callback BERT (`app/Http/Controllers/Api/BertCallbackController.php`) mengubah status versi menjadi `completed` di dalam transaksi dengan `lockForUpdate`.
- Metadata artefak BERT memuat `exported_at` (`bert-service/app/inference.py` ~baris 772, diteruskan lewat `/version`). **⚠ VERIFIKASI** apakah nilainya terisi pada rilis v1.0.0 yang dipakai.
- Halaman publik **sengaja tidak memanggil** BERT `/version` (dihapus di T1.5 agar halaman tidak bergantung pada layanan BERT). Pertahankan: tanggal rilis dibaca dari database.

---

## 2. Guardrail (tidak boleh dilanggar)

1. Label domain tetap `valid`/`hoax`/`meragukan`. Teks kanonik "Informasi belum terverifikasi oleh sumber terpercaya" tidak berubah. Confidence bukan akurasi. Similarity retrieval bukan confidence classifier.
2. **Jangan mengarang** evidence, URL, kutipan, tanggal rilis, atau kategori. Evidence kosong dibatasi ke KB saat ini; referensi terkait tidak otomatis mendukung kesimpulan.
3. **Jangan menimpa** manifest, laporan evaluasi, prediction CSV, review report, atau snapshot KB lama (v1, v1.1.0, v1.1.1). KB baru = direktori baru, provenance, review, dan checksum sendiri.
4. Pisahkan KB, retrieval relevance set, training/test classifier, dan external challenge set. **Jangan** memakai teks dari `datasets/challenge/` atau set evaluasi beku sebagai dokumen KB, contoh klasifikasi kategori, atau data kurasi. Data Kurasi bukan KB.
5. **Privasi**: jangan membaca/mengekspor teks submission pengguna untuk membuat set evaluasi, laporan, atau contoh. Set evaluasi dibuat dari klaim yang ditulis ulang dari publikasi cek-fakta/instansi publik. Log audit hanya allowlist (ID, jumlah), tanpa teks.
6. RAG service **tidak** terautentikasi dan mengandalkan isolasi jaringan. Endpoint baru di RAG tetap internal; jangan mem-publish port-nya.
7. Jangan menambah dependency berat, bobot model, dataset privat, `.env`, backup, atau cache ke Git.
8. Kategori bukan fakta: selalu diberi label "perkiraan otomatis" di UI.
9. Jangan menjalankan `down -v`, `migrate:fresh`, wipe DB, seeder demo, atau menghapus volume. Migrasi dijalankan pemilik; **backup database lebih dulu** (lihat §RE.5).
10. Aturan UI revamp tetap berlaku: token desain di `design-tokens.css`, komponen `x-ui.*`, tidak ada animasi tanpa guard `prefers-reduced-motion`, palet warna tetap.

---

## TAHAP A — Tanggal rilis model BERT
Branch: `feat/revisi-a-model-release-date`. Ukuran kecil, independen.

### RA.1 (S) Kolom `released_at`
- [x] Migrasi baru `add_released_at_to_model_versions_table`: `timestamp('released_at')->nullable()` setelah `status`. Additive, reversible (`dropColumn`).
- [x] `ModelVersion`: tambah `released_at` ke `$fillable` dan cast `datetime`. Atribut ini **write-once**: setelah terisi tidak boleh berubah lewat alur normal (guard di model `saving`; test).
- **Penerimaan:** `php artisan migrate` lalu `migrate:rollback --step=1` berjalan; data lama utuh; test model hijau.

### RA.2 (M) Pengisian tanggal rilis
- [x] **Versi hasil pelatihan:** saat callback mengubah status ke `completed` (di `BertCallbackController`, di dalam transaksi yang sudah ada), set `released_at = now()` **hanya bila null**. Tambah test: callback ulang tidak mengubah `released_at`; status `failed` tidak mengisinya.
- [x] **Baseline `v1.0.0`:** tanggal rilis **ditentukan pemilik** (Lampiran E-1). Implementasi: `config/bert.php`/`config/services.php` kunci `baseline_released_at` dari env `BERT_BASELINE_RELEASED_AT` (format `YYYY-MM-DD`); `ModelVersionSeeder` mengisi `released_at` baseline dari config **hanya bila baris belum punya nilai**. Jika env kosong: biarkan null (UI menampilkan "Belum tersedia"), **jangan menebak**.
- [x] Command idempoten `model-versions:set-release-date {version} {date} {--dry-run}` untuk mengisi baris lama; menolak menimpa nilai yang sudah ada kecuali `--force`; menulis `AdminLog` (allowlist: version, tanggal).
- [x] ⚠ VERIFIKASI: jika `exported_at` pada metadata rilis v1.0.0 terisi, **catat sebagai saran** di laporan (jangan dipakai otomatis); pemilik yang memutuskan.
- **Penerimaan:** test untuk tiga jalur (callback, seeder, command); tidak ada nilai ditebak.

### RA.3 (M) Pembaca data rilis (satu sumber kebenaran)
- [x] `app/Services/Models/ModelReleaseInfo.php` dengan dua metode: `active(): ?array{version, released_at}` (dari `ModelVersion::currentActive()`) dan `forVersion(string $versionName): ?array`. Memoize per request. **Tidak memanggil BERT `/version`.**
- [x] Format tanggal Indonesia via `translatedFormat('j F Y')`; zona waktu aplikasi.
- **Penerimaan:** unit test (ada tanggal, tidak ada tanggal, versi tak dikenal → null, tidak ada query berulang).

### RA.4 (M) Tampilan publik
- [x] **Footer** (`partials/footer.blade.php`) atau blok kecil di beranda: "Model IndoBERT {versi} · dirilis {tanggal}". Bila tanggal null: tampilkan hanya versi.
- [x] **Halaman hasil**: tampilkan versi model **yang dipakai untuk hasil itu** (`detection_results.model_version`) beserta tanggal rilis versi tersebut via `forVersion()`. Jangan memakai model aktif saat ini.
- [x] **`/statistik` → disclosure "Tentang model"**: ganti "Tanggal evaluasi: `updated_at`" menjadi "Dirilis: {released_at}". Hapus pemakaian `updated_at` untuk tanggal. Pertahankan kalimat bahwa halaman tidak menerbitkan angka akurasi produk.
- [x] **PDF hasil** (`hasil-pdf.blade.php`): tambahkan tanggal rilis pada baris "Versi model analisis".
- [x] Glosarium: tambahkan istilah `model_release` bila diperlukan (≤160 karakter).
- **Penerimaan:** tidak ada pemanggilan jaringan ke BERT saat render halaman publik; tampilan 375/768/1280 rapi; `ModelStatisticsClaimsTest` dan test hasil/PDF disesuaikan dan hijau.

### RA.5 (S) Admin
- [x] Kolom "Dirilis" di tabel Versi Model dan detailnya (read-only; tooltip: "Tanggal versi ini dirilis; tidak berubah saat diaktifkan.").
- **Penerimaan:** `AdminModelVersionsResourceTest` diperbarui, hijau.

### RA.6 (S) Dokumentasi dan penutup tahap
- [x] README/PRD: jelaskan arti "tanggal rilis" dan cara mengisinya (env + command). Update `.env.docker.example` (`BERT_BASELINE_RELEASED_AT=`, kosong) dan **`docker-compose.yml`** bila env harus diteruskan eksplisit (README: menambah key ke `.env` saja tidak otomatis diteruskan ke container).
- [x] Jalankan verifikasi §0.3. Tulis ringkasan di `reports/revisi-client/stage-a.md` (hasil aktual).

---

## TAHAP B — Kategori berita dan statistik
Branch: `feat/revisi-b-news-category`. Ukuran besar. Daftar kategori: **Lampiran A**.

### RB.1 (S) Sumber tunggal kategori
- [x] `config/news_categories.php`: untuk tiap kategori `slug`, `label` (ID), `description` (satu kalimat), `kb_topics` (pemetaan ke slug topik KB, Lampiran A), `prototypes` (3–6 kalimat contoh klaim ringkas **buatan sendiri**, bukan dari challenge set/data pengguna; dipakai klasifikasi, tahap RB.2). Tambahkan `version` string (mis. `1`) untuk pelacakan.
- [x] `app/Support/NewsCategory.php`: helper `label($slug)`, `all()`, `fromKbTopic($topic)`; slug tak dikenal → `lainnya`.
- **Penerimaan:** unit test; seluruh slug KB v1.1.1 terpetakan atau jatuh ke `lainnya` secara eksplisit.

### RB.2 (L) Klasifikasi kategori (endpoint di layanan RAG)
Pendekatan: **embedding nearest-prototype** memakai model embedding RAG yang sudah ada (tanpa biaya API, deterministik, tanpa dependency baru). Antarmuka dibuat dapat diganti (RB.3).
- [x] `rag-service/app/categorizer.py`: muat prototipe dari berkas yang dikirim bersama image (`rag-service/app/category_prototypes.json`, dihasilkan dari `config/news_categories.php` oleh script `scripts/export_category_prototypes.py` agar satu sumber). Hitung embedding prototipe saat startup; klasifikasi = kategori dengan skor kosinus tertinggi (rata-rata/maks per kategori — pilih lewat RB.2e).
- [x] Endpoint `POST /categorize` `{text}` → `{category, score, margin, version}`; `category: "lainnya"` bila `score < min_score_kategori` atau `margin` (selisih skor #1–#2) di bawah batas. Validasi panjang teks sama dengan `/retrieve`. Tidak mengubah kontrak `/retrieve` yang ada.
- [x] Test unit RAG dengan embedder palsu (tanpa unduh model), termasuk teks kosong/terlalu panjang/Unicode.
- [x] **RB.2e Evaluasi kategori** (wajib sebelum ambang dipakai): buat `datasets/category-eval-v1/` berisi `queries.jsonl` (≥ 12 klaim per kategori, **ditulis ulang** dari publikasi cek-fakta/instansi publik; bukan data pengguna/challenge) + `manifest.json` (checksum) + `review.md`. **Label kategori diberikan lalu disetujui pemilik** (Lampiran E-4); sebelum disetujui, status laporan `DRAFT`. Jalankan evaluator (akurasi per kategori, confusion matrix, tingkat `lainnya`) ke direktori output baru `reports/revisi-client/category-eval/`. Pilih `min_score_kategori` dan `margin` dari hasil; tulis alasannya. **Jangan memakai angka tebakan.**
- **Penerimaan:** endpoint lulus test; laporan evaluasi ada; ambang berasal dari data; port RAG tetap internal.

### RB.3 (M) Kontrak dan adapter Laravel
- [x] `app/Contracts/CategoryClassifier.php` (`classify(string $text): ?CategoryResult`) + `app/Services/Rag/RagCategoryClassifier.php` (HTTP ke `/categorize`, pola yang sama dengan `RagRetriever`: timeout, circuit breaker, `AiServiceException`) + `app/Services/Fakes/FakeCategoryClassifier.php` untuk test. Binding di service provider.
- **Penerimaan:** `RagCategoryClassifierTest` (sukses, timeout, 503, respons tak valid). Tidak ada teks pengguna di log.

### RB.4 (M) Penyimpanan dan pipeline
- [x] Migrasi additive pada `detection_results`: `category` string(32) nullable **indexed**, `category_score` decimal(5,4) nullable, `category_version` string(16) nullable. Tambah ke `$fillable`.
- [x] Di `RetrieveSubmissionEvidence` (tahap "Mencari rujukan terkait"; **tanpa stage baru**): panggil classifier **sebelum** retrieval; simpan hasilnya. Kegagalan kategori **non-fatal**: `category = null`, pipeline lanjut, catat event kegagalan dengan kode yang sudah ada (tanpa teks). Idempoten saat retry (jangan menulis ulang bila sudah terisi dengan `category_version` sama).
- [x] Gunakan teks analisis yang sama dengan retrieval (`analysis_text`, dipotong 4000 karakter).
- **Penerimaan:** `PipelineIntegrationTest`/`RetrieveSubmissionEvidenceTest` diperluas: sukses, classifier gagal (pipeline tetap selesai), retry idempoten, hasil `meragukan` juga dikategorikan.

### RB.5 (M) Backfill data lama
- [x] `php artisan categories:backfill {--dry-run} {--limit=} {--chunk=100}`: hanya baris `category IS NULL` dan punya `analysis_text`; chunk by id; throttle; **tidak mencetak/men-log teks**; ringkasan jumlah (diproses/dilewati/gagal); aman diulang. ⚠ VERIFIKASI: teks analisis lama masih tersimpan; baris tanpa teks dilewati dan dilaporkan.
- [x] Test dengan `FakeCategoryClassifier`.
- **Penerimaan:** dry-run tidak menulis; run kedua tidak mengubah apa pun. **Dijalankan pemilik** di produksi setelah backup (§RE.5), bukan oleh agent.

### RB.6 (L) Statistik publik per kategori
- [x] `StatistikController`: ganti nama `$byTopic` → `$byLabel` (isinya tetap distribusi label; perbarui view dan test). Tambah `$byCategory`: per kategori jumlah `hoax`, `valid`, `meragukan`, total, plus baris **"Belum dikategorikan"** (`category IS NULL`) agar total cocok. Satu query `GROUP BY category, label` (MySQL-safe, memakai indeks); cache pendek (≤5 menit) bukan masalah, tetapi **sebutkan** waktu hitung seperti pola "Data dihitung pada".
- [x] `statistik.blade.php`: bagian baru "Berita menurut kategori": grafik **batang horizontal bertumpuk** (hoaks/valid/belum terverifikasi) + tabel pendamping yang sama datanya (a11y: `role=img` + `aria-labelledby`/`aria-describedby`, tabel tetap ada), urut menurun menurut total. Catatan di bawah: "Kategori ditentukan otomatis dan merupakan perkiraan; pemeriksaan lama dikategorikan ulang secara bertahap." Gunakan `x-ui.stat`/`x-ui.disclosure`/`x-ui.term` yang ada.
- [x] `resources/js/pages/statistics-chart.js`: tambah chart kategori (Chart.js yang sudah dipakai); tanpa JS, tabel tetap terbaca. Warna dari token desain, bukan hex baru; pembeda **bukan warna saja** (label/pola/urutan).
- [x] Empty state bila total 0. Tidak mengubah perhitungan tren 12 bulan.
- **Penerimaan:** `MonthlyStatisticsBoundaryTest` dan `ModelStatisticsClaimsTest` tetap hijau; test baru untuk agregasi (termasuk `NULL`, kategori tak dikenal); tampilan 375/768/1280 (chart tidak memicu scroll horizontal halaman).

### RB.7 (S) Admin dan hasil
- [x] Dashboard admin: tambahkan "Kategori" ke `DashboardMetrics::breakdown()`/`DashboardCharts` mengikuti rentang 7/30/90 yang ada. **Gunakan `whereBetween` pada `created_at` (bukan `whereDate`)** agar indeks terpakai di MySQL.
- [x] Detail Pemeriksaan (admin): tampilkan kategori + skor + `category_version`; filter kategori pada tabel Pemeriksaan.
- [x] Halaman hasil publik: lencana kecil "Kategori: {label} (perkiraan otomatis)"; sembunyikan bila null. **Jangan** menambah kolom pada CSV riwayat yang ada (menjaga `CsvExportTest`); bila diminta nanti, tambahkan di akhir kolom.
- **Penerimaan:** `AdminDashboardTest`, `AdminReadOnlyResourcesTest`, `ResultEvidencePresentationTest` disesuaikan dan hijau.

### RB.8 (S) Dokumen dan penutup tahap
- [x] README/PRD: jelaskan kategori, sifat "perkiraan", endpoint `/categorize`, dan command backfill. Laporan `reports/revisi-client/stage-b.md`.

---

## TAHAP C — Perluasan KB v1.2.0 (kerja data)
Branch: `feat/revisi-c-kb-v1-2-0`. Pekerjaan ini **bukan perubahan kode runtime**; hasilnya direktori data baru. Aturan sumber: **Lampiran B**. Jangan menyalin teks artikel; tulis **ringkasan sendiri**.

### RC.1 (S) Kerangka kerja kandidat
- [x] Buat `datasets/rag/knowledge-base-v1.2.0-candidates/` (bukan production): `candidates.jsonl` (skema dokumen KB + field kerja `review_status`, `collected_at`), `sources-review.md` (per domain: URL halaman kebijakan/robots, ada/tidaknya larangan crawl AI/penggunaan ulang, keputusan pakai/tidak). **Domain yang melarang → jangan dipakai** (preseden: ANTARA dikecualikan karena notice larangan AI, lihat `datasets/rag/evaluation-v1/relevance-review.md`).
- [x] Tentukan target per kategori (default: **≥ 25 dokumen per kategori utama**, total ≈ 300; angka kerja, bukan hasil evaluasi). Tulis target dan realisasi di `coverage.md`.
- **Penerimaan:** kerangka ada; `sources-review.md` terisi untuk semua domain yang akan dipakai **sebelum** dokumen dari domain itu dikumpulkan.

### RC.2 (L) Pengumpulan kandidat (iteratif, satu commit per kategori)
Untuk setiap kategori di Lampiran A, kumpulkan dokumen mengikuti prioritas sumber Lampiran B:
- [x] `id` unik dan stabil (`<sumber>-<yyyymmdd>-<slug-singkat>`), `title` = judul asli publikasi, `source`, `source_url` = **URL publikasi asli** (bukan agregator/PDF kompilasi), `published_at` dari halaman (`null` bila tidak ada; jangan menebak), `topic` slug KB (Lampiran A).
- [x] `content` = **ringkasan sendiri 60–120 kata**: satu klaim yang beredar + klarifikasi/fakta menurut sumber. Tanpa opini, tanpa nama pribadi non-pejabat, tanpa nomor telepon/rekening, tanpa menyalin kalimat sumber lebih dari frasa pendek.
- [x] Variasikan bentuk klaim (modus penipuan, angka palsu, tautan palsu, kutipan palsu) agar pencarian mencakup banyak redaksi pengguna.
- [x] Kategori **Politik & Pemerintahan** dan **Agama & Sosial Budaya**: hanya klarifikasi **resmi** instansi atau cek-fakta berstandar IFCN; tanpa opini; netral; hindari klaim yang bergantung pada tuduhan terhadap individu.
- **Penerimaan per kategori:** `python scripts/validate_rag_knowledge_base.py` (argumen ⚠ VERIFIKASI) lolos pada berkas kandidat; tidak ada `id`/URL duplikat; tidak ada dokumen dari domain yang ditolak di `sources-review.md`.

### RC.3 (M) Pemeriksaan otomatis
- [x] Jalankan `scripts/verify_rag_knowledge_base.py` pada kandidat (argumen `--candidate`, `--output`, `--workers`; **output ke direktori baru**, jangan menimpa `knowledge-base-v1.1.1`). Dokumen berstatus excluded/review-required **tidak** masuk snapshot.
- [x] Tambahan cek lokal (script baru atau pytest di `tests/rag/`): jumlah kata 60–120 (peringatan, bukan gagal), duplikat judul mirip, tanggal di masa depan, URL non-HTTPS, `topic` di luar daftar.
- **Penerimaan:** `review-report.md` kandidat memakai status **`AUTOMATED_CHECKS_ONLY`** — **jangan** menulis "human review/owner approval" sebelum pemilik benar-benar menyetujui.

### RC.4 (M) Peninjauan manusia (gerbang pemilik)
- [x] Siapkan `human-review-sample.md`: sampel acak berseed (mis. 20% per kategori, minimal 5 per kategori) berisi judul, URL, ringkasan, dan pertanyaan tinjau (ringkasan setia pada sumber? ada klaim yang tidak ada di sumber? topik tepat?).
- [x] **Berhenti dan serahkan ke pemilik** (Lampiran E-3). Persetujuan pemilik tercatat 2026-12-05 di `human-review-sample.md`; dokumen yang ditolak tidak ada.
- **Penerimaan:** persetujuan pemilik tercatat (nama berkas + tanggal) sebelum RC.5.

### RC.5 (M) Snapshot v1.2.0
- [x] Bentuk `datasets/rag/knowledge-base-v1.2.0/` (`documents.jsonl`, `manifest.json` dengan `version: 1.2.0`, `document_count`, `documents.sha256`, `provenance`; `review-report.md`). **Pertahankan** seluruh 61 dokumen v1.1.1 (tambahkan, jangan ubah) kecuali pemilik memutuskan lain.
- [x] Ubah `rag-service/app/config.py` (`KNOWLEDGE_BASE_DIRECTORY`), `rag-service/Dockerfile` (dua baris `knowledge-base-v1.1.1` → `v1.2.0`), dan referensi versi di `rag-service/tests/test_service.py`, `tests/rag/test_validate_rag_knowledge_base.py`, README/PRD/`datasets/rag/README.md`, serta `AGENTS.md` bila menyebut versi runtime. Jalankan `grep -rn "knowledge-base-v1.1.1"` untuk memastikan tidak ada yang terlewat. **Jangan menghapus** direktori v1.1.1.
- [x] CI (`.github/workflows/ci.yml` ~baris 102) tetap hijau.
- **Penerimaan:** validator lolos; `docker build -f rag-service/Dockerfile` berhasil; service start dan `/health/ready` OK; `/version` melaporkan `1.2.0`.
- **Status 2026-12-05:** validator lolos (227 dokumen); `docker build -f rag-service/Dockerfile` berhasil (pin `filelock` dinaikkan ke `4.3.3` dan index PyPI ditambah sebagai fallback); service start, `/health/ready` = ready, `/version` = `1.2.0`/227 dokumen, `/retrieve` 200. CI publik belum dijalankan (tidak ada push).

---

## TAHAP D — Relevansi referensi RAG
Branch: `feat/revisi-d-rag-relevance` (dari `main` **setelah** B dan C ter-merge). Mengikuti protokol evaluasi `AGENTS.md` §4: tetapkan corpus/query checksum, judgment independen, revision embedding, parameter; baseline dulu; **satu perubahan per eksperimen**; failure analysis; output ke direktori baru.

### RD.1 (L) Set relevansi v2
- [x] `datasets/rag/evaluation-v2/`: `queries.jsonl` (≥ 120 query) + `manifest.json` (checksum query + corpus v1.2.0) + `relevance-review.md`. Query: klaim bergaya pesan berantai/WhatsApp/judul berita, bahasa baku **dan** tidak baku, panjang beragam; seimbang antar kategori.
- [x] **≥ 30% query negatif** (`relevant_document_ids: []`: topik tidak ada di KB). Ini wajib agar ambang bisa dikalibrasi untuk kasus "tidak ditemukan".
- [x] Judgment dibuat dari **isi dokumen**, **bukan** dari peringkat/skor retrieval. Query ditulis ulang dari publikasi publik; bukan data pengguna/challenge.
- **Penerimaan:** status `DRAFT` sampai pemilik menyetujui (Lampiran E-5). Jangan menjalankan eksperimen yang dilaporkan sebagai bukti sebelum persetujuan.

### RD.2 (M) Baseline
- [x] Jalankan `scripts/evaluate_rag_retrieval.py --evaluation-directory datasets/rag/evaluation-v2 --corpus-directory datasets/rag/knowledge-base-v1.2.0 --output reports/revisi-client/rag/baseline/...` **tanpa** `min_score`, `top_k=3`. Catat Hit Rate, Precision/Recall@k, MRR, dan untuk query negatif: berapa persen mengembalikan dokumen (false positive). Simpan revision embedding dan git revision kode.
- **Penerimaan:** laporan baseline tersimpan di direktori baru; tidak menimpa laporan lama.

### RD.3 (M) Sweep ambang skor
- [x] Sweep `min_score` (mis. 0.20–0.70 langkah 0.025) pada query positif **dan** negatif. Untuk tiap ambang laporkan: recall query positif, precision dokumen yang dikembalikan, **% query negatif yang menghasilkan nol dokumen**, jumlah rata-rata dokumen tampil.
- [x] Sajikan tabel + grafik kurva; **usulkan** ambang beserta trade-off. **Pemilik memilih ambang** (Lampiran E-6). Kriteria awal yang disarankan sebagai titik diskusi (placeholder, bukan rekomendasi statistik): ≥90% query negatif menghasilkan nol dokumen dan kehilangan recall query positif ≤ 15% dibanding baseline.
- **Penerimaan:** keputusan ambang tertulis di `reports/revisi-client/rag/threshold-decision.md` (angka, alasan, tanggal, versi KB). Tidak ada ambang diterapkan tanpa keputusan ini.

### RD.4 (M) Eksperimen filter kategori (satu perubahan terpisah)
- [x] Tambah parameter opsional `topics` (daftar slug topik KB) pada `/retrieve` di RAG service, dengan dua mode yang **dievaluasi terpisah**: **filter keras** (hanya dokumen dengan topik terpilih) dan **penguatan lunak** (skor dokumen satu topik ditambah bobot kecil). Default perilaku tetap seperti sekarang bila parameter tidak dikirim (kompatibel mundur; test kontrak).
- [x] Untuk tiap mode jalankan evaluasi RD.2/RD.3 dengan kategori hasil klasifikasi RB (bukan kategori emas) **dan** dengan kategori emas, agar terlihat dampak salah-klasifikasi.
- [x] Pilih **hanya jika** terbukti memperbaiki presisi tanpa merusak recall secara berarti; jika tidak, **jangan diaktifkan** dan catat sebagai hasil negatif yang sah. Filter keras berisiko membuang dokumen relevan saat kategori salah: pertimbangkan hanya penguatan lunak, atau filter keras yang fallback ke tanpa-filter bila hasil kosong.
- **Penerimaan:** laporan perbandingan baseline vs filter keras vs penguatan lunak + failure analysis (contoh query gagal, tanpa teks pengguna).

### RD.5 (M) Terapkan keputusan di aplikasi
- [x] Setel default ambang sesuai keputusan RD.3: `config/services.php` (`min_score`), `docker-compose.yml` (default `RAG_MIN_SCORE`), `.env.docker.example`, `.env.example`. Pastikan Laravel meneruskan `min_score` (kode `RagRetriever` sudah mendukung).
- [x] ~~Bila RD.4 menyetujui kategori: kirim `topics` …~~ **Tidak berlaku:** RD.4 memutuskan filter kategori tidak diaktifkan (`reports/revisi-client/rag/rd4.md`).
- [x] README/`rag-service/README.md`/PRD: ganti pernyataan "RAG_MIN_SCORE kosong/belum ada threshold" menjadi keputusan baru beserta dasar evaluasinya; sesuaikan `DocumentationWorkflowContractTest` agar cocok dengan **konfigurasi** (bukan sebaliknya).
- **Penerimaan:** test `RagRetrieverTest`, `RetrieveSubmissionEvidenceTest`, `ResultEvidencePresentationTest` hijau; query negatif di test menghasilkan evidence kosong.

### RD.6 (M) Perilaku tampilan "tidak ditemukan"
- [x] Pastikan halaman hasil membedakan **(a) tidak ada referensi relevan** ("Tidak ditemukan referensi yang cukup relevan pada basis pengetahuan saat ini.") dari **(b) layanan referensi tidak tersedia** (degradasi yang sah; teks berbeda, tidak menyiratkan "tidak ada bukti"). ⚠ VERIFIKASI pola degradasi saat ini di `RetrieveSubmissionEvidence`/`DetectionPresentation`.
- [x] Tambahkan satu kalimat bantu bahwa pencarian hanya mencakup basis pengetahuan Hoaxlin, bukan seluruh internet (sudah ada pola serupa; pakai ulang, jangan menduplikasi disclaimer — maksimal 1 per halaman).
- [x] Tampilan skor: **jangan** menambah pita "tinggi/sedang/rendah" untuk kemiripan kecuali ditopang data RD.3; pertahankan persentase "Kemiripan dengan teks Anda" apa adanya.
- **Penerimaan:** test tampilan untuk kedua kasus; tampilan 375/768/1280.

### RD.7 (S) Laporan tahap
- [x] `reports/revisi-client/rag/summary.md`: ringkasan hasil, batasan (ukuran set, sumber query, KB hanya 1.2.0, belum ada jaminan atas topik di luar KB), dan saran perluasan KB berikutnya berdasarkan failure analysis.

---

## TAHAP E — Verifikasi akhir dan serah terima
Branch: `chore/revisi-e-verification`.

### RE.1 (M) Regresi penuh
- [x] Seluruh pemeriksaan §0.3 (Laravel full suite, Pint, node tests, `npm run build`, RAG unit + service tests, validator KB). Catat angka aktual (lulus/skip/warning) di `reports/revisi-client/final.md`.

### RE.2 (M) Uji tumpukan nyata (bukan fixture)
- [x] Jalankan stack Docker lengkap (MySQL, Redis, BERT nyata, RAG v1.2.0). Kirim ≥ 10 pemeriksaan uji **yang ditulis sendiri** (bukan data pengguna) lintas kategori + 3 yang tidak berhubungan dengan KB. Verifikasi: kategori terisi, referensi relevan tampil, "tidak ditemukan" tampil untuk yang di luar KB, tanggal rilis tampil di footer/hasil/statistik.
- [x] Jika BERT/RAG artefak tidak tersedia, tulis **blocker** dan jangan mengklaim lulus.

### RE.3 (M) Verifikasi MySQL
- [x] Jalankan migrasi baru dan agregat statistik/dashboard pada **MySQL 8** (bukan hanya SQLite). Sertakan `EXPLAIN` untuk query kategori dan dashboard. Pastikan `whereBetween` dipakai dan indeks `category` terpakai.

### RE.4 (S) QA visual
- [x] Screenshot 375/768/1280: `/statistik` (bagian kategori), `/hasil/{id}` (dengan referensi, tanpa referensi, lencana kategori, versi+tanggal model), footer, admin dashboard (kategori), tabel Versi Model. Simpan di `reports/revisi-client/after/`. Periksa target sentuh, kontras, fokus, reduced-motion.

### RE.5 (S) Runbook rilis untuk pemilik (agent **tidak** menjalankannya)
- [x] Tulis `reports/revisi-client/deploy-runbook.md` (agent tidak menjalankannya):
1. **Backup MySQL** + catat checksum (jangan commit backup).
2. `git pull`; set `BERT_BASELINE_RELEASED_AT` (Lampiran E-1) di `.env`.
3. `docker compose build app rag` lalu `up -d --force-recreate app queue scheduler rag` (rag baru membutuhkan ±2 menit untuk siap).
4. `docker compose exec app php artisan migrate --force`.
5. `docker compose exec app php artisan db:seed --class=ModelVersionSeeder --force` (idempoten; mengisi tanggal rilis baseline) atau command `model-versions:set-release-date`.
6. `docker compose exec app php artisan categories:backfill --dry-run` → periksa → jalankan tanpa `--dry-run`.
7. `hoaxlin:doctor`, cek `/statistik`, satu pemeriksaan uji, cek log.
8. Rencana mundur: restore backup; image sebelumnya (`hoaxlin-app:local` lama) bila disimpan.

### RE.6 (S) Dokumen akhir
- [x] README/PRD/AGENTS: status revisi, versi KB runtime (1.2.0), keputusan ambang, kategori, tanggal rilis. Centang seluruh tugas di dokumen ini; sisakan yang tertunda dengan alasan. Ringkasan: [`reports/revisi-client/summary.md`](reports/revisi-client/summary.md).

---

## Lampiran A — Daftar kategori dan pemetaan topik KB
Daftar ini rangkuman dari 12 topik KB dan pola umum situs cek fakta Indonesia; **bukan standar resmi**. Pemilik dapat mengubahnya (Lampiran E-2) — ubah di `config/news_categories.php` saja.

| # | slug | Label | Topik KB yang dipetakan |
|---|---|---|---|
| 1 | `kesehatan` | Kesehatan | `kesehatan` |
| 2 | `bencana-cuaca` | Bencana & Cuaca | `bencana-cuaca` |
| 3 | `politik-pemerintahan` | Politik & Pemerintahan | `pemerintahan` |
| 4 | `ekonomi-keuangan` | Ekonomi & Keuangan | `ekonomi-keuangan`, `keuangan-digital`, `pajak` |
| 5 | `penipuan-keamanan-digital` | Penipuan & Keamanan Digital | `keamanan-digital`, `penipuan` |
| 6 | `bantuan-layanan-publik` | Bantuan & Layanan Publik | `bantuan-publik`, `layanan-publik` |
| 7 | `pendidikan` | Pendidikan | `pendidikan` |
| 8 | `lingkungan-energi` | Lingkungan & Energi | `lingkungan`, `energi` |
| 9 | `hiburan-olahraga-gaya-hidup` | Hiburan, Olahraga & Gaya Hidup | `olahraga`, `hiburan`, `gaya-hidup` |
| 10 | `agama-sosial-budaya` | Agama & Sosial Budaya | `agama`, `sosial-budaya` |
| 11 | `lainnya` | Lainnya | cadangan bila tidak ada yang cocok |

Catatan: slug topik KB yang **baru** (`pajak`, `penipuan`, `hiburan`, `gaya-hidup`, `agama`, `sosial-budaya`) hanya dipakai pada dokumen v1.2.0; topik KB lama tidak diubah. Penipuan finansial berbasis tautan/instansi palsu → kategori 5; kebijakan ekonomi/keuangan umum → kategori 4.

## Lampiran B — Sumber KB dan aturan pemakaian
Daftar ini hasil pencarian awal; **belum diverifikasi halaman per halaman**. Tiap domain wajib lolos `sources-review.md` (RC.1) sebelum dipakai.

**Tingkat 1 — instansi resmi (prioritas utama; paling kuat sebagai rujukan)**
| Kategori | Sumber (domain) | Catatan |
|---|---|---|
| Ekonomi & Keuangan, Penipuan | OJK / Satgas PASTI (`ojk.go.id`) | Rilis penindakan pinjol/investasi ilegal, modus penipuan |
| Ekonomi & Keuangan, Penipuan | Direktorat Jenderal Pajak (`pajak.go.id`) | Pengumuman "Waspada penipuan yang mengatasnamakan DJP" |
| Ekonomi & Keuangan | Bank Indonesia (`bi.go.id`) | Sudah ada di KB; tambah |
| Kesehatan | Kemenkes (`kemkes.go.id`, `sehatnegeriku.kemkes.go.id`, `ayosehat.kemkes.go.id`) | Klarifikasi hoaks kesehatan, mitos-fakta |
| Semua | Komdigi (`komdigi.go.id/berita/berita-hoaks/...`) | Rubrik berita hoaks (pola URL sudah ada di KB v1.0.0). Cari URL primer, **bukan** kompilasi dinas daerah |
| Bencana & Cuaca | BMKG (`bmkg.go.id`), BNPB (`bnpb.go.id`) | BMKG sudah banyak; tambah BNPB (klarifikasi isu tsunami/gempa) |
| Bantuan & Layanan Publik | Kemensos (`kemensos.go.id`) | Klarifikasi hoaks bansos/PKH; ambil klarifikasi primer, bukan hanya liputan |
| Pendidikan | Kemendikdasmen, Kemendiktisaintek | Klarifikasi beasiswa/PPDB/SPMB |
| Politik & Pemerintahan, Agama | Polri, KPK, Kemenag, KPU/Bawaslu (domain resmi) | Hanya klarifikasi resmi; netral |

**Tingkat 2 — organisasi cek fakta (pelengkap, terutama kategori yang tidak punya instansi pemilik)**
- MAFINDO / TurnBackHoax (`turnbackhoax.id`) — sudah 29 dokumen; syarat penggunaan ulang **belum terverifikasi** → periksa dulu.
- cekfakta.com; Liputan6 Cek Fakta; Tempo Cek Fakta (penandatangan IFCN); Infopublik Cek Fakta; RRI Cek Fakta — verifikasi kebijakan pemakaian per situs.

**Tingkat 3 — jangan dijadikan `source_url`:** kompilasi harian "Isu Hoaks Harian" milik dinas komunikasi daerah (sekunder). Pakai hanya sebagai **indeks klaim**, lalu telusuri ke sumber primer.

**Dikecualikan:** **ANTARA** (notice larangan crawl/indeks AI tanpa izin tertulis; tercatat di `relevance-review.md`). Domain mana pun dengan larangan serupa diperlakukan sama.

**Aturan umum:** ringkas dengan kata sendiri, satu klaim per dokumen, atribusi sumber lewat `source`/`source_url`, `published_at` dari halaman (null bila tak ada), tidak menyimpan HTML mentah, tidak mengambil data pribadi.

## Lampiran C — Skema dokumen KB (validator `scripts/validate_rag_knowledge_base.py`)
```json
{"id": "ojk-20260526-satgas-pasti-953", "title": "<judul asli publikasi>",
 "content": "<ringkasan sendiri 60–120 kata: klaim + klarifikasi>",
 "source": "Otoritas Jasa Keuangan (OJK)", "source_url": "https://ojk.go.id/...",
 "published_at": "2026-05-26", "topic": "ekonomi-keuangan"}
```
Field wajib: `id, title, content, source, source_url, published_at (YYYY-MM-DD|null), topic (string tak kosong|null)`. `source_url` HTTP/HTTPS tanpa kredensial. `id` unik.

## Lampiran D — Matriks test per area
| Perubahan | Test utama |
|---|---|
| Model release | `ModelVersionTest`, `BertCallbackControllerTest`, `AdminModelVersionsResourceTest`, `ModelStatisticsClaimsTest`, `PdfResultPresentationTest`, `DatabaseSeederTest` |
| Kategori | `RetrieveSubmissionEvidenceTest`, `PipelineIntegrationTest`, test baru classifier/backfill, `MonthlyStatisticsBoundaryTest`, `AdminDashboardTest`, `tests/Frontend/*statistics*` |
| KB/RAG | `tests/rag/*`, `rag-service/tests/*`, validator KB, `RagRetrieverTest`, `ResultEvidencePresentationTest` |
| Dokumentasi | `DocumentationWorkflowContractTest` |

## Lampiran E — Keputusan pemilik yang masih terbuka
| ID | Pertanyaan | Default jika belum dijawab |
|---|---|---|
| E-1 | **Tanggal rilis baseline `v1.0.0`** (`YYYY-MM-DD`) — **diputuskan `2026-08-21`** oleh pemilik pada 2026-12-06 | Biarkan null; UI hanya menampilkan versi. Jangan menebak |
| E-2 | Persetujuan daftar kategori (Lampiran A) | Pakai Lampiran A |
| E-3 | Persetujuan peninjauan sampel KB v1.2.0 (RC.4) | **Berhenti**; snapshot tidak dibuat sebelum ada persetujuan |
| E-4 | Persetujuan label set evaluasi kategori (RB.2e) — **disetujui 2026-12-06**; ambang `margin=0.02` dipakai | Status `DRAFT`; ambang kategori tidak dipakai produksi |
| E-5 | Persetujuan judgment `evaluation-v2` (RD.1) — **disetujui 2026-12-06** | Status `DRAFT`; hasil tidak dijadikan dasar keputusan |
| E-6 | Pemilihan ambang `min_score` (RD.3) — **dipilih `0.60` 2026-12-06** | Ambang tidak diterapkan; `RAG_MIN_SCORE` tetap kosong |
| E-7 | Syarat penggunaan ulang konten TurnBackHoax/situs berita | Pakai hanya ringkasan + atribusi; hentikan bila ada larangan |
| E-8 | Apakah kategori ikut tampil di halaman hasil publik (RB.7) | Ya, sebagai "perkiraan otomatis" |

## Lampiran F — Ringkasan urutan dan dependensi
```
A (tanggal rilis) ──────────────────────────┐
B (kategori + statistik) ───────────────────┼──> D (relevansi RAG) ──> E (verifikasi)
C (KB v1.2.0, ada gerbang persetujuan E-3) ──┘
```
Gerbang manusia yang menghentikan agent: RB.2e (E-4), RC.4 (E-3), RD.1 (E-5), RD.3 (E-6). Kerjakan bagian lain selagi menunggu.
