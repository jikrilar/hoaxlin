# Tahap B — Kategori berita dan statistik

Status: **Tahap B selesai (RB.1–RB.8), dengan RB.2e tertahan E-4.**
Tanggal: 2026-12-05. Branch: `feat/revisi-b-news-category` dari `main`
`9720eaa` (PR #61 Tahap A sudah di-merge).

## Hasil aktual

| Pemeriksaan | Hasil |
| --- | --- |
| PHPUnit penuh (target Docker `test`) | **Lulus** — 1206 tes, 8708 assertion, 4 skip, 25 warning |
| Pint seluruh repo | **PASS** — 360 file |
| `node --test tests/Frontend/*.test.mjs` | **Lulus** — 126 tes (2 baru untuk grafik kategori) |
| `npm run build` (image `frontend-build`) | **Lulus** — 25 modul, 3,01 s |
| `migrate` → `migrate:rollback --step=1` → `migrate` (SQLite sementara) | Lulus; kolom `category*` hilang saat rollback, baris hasil tetap utuh |
| `NewsCategoryTest` | **Lulus** — 8 tes, 429 assertion (2 tes skip tanpa corpus di image test) |
| RAG `pytest tests` | **Lulus** — 56 tes (12 baru), 2 warning |
| RAG `unittest discover -s tests/rag` | **Lulus** — 29 tes, 1 skip (tanpa `php` di image RAG) |
| Validator KB | **Lulus** — `Knowledge base valid: 61 documents` |
| `export_category_prototypes.py --check` | **Current** (snapshot tidak basi) |
| `git diff --check` | bersih |

4 skip `RealBertInferenceTest` (`BERT service not reachable`) tetap ada; 2 skip
baru adalah guard lingkungan di `NewsCategoryTest` (corpus/challenge tidak ikut
ke image test — keduanya lulus saat `datasets/` di-mount). 25 warning tetap
`DOMDocument::loadHTML(): Tag section invalid` di
`SubmissionProgressPresentationTest` (baseline). Belum ada UI yang berubah pada
RB.1–RB.2, jadi pemeriksaan 375/768/1280 px dan build frontend belum dijalankan.

## RB.1 — sumber tunggal kategori

- `config/news_categories.php`: 11 kategori Lampiran A berurutan (`kesehatan` …
  `lainnya`), masing-masing dengan `slug`, `label`, `description` satu kalimat
  (≤160 karakter), `kb_topics`, dan 3–6 `prototypes`. `version` = `1`.
- `app/Support/NewsCategory.php`: `all()`, `label($slug)`, `fromKbTopic($topic)`,
  `version()`, plus seam test `useDefinitions()`. Slug/topik tak dikenal atau
  `null` selalu jatuh ke `lainnya`; definisi dinormalisasi sehingga nilai cacat
  tidak melempar exception.
- Pemetaan topik: seluruh 12 topik KB v1.1.1 terpetakan eksplisit (tidak ada yang
  jatuh ke `lainnya`). Slug khusus v1.2.0 (`pajak`, `penipuan`, `hiburan`,
  `gaya-hidup`, `agama`, `sosial-budaya`) sudah dideklarasikan sehingga siap
  dipakai tanpa mengubah daftar kategori.
- Prototipe ditulis sendiri. Diperiksa terhadap `datasets/challenge_set.json`,
  `datasets/rag/evaluation-v1/queries.jsonl`, dan dokumen KB v1.1.1: tidak ada
  kecocokan frasa penuh maupun shingle 8 kata. Test menegakkan larangan itu
  untuk challenge set.
- Test: `tests/Unit/NewsCategoryTest.php` (7 tes) — bentuk tiap kategori, urutan
  dan `version`, pemetaan topik unik, seluruh topik runtime terpetakan eksplisit,
  fallback `lainnya`, label, dan prototipe bukan salinan set beku.

## RB.2 — klasifikasi kategori (kode endpoint)

- `rag-service/app/categorizer.py`: `PrototypeSet.load()` memvalidasi berkas
  prototipe (versi, slug unik, label, 1–8 prototipe, wajib ada `lainnya`);
  `CategoryClassifier` menghitung embedding prototipe sekali saat startup lalu
  skor kosinus per kategori dengan agregasi `max` (default) atau `mean`.
  `classify()` mengembalikan `category`, `score`, `margin` (selisih skor #1–#2),
  dan `version`; `lainnya` dipakai bila skor atau margin di bawah ambang.
- `rag-service/app/category_prototypes.json` dihasilkan
  `scripts/export_category_prototypes.py` dari `config/news_categories.php`
  (satu sumber). `--check` gagal bila snapshot basi; test PHP
  `test_rag_prototype_snapshot_matches_this_config` dan test `tests/rag`
  menegakkan kesamaan itu.
- `POST /categorize {text}` → `{category, score, margin, version}`. Validasi
  panjang teks identik dengan `/retrieve` (1–4000 setelah trim, field asing
  ditolak). `/retrieve` tidak berubah.
- Isolasi kegagalan: berkas prototipe rusak/hilang hanya menonaktifkan
  `/categorize` (503 `categorization_unavailable`); `/health/ready` dan
  `/retrieve` tidak terpengaruh. Port RAG tetap internal (`expose: 8002`, tanpa
  `ports:`).
- Ambang produksi **belum** ditetapkan: default `min_score = 0.0`,
  `min_margin = 0.0` (tanpa angka tebakan). Nilai final menunggu RB.2e + E-4.

### RB.2e — tertahan

Evaluasi kategori (≥12 klaim per kategori, `datasets/category-eval-v1/`,
manifest, review, pemilihan ambang) memerlukan pelabelan yang **disetujui
pemilik (E-4)**. Tidak dibuat, dan tidak ada ambang yang dikarang. Dicatat di
`BLOCKERS.md`.

## RB.3 — kontrak dan adapter Laravel

- `app/Contracts/CategoryClassifier.php`: `classify(string $text): ?CategoryResult`.
  `null` berarti "tidak ada kategori tersedia"; kegagalan provider dilaporkan
  lewat `AiServiceException` seperti kontrak retriever.
- `app/DataObjects/CategoryResult.php`: `category`, `score` (kosinus, −1..1),
  `margin` (0..2), `version`, plus `label()` yang membaca
  `NewsCategory::label()` sehingga slug tak dikenal tampil "Lainnya".
- `app/Services/Rag/RagCategoryClassifier.php`: POST `/categorize` dengan hanya
  `{text}`; timeout/connect-timeout dari `services.rag`; 429/5xx transien,
  4xx permanen; respons yang tidak sesuai kontrak (field berlebih/kurang, skor
  atau margin di luar rentang, tipe salah) menjadi `AiServiceException`
  permanen tanpa membocorkan isi respons. Tidak menulis log apa pun, jadi teks
  pengguna tidak pernah masuk log.
- `app/Services/Fakes/FakeCategoryClassifier.php`: hasil terkonfigurasi, `null`,
  atau exception; mencatat query untuk assertion.
- Binding `CategoryClassifier::class => RagCategoryClassifier::class` di
  `AppServiceProvider` (singleton, pola sama dengan `EvidenceRetriever`).
- Catatan plan: RB.3 menyebut "timeout, circuit breaker, pola sama dengan
  `RagRetriever`". `RagRetriever` sendiri **tidak** memakai `CircuitBreaker`
  (dikonfirmasi pada verifikasi S0, V-4); adapter ini mengikuti perilaku
  aktualnya — timeout + `AiServiceException` — agar kedua adapter konsisten.
  Menambahkan breaker hanya ke kategori akan menciptakan dua kebijakan berbeda.

## RB.4 — penyimpanan dan pipeline

- Migrasi `2026_12_05_000001_add_category_to_detection_results_table.php`:
  `category` string(32) nullable **indexed**, `category_score` decimal(5,4)
  nullable, `category_version` string(16) nullable. `down()` menghapus index lalu
  kolom. Additive; data hasil lama tidak disentuh.
- `DetectionResult`: ketiga kolom masuk `$fillable`, `category_score` di-cast
  `decimal:4`, plus scope `inCategory()`.
- `RetrieveSubmissionEvidence`: memanggil `CategoryClassifier` **sebelum**
  retrieval, dengan query yang persis sama (`analysis_text` di-trim, dipotong
  4000 karakter). Tidak ada `ProcessingStage` baru — semua event tetap di tahap
  `retrieving`.
- Kegagalan kategori non-fatal: `category` tetap null, retrieval dan explanation
  tetap berjalan, dan event `degraded` dicatat dengan kode yang sudah ada
  (`DEPENDENCY_UNAVAILABLE`/`PROVIDER_REQUEST_REJECTED`) serta
  `category_stored: false` — tanpa teks, tanpa pesan provider.
- Idempoten: bila `category` sudah terisi dan `category_version` sama, retry
  tidak menulis ulang. Versi prototipe berbeda (mis. setelah daftar kategori
  berubah) menggantikan nilai lama — perilaku yang diuji.
- Hasil `meragukan` juga dikategorikan (kategori melekat pada teks, bukan label).
- Parameter `CategoryClassifier` dibuat opsional pada `handle()` agar pemanggil
  langsung di test lama tetap kompatibel; container tetap menyuntikkan adapter
  terikat pada dispatch nyata.

## RB.5 — backfill data lama

- `app/Console/Commands/BackfillCategories.php` (`categories:backfill
  {--dry-run} {--limit=} {--chunk=100}`): memilih `detection_results` dengan
  `category IS NULL`, `chunkById` urut id, dan memakai `analysis_text`
  (translation-first, fallback extraction) di-trim serta dipotong 4000 karakter —
  sama dengan pipeline.
- Baris tanpa teks dilewati dan dihitung (`Dilewati`); kegagalan provider
  dihitung (`Gagal`) tanpa menghentikan run dan tanpa menulis apa pun ke baris.
  Ringkasan hanya angka (`Diproses`/`Dilewati`/`Gagal`); tidak ada teks analisis
  atau pesan provider yang dicetak atau di-log.
- Aman diulang: baris yang sudah berkategori tidak pernah terpilih lagi.
  `--dry-run` melaporkan jumlah tanpa memanggil classifier dan tanpa menulis.
  `--limit` membatasi jumlah baris yang diperiksa; `--chunk` mengatur ukuran
  batch. Throttle 50 ms setiap 50 baris yang diproses.
- Test: `tests/Feature/CategoryBackfillCommandTest.php` (8 tes) memakai
  `FakeCategoryClassifier`: hanya baris kosong yang diisi, dry-run nol tulis,
  run kedua nol perubahan, kegagalan dihitung, `--limit`/`--chunk` dibatasi,
  query dipotong 4000, tidak ada teks di output/log, dan submission tanpa hasil
  klasifikasi dilewati.
- ⚠ VERIFIKASI (RB.5): dikonfirmasi bahwa teks analisis lama masih tersimpan
  (tidak ada kode yang mengosongkan `extracted_text`/`translated_text`); jumlah
  baris berisi teks tidak dapat dipastikan tanpa membuka database produksi, jadi
  hitungan `Dilewati` harus diperiksa pemilik saat menjalankan dry-run.
- **Dijalankan pemilik** di produksi setelah backup (§RE.5), bukan oleh agent.

## RB.6 — statistik publik per kategori

- `StatistikController`: `$byTopic` diganti `$byLabel` (isi tetap distribusi label),
  ditambah `$byCategory` dari **satu** query `GROUP BY category, label` pada
  `detection_results` (kolom `category` sudah berindeks). Baris `NULL` menjadi
  entri eksplisit "Belum dikategorikan"; slug yang tak lagi ada di config tetap
  tampil dengan label "Lainnya" agar total tetap cocok. Urutan menurun menurut
  total, tie-break label. `period.generated_at` tetap menjadi "Data dihitung pada".
- `statistik.blade.php`: bagian baru "Berita menurut kategori" dengan grafik
  batang horizontal bertumpuk (Hoaks/Valid/Belum terverifikasi) dan tabel
  pendamping berisi angka yang sama; tabel berada di region scroll sendiri
  dengan `aria-labelledby`/`aria-describedby`, dan canvas memakai
  `role="img"` + caption. Catatan "Kategori ditentukan otomatis dan merupakan
  perkiraan; pemeriksaan lama dikategorikan ulang secara bertahap" ditampilkan,
  plus penjelasan baris "Belum dikategorikan". Empty state muncul saat total 0.
  Perhitungan tren 12 bulan tidak berubah.
- `resources/js/pages/statistics-chart.js`: mendaftarkan `BarController`/
  `BarElement`; `resources/js/pages/statistics.js` menambah grafik `bar` dengan
  `indexAxis: 'y'` dan skala bertumpuk, warna dari token desain
  (`--ds-danger-fg`, `--ds-action-primary`, `--ds-warning-fg`), payload
  divalidasi sebelum dirender, dan kegagalannya terisolasi dari grafik tren.
  Tanpa JS, tabel tetap satu-satunya sumber dan sudah terbaca.
- `resources/css/statistics.css`: tabel kategori mendapat `min-inline-size`
  dan header angka `nowrap` agar tidak memecah kata di layar sempit.
- Test: 3 tes PHP baru (`test_category_breakdown_...`,
  `test_category_section_shows_an_empty_state_...`,
  `test_category_totals_match_the_label_distribution`) + 2 tes frontend.
  Kontrak `ModelStatisticsClaimsTest` "dua chart" diperbarui menjadi tiga,
  karena kini ada grafik kategori ketiga yang juga didukung tabel.
- Bukti visual 375/768/1280 di `reports/revisi-client/after/statistik-kategori*`:
  `documentElement.scrollWidth - clientWidth = 0` pada ketiga lebar (diukur di
  dalam iframe pada lebar viewport tersebut), tabel kategori menggulir di
  dalam region-nya sendiri pada 375 px.

## RB.7 — admin dan hasil

- Dashboard admin: `DashboardMetrics::breakdown()` menambah `categories`
  (`GROUP BY detection_results.category` dengan `whereBetween` pada
  `submissions.created_at`, diurutkan menurun). `DashboardCharts` mendapat view
  **Kategori** (bar) dengan tabel pendamping dan empty state sendiri; label baris
  kosong "Belum dikategorikan", slug tak dikenal memakai `NewsCategory::label()`
  (fallback "Lainnya"). Deskripsi menyatakan kategori adalah perkiraan otomatis.
- Detail Pemeriksaan admin: entri **Kategori berita** (placeholder "Belum
  dikategorikan", helper "Perkiraan otomatis, bukan fakta dan bukan label
  model."), **Skor kategori** (persen, format Indonesia), dan **Versi daftar
  kategori**. Tabel Pemeriksaan mendapat filter **Kategori berita** yang memakai
  `whereHas('detectionResult')` sehingga tidak mengubah populasi lain.
- Halaman hasil publik: lencana kecil `Kategori: {label} (perkiraan otomatis,
  bukan bagian dari prediksi model)` dengan `data-result-category`, dirender
  hanya bila `category` terisi. CSV riwayat **tidak** berubah (`CsvExportTest`
  hijau tanpa modifikasi).
- Test: 2 tes hasil, 1 tes breakdown, 1 tes filter+detail admin; kontrak
  `AdminDashboardWidgetsTest` (daftar view dan tipe chart) diperbarui untuk view
  kategori keenam.

## RB.8 — dokumentasi dan penutup tahap

- README: butir fitur baru untuk kategori perkiraan otomatis; subbagian
  "Kategori berita (perkiraan otomatis)" di bagian RAG (sumber tunggal config,
  ekspor prototipe + `--check`, endpoint `/categorize`, penyimpanan dan
  non-fatal, ambang belum ditetapkan menunggu E-4, command backfill, permukaan
  tampilan, CSV tidak berubah); baris status "Menunggu keputusan pemilik" kini
  menyebut E-1 **dan** E-4.
- PRD: `/categorize` masuk daftar endpoint §15.1 dan subbagian baru §15.1a
  menjelaskan sifat perkiraan, kontrak respons, penyimpanan, backfill, dan
  tampilan.
- Verifikasi §0.3 penuh dijalankan untuk penutup tahap (tabel "Hasil aktual" di
  atas): PHPUnit, Pint seluruh repo, `node --test`, `npm run build`, RAG
  `pytest` + `unittest`, validator KB, dan `export_category_prototypes.py
  --check`. Pemeriksaan tautan Markdown lokal: tidak ada target hilang.
- Bukti visual RB.6 (375/768/1280) tersimpan di `reports/revisi-client/after/`.

## Catatan untuk tugas berikutnya

- Tahap B selesai kecuali RB.2e. Langkah berikutnya adalah Tahap C (KB v1.2.0),
  yang memerlukan keputusan pemilik E-3 sebelum snapshot dibuat; tanpa itu hanya
  kerangka kandidat (RC.1) yang dapat dikerjakan.
- Angka kategori publik **belum** bermakna sebagai klaim kualitas sampai
  E-4/RB.2e menetapkan ambang; halaman sudah menyatakan ini sebagai perkiraan.
- RB.2e tetap tertahan E-4; tanpa itu `category_version` akan selalu `"1"` dan
  ambang service masih nol.
- RB.2e menunggu E-4; tanpa itu laporan evaluasi tetap `DRAFT` dan ambang
  produksi tidak dipakai.
