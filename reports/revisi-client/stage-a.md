# Tahap A — Tanggal rilis model BERT

Status: **Tahap A selesai (RA.1–RA.6).** Semua tugas terverifikasi; satu
keputusan pemilik (E-1) masih terbuka dan sengaja tidak ditebak. Tanggal: 2026-11-29. Branch:
`feat/revisi-a-model-release-date` dari `docs/revisi-client-s0` (`4b651fe`, memuat
`main` `e810ae0`).

## Hasil aktual

| Pemeriksaan | Hasil |
| --- | --- |
| PHPUnit penuh (target Docker `test`) | **Lulus** — 1162 tes, 8105 assertion, 4 skip, 25 warning |
| Pint seluruh repo (`--test`) | **PASS** — 349 file |
| `node --test tests/Frontend/*.test.mjs` | **Lulus** — 124 tes, 0 gagal |
| `npm run build` (image `frontend-build`) | **Lulus** — 25 modul, 3,29 s |
| RAG `pytest tests` / `unittest discover` / validator KB | **Lulus** — 44 tes, 26 tes, `valid: 61 documents` |
| `migrate` → `migrate:rollback --step=1` → `migrate` (SQLite sementara) | Lulus; kolom hilang saat rollback, baris legacy tetap utuh |
| `git diff --check` | bersih |

4 skip tetap `RealBertInferenceTest` (`BERT service not reachable`); 25 warning
tetap `DOMDocument::loadHTML(): Tag section invalid` di
`SubmissionProgressUnitTest` (baseline, bukan regresi). Pemeriksaan visual
375/768/1280 px untuk perubahan UI RA.4 tersimpan di
`reports/revisi-client/after/`; RA.5 (admin) tidak menambah halaman baru.

## RA.1 — kolom `released_at`

- Migrasi `2026_11_28_000001_add_released_at_to_model_versions_table.php`:
  `timestamp('released_at')->nullable()->after('status')`, `down()` = `dropColumn`.
- `ModelVersion`: `$fillable`, cast `datetime`, guard `saving` write-once.
- Test: `test_released_at_is_fillable_and_cast_to_datetime`,
  `test_released_at_can_be_filled_once_but_never_changed_afterwards`,
  `test_released_at_guard_survives_activation_changes`.

## RA.2 — pengisian tanggal rilis

- Callback `completed` (`BertCallbackController`) mengisi `released_at = now()`
  hanya bila masih kosong; status `failed` tidak mengisi. Callback terminal
  berulang tetap idempoten dan tidak menggeser tanggal.
- `config/services.php` → `services.bert.baseline_released_at` dari
  `BERT_BASELINE_RELEASED_AT` (kosong → `null`).
- `ModelVersionSeeder` mengisi tanggal baseline hanya bila kolom masih kosong dan
  config berisi tanggal valid `YYYY-MM-DD`; config kosong → tetap `null`.
- Command `model-versions:set-release-date {version} {date} {--dry-run} {--force}
  {--admin=}`: menolak menimpa tanpa `--force`, menolak tanggal tidak valid/versi
  tidak dikenal, tidak menulis apa pun saat `--dry-run`, dan menulis `AdminLog`
  dengan allowlist `version_name` + `released_at`. Karena `admin_logs.admin_id`
  NOT NULL, pelaku harus admin: dari sesi login atau `--admin=<id|email>`.
- `ModelVersion::forceReleaseDate()` adalah satu-satunya jalan koreksi tanggal
  setelah terisi; dipakai hanya oleh command `--force`.
- Allowlist audit `FilamentAuditObserver` diperluas dengan `released_at` (timestamp
  tervalidasi), agar perubahan tanggal lewat panel tercatat, bukan diredaksi.
- Env: `BERT_BASELINE_RELEASED_AT=` kosong di `.env.example` dan
  `.env.docker.example`; diteruskan eksplisit di `docker-compose.yml`.
- Test: `BertCallbackControllerTest` (3 tes), `DatabaseSeederTest` (2 tes),
  `SetModelReleaseDateCommandTest` (7 tes), `FilamentAuditObserverTest` (+1
  assertion `released_at`).

