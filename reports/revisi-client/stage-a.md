# Tahap A — Tanggal rilis model BERT

Status: **RA.1 dan RA.2 selesai dan terverifikasi.** RA.3–RA.6 belum dikerjakan
(lihat "Sisa tahap"). Tanggal: 2026-11-29. Branch:
`feat/revisi-a-model-release-date` dari `docs/revisi-client-s0` (`4b651fe`, memuat
`main` `e810ae0`).

## Hasil aktual

| Pemeriksaan | Hasil |
| --- | --- |
| PHPUnit penuh (target Docker `test`) | **Lulus** — 1143 tes, 8015 assertion, 4 skip, 25 warning |
| Pint pada file yang berubah | **PASS** — 11 file |
| `migrate` → `migrate:rollback --step=1` → `migrate` (SQLite sementara) | Lulus; kolom hilang saat rollback, baris legacy tetap utuh |
| `git diff --check` | bersih |

4 skip tetap `RealBertInferenceTest` (`BERT service not reachable`); 25 warning
tetap `DOMDocument::loadHTML(): Tag section invalid` di
`SubmissionProgressUnitTest` (baseline, bukan regresi). Tidak ada UI berubah pada
RA.1–RA.2, jadi pemeriksaan 375/768/1280 px belum dijalankan.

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

## ⚠ VERIFIKASI — `exported_at` rilis v1.0.0

Terkonfirmasi terisi: `2026-08-21T01:03:52.509812+00:00` (dari
`manifest.provenance`; `evaluation.json` tidak punya field), dan `GET /version`
image `hoaxlin-bert:v1.0.0` mengembalikannya. Ini **saran untuk pemilik (E-1)**,
bukan keputusan agent: nilai tersebut adalah waktu ekspor artefak, bukan
tanggal rilis resmi. `BERT_BASELINE_RELEASED_AT` sengaja dibiarkan kosong.

## Sisa tahap

RA.3 (pembaca data rilis), RA.4 (footer/hasil/statistik/PDF), RA.5 (admin),
RA.6 (dokumentasi penutup + regresi penuh). RA.4 membutuhkan E-1 hanya untuk
menampilkan tanggal baseline; versi tetap tampil tanpa tanggal bila null.
