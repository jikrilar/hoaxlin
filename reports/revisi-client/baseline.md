# Baseline — Revisi Client (S0)

Tanggal eksekusi: 2026-11-28. Branch: `docs/revisi-client-s0`, dibuat dari `main`
`e810ae0` (setelah PR #60). Tidak ada kode aplikasi atau KB yang diubah pada
tahap ini; semua angka di bawah adalah kondisi awal sebelum Tahap A–E.

Lingkungan: Docker 29.10.0, image `hoaxlin-app:test` (PHP 8.4.11) dibangun ulang
dari checkout ini, Node host v26.13.1 (build dijalankan di image
`hoaxlin-app:frontend-build`, Node 22), image `hoaxlin-rag-test:local` (Python
3.12.12). Tidak ada venv host (`rag-service/.venv`, `bert-service/.venv` tidak
ada) dan tidak ada `vendor/` atau `public/build/` di host.

## Ringkasan

| Pemeriksaan | Hasil | Catatan |
| --- | --- | --- |
| Laravel `phpunit` (target Docker `test`) | **Lulus** — 1157 tes, 7973 assertion, 4 skip, 0 gagal | 25 warning dari satu file test (lihat bawah) |
| Pint `--test` | **Lulus** — 343 file | |
| `node --test tests/Frontend/*.test.mjs` | **Lulus** — 124 tes, 0 gagal, 0 skip | |
| `npm run build` (host) | **Gagal** — lihat blocker B-1 | `vendor/` tidak ada di host |
| `npm run build` (image `frontend-build`) | **Lulus** — 25 modul, 4,03 s | Bukti bahwa build yang dipakai image sehat |
| `rag-service` `pytest tests` | **Lulus** — 44 tes, 2 warning | Warning deprecation Starlette/httpx + cache read-only |
| `python -m unittest discover -s tests/rag` | **Lulus** — 26 tes | |
| `python scripts/validate_rag_knowledge_base.py` | **Lulus** — `Knowledge base valid: 61 documents` | Argumen default, tanpa flag |
| `git diff --check` | **Bersih** | |

Tidak ada kegagalan produk. Kegagalan yang tercatat murni lingkungan host
(blocker B-1) dan bukan regresi.

## Laravel — PHPUnit

Perintah (sesuai `AGENTS.md` §6 dan plan §0.3):

```sh
docker build --target test -t hoaxlin-app:test .
docker run --rm --network none -e APP_KEY=base64:AAAA...= hoaxlin-app:test
```

Hasil: `Tests: 1157, Assertions: 7973, Skipped: 4.` Waktu ±66 s. Pint: 343 file
PASS.

### 4 tes di-skip

Semuanya `Tests\Feature\RealBertInferenceTest`, alasan `BERT service not
reachable` (layanan BERT tidak berjalan di jaringan `--network none`):

1. `test_real_bert_service_is_reachable_and_ready`
2. `test_real_classify_persists_label_confidence_and_model_version`
3. `test_real_classify_applies_meragukan_threshold_on_low_confidence`
4. `test_real_pipeline_persists_via_queue_worker`

Skip ini bukan bukti inference BERT valid. Sebagai pembanding terpisah, image
`hoaxlin-bert:v1.0.0` dijalankan sekali dan `/version` merespons `model_status:
ready` (lihat `verifikasi.md` item V-1). Itu smoke check metadata, bukan
validasi akurasi.

### 25 warning

Semua dari `Tests\Unit\SubmissionProgressPresentationTest`:
`DOMDocument::loadHTML(): Tag section invalid in Entity, line: 4` pada helper
`xpathFor()` (`tests/Unit/SubmissionProgressPresentationTest.php:264`). Warning
sudah ditekan dengan `@` tetapi tetap dilaporkan PHPUnit; tidak menggagalkan
suite. Tidak diperbaiki pada tahap ini (di luar scope S0).

## Pint

```sh
docker run --rm --network none hoaxlin-app:test vendor/bin/pint --test
```

`PASS ... 343 files`, exit 0.

## Frontend

### `node --test tests/Frontend/*.test.mjs`

`tests 124 / pass 124 / fail 0 / skipped 0`, ±1,3 s.

### `npm run build` — host

Gagal:

```
[@tailwindcss/vite:generate:build] Can't resolve
'../../../../vendor/filament/filament/resources/css/theme.css'
in 'resources/css/filament/admin'
```

Penyebab: `vendor/` tidak ada di host (tidak ada dependency Composer host, sesuai
`AGENTS.md`). Ini batasan lingkungan, bukan cacat kode. Dicatat sebagai blocker
B-1 dengan workaround yang dipakai.

### `npm run build` — di image `frontend-build`

Karena `vendor/` dibutuhkan Vite untuk theme Filament, build dijalankan dengan
source checkout di-`tar` ke container `hoaxlin-app:frontend-build` (yang sudah
berisi `node_modules` dan `vendor` hasil `composer install`) lalu `npm run build`:

```
✓ 25 modules transformed.
✓ built in 4.03s
```

Artefak: `app`, `errors`, `theme`, `statistics-chart` (164,79 kB) dan aset font.
Tidak ada warning Vite. Artefak tidak di-commit (`public/build` tidak tracked).

## RAG

Ketiga perintah dijalankan dari image `hoaxlin-rag-test:local` (Python 3.12.12,
dependensi test tanpa torch), source di-mount read-only dari root repo.

### `pytest tests` (dari `rag-service/`)

`44 passed, 2 warnings in 2.84s`.

Warning:

- `StarletteDeprecationWarning`: `httpx` dengan `starlette.testclient`
  deprecated, saran `httpx2`. Berasal dari dependency, bukan kode proyek.
- `PytestCacheWarning`: cache tidak dapat dibuat pada mount read-only. Artefak
  lingkungan.

### `python -m unittest discover -s tests/rag -p 'test_*.py'` (dari root)

`Ran 26 tests in 0.076s — OK`.

### Validator KB

```sh
python scripts/validate_rag_knowledge_base.py
```

`Knowledge base valid: 61 documents`, exit 0. Argumen: hanya `--directory`
(default `datasets/rag/knowledge-base-v1.1.1`); tidak ada flag `--version` atau
posisional. Lihat `verifikasi.md` V-2.

## Pemeriksaan yang tidak dijalankan

| Pemeriksaan | Alasan |
| --- | --- |
| `docker compose config --quiet` | Membutuhkan `.env` berisi secret; tidak dijalankan pada S0 untuk menghindari menyentuh/menampilkan konfigurasi lokal. Akan dijalankan di Tahap E dengan env dummy terpisah. |
| `php artisan view:cache` / `view:clear` | Hanya relevan setelah perubahan Blade; dijalankan per tahap bila view berubah. |
| BERT `pytest -m 'not release'` | Tidak diminta plan §0.3 untuk S0 dan tidak ada venv host; BERT tidak diubah pada revisi ini. Smoke `/version` dicatat di `verifikasi.md`. |
| Uji tumpukan MySQL | Dijadwalkan RE.3. |

## Blocker

- **B-1** — `npm run build` di host gagal karena `vendor/` tidak tersedia.
  Workaround: build di image `frontend-build`. Detail di `BLOCKERS.md`.