## RA.3 — pembaca data rilis

- `app/Services/Models/ModelReleaseInfo.php`: `active()` dari
  `ModelVersion::currentActive()` dan `forVersion(string)` dari nama versi persis.
  Keduanya mengembalikan `array{version, released_at: ?Carbon, released_at_label:
  ?string}` atau `null` untuk versi tak dikenal/nama kosong. Tanggal diformat
  `translatedFormat('j F Y')` dengan locale `id` dan zona waktu aplikasi
  (contoh: `2 November 2026`).
- Memoize: hasil per nama versi (termasuk nama kosong dan versi tak dikenal) dan
  hasil `active()` disimpan di instance; instance didaftarkan `scoped` di
  `AppServiceProvider`, jadi cache hidup satu request dan dibuang oleh
  `forgetScopedInstances()` (queue worker / request berikutnya).
- **Tidak memanggil BERT `/version`** — hanya query `model_versions`. Test
  memasang `Http::preventStrayRequests()`, sehingga panggilan HTTP apa pun akan
  menggagalkan test.
- Test: `tests/Feature/ModelReleaseInfoTest.php` (6 tes): ada tanggal, tanpa
  tanggal (label `null`), tidak ada versi aktif, `forVersion` membaca versi yang
  diminta bukan yang aktif, query tidak berulang (4 query untuk 10 pemanggilan),
  dan cache terbuang saat scope request berakhir.

## RA.4 — tampilan publik

Data rilis dibaca **sekali di controller** lalu dikirim ke view; tidak ada view
yang membuka koneksi database sendiri dan tidak ada panggilan BERT `/version`.

- **Beranda** (`HomeController` → `welcome.blade.php`): baris kecil di bawah
  catatan hero, `Model IndoBERT {versi} · dirilis {tanggal}`. Tanpa tanggal hanya
  versi; tanpa model aktif baris tidak dirender.
- **Halaman hasil** (`DeteksiController::hasil`): blok
  `<dl data-model-release>` berisi "Versi model analisis" dari
  `detection_results.model_version` versi yang menghasilkan hasil itu, plus
  "· dirilis {tanggal}" bila ada; bila tanggal kosong muncul baris
  "Tanggal rilis model — Belum tersedia". Tidak memakai model aktif.
- **`/statistik`** (`StatistikController`): disclosure "Tentang model" memakai
  `activeModel['version']` dan `Dirilis: {released_at_label}`. Pemakaian
  `updated_at` sebagai tanggal **dihapus**; kalimat bahwa halaman tidak
  menerbitkan angka akurasi produk dipertahankan dan ditambah penjelasan bahwa
  tanggal rilis bukan tanggal aktivasi/pembaruan baris.
- **PDF** (`hasil-pdf.blade.php`): baris "Versi model analisis" menjadi
  `{versi} · dirilis {tanggal}` bila tanggal tersedia.
- **Glosarium**: istilah baru `model_release` (≤160 karakter).
- Test: `PublicModelReleaseDisplayTest` (4 tes), 3 tes hasil di
  `ResultEvidencePresentationTest`, 2 tes statistik di `ModelStatisticsClaimsTest`,
  2 tes PDF. `DocumentationWorkflowContractTest` dan `ExampleTest` kini memakai
  `RefreshDatabase` karena halaman publik membaca `model_versions`;
  `DetectionPresentationTest` diperbarui: versi model analisis kini publik
  (sebelumnya dianggap internal), sedangkan field internal lain tetap dilarang.

Bukti visual 375/768/1280: `reports/revisi-client/after/` (`home-*`, `statistik-*`,
`hasil-*`). Tidak ada scroll horizontal; baris rilis membungkus rapi di 375 px.

## RA.5 — admin

- Tabel Versi Model: kolom **Dirilis** (`d/m/Y`, placeholder "Belum tersedia",
  sortable) dengan tooltip "Tanggal versi ini dirilis; tidak berubah saat
  diaktifkan.".
- Detail versi: entri **Dirilis** read-only dengan tooltip yang sama.
- Read-only dipertahankan: resource tetap tanpa halaman edit/delete dan tanpa
  aksi edit/hapus.
- Kolom audit `created_at` ("Dibuat") dipindah ke balik toggle agar default view
  tetap enam kolom (`version_name`, `status`, `released_at`, `accuracy`,
  `baseline_accuracy`, `is_active`) sesuai batas T3.3/T3.8.
- Test: 2 tes baru di `AdminModelVersionsResourceTest`; kontrak
  `AdminTableStandardTest` dan `AdminModelVersionClarityTest` disesuaikan dengan
  urutan/isi kolom baru (bukan pelonggaran assertion).

## RA.6 — dokumentasi dan penutup tahap

- README: blok "Tanggal rilis model (`released_at`)" diperluas dengan daftar
  permukaan tampilan (beranda, hasil, PDF, `/statistik`, admin), penegasan bahwa
  pembacaan berasal dari database dan halaman publik tidak memanggil BERT, serta
  perilaku saat tanggal kosong. Tabel status mendapat baris
  "Menunggu keputusan pemilik" yang menunjuk E-1.
- PRD §24.6: paragraf yang sama ditambahkan pada butir tanggal rilis; §30 Glossary
  mendapat entri "Tanggal Rilis Model".
- `.env.docker.example`, `.env.example`, dan `docker-compose.yml` sudah membawa
  `BERT_BASELINE_RELEASED_AT` (kosong) sejak RA.2 — diverifikasi ulang, tidak ada
  perubahan yang diperlukan.
- Verifikasi §0.3 dijalankan penuh (lihat tabel): PHPUnit 1162 tes, Pint seluruh
  repo (349 file), `node --test` (124 tes), `npm run build` di image
  `frontend-build`, RAG `pytest` (44 tes) + `unittest discover` (26 tes) +
  validator KB (`61 documents`), dan `git diff --check`. BERT `pytest` tidak
  dijalankan karena tidak ada perubahan di `bert-service/` dan tidak ada venv
  host; artefak BERT tidak disentuh.

## ⚠ VERIFIKASI — `exported_at` rilis v1.0.0

Terkonfirmasi terisi: `2026-08-21T01:03:52.509812+00:00` (dari
`manifest.provenance`; `evaluation.json` tidak punya field), dan `GET /version`
image `hoaxlin-bert:v1.0.0` mengembalikannya. Ini **saran untuk pemilik (E-1)**,
bukan keputusan agent: nilai tersebut adalah waktu ekspor artefak, bukan
tanggal rilis resmi. `BERT_BASELINE_RELEASED_AT` sengaja dibiarkan kosong.

## Keputusan E-1 (2026-12-06)

Pemilik menetapkan tanggal rilis baseline `v1.0.0` = **2026-08-21**, konsisten
dengan `provenance.exported_at` artefak (`2026-08-21T01:03:52Z`).

Penerapan pada stack yang berjalan **belum dilakukan** dan bukan bagian commit
ini: container `app` aktif dibuat 2026-11-26, sebelum kode Tahap A, sehingga
`config/services.php` di dalamnya belum memuat `baseline_released_at` dan
migrasi `released_at` belum ada. Nilai di `.env`
(`BERT_BASELINE_RELEASED_AT=2026-08-21`) sudah diset lokal tetapi belum dibaca
container lama. Setelah image dibangun ulang dan container direcreate
(`RE.5`), tanggal masuk lewat `php artisan db:seed --class=ModelVersionSeeder
--force` atau `model-versions:set-release-date v1.0.0 2026-08-21
--admin=<id|email>`. Seeder bersifat write-once: tanggal tidak bergeser saat
model diaktifkan ulang.

## Sisa tahap

Tidak ada tugas Tahap A yang tersisa. Tahap B–E belum dimulai; E-1 masih terbuka
(tanpa tanggal baseline, UI menampilkan versi saja atau "Belum tersedia"), dan
E-3–E-6 tetap menjadi gerbang sebelum Tahap B/C/D bergerak ke bagian yang
bergantung pada persetujuan pemilik.
