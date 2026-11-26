# Regresi Penuh — Frontend Revamp & Alur Data Kurasi (T5.1)

Tanggal pemeriksaan: 2026-11-26
Branch: `feat/frontend-revamp-s4`
Base: `main` pada `cb4fb61` (merge PR #59, tahap 3); HEAD `e4c7739`

## Ringkasan Hasil Pemeriksaan (`AGENTS.md` §6)

| Area | Perintah / Lingkungan | Hasil Aktual | Gagal | Skip / Deselected | Warning |
| --- | --- | --- | --- | --- | --- |
| Docker target `test` build | `docker build --target test -t hoaxlin-app:test .` | PASS | 0 | 0 | 0 |
| Laravel PHPUnit suite | `docker run --rm --network none -e APP_KEY=base64:AAAA… hoaxlin-app:test` | **1127 passed** (7.945 assertions, 73,82s) | 0 | **4 skipped** | **25 warnings** |
| Laravel Pint | `docker run --rm --network none hoaxlin-app:test vendor/bin/pint --test` | **PASS** (343 file) | 0 | 0 | 0 |
| Blade view cache/clear | `php artisan view:cache && php artisan view:clear` (di `hoaxlin-app:test`) | **PASS** | 0 | 0 | 0 |
| Frontend unit tests | `node --test tests/Frontend/*.test.mjs` (Node v26.13.1 host) | **124 passed** (1,72s) | 0 | 0 | 0 |
| Frontend Vite build | `docker build --target frontend-build` + `npm run build` (Node 22 + `vendor/` dari `composer-production`) | **PASS** (`✓ built in 3.08s`) | 0 | 0 | 0 |
| BERT service unit tests | `python -m pytest -m 'not release'` (Python 3.12.12, `hoaxlin-bert-test:local`, repo di-mount ke `/app`) | **161 passed** (30,20s) | 0 | **22 deselected** (`release`) | **3 warnings** |
| RAG service unit tests | `python -m pytest tests` (Python 3.12.12, `hoaxlin-rag-test:local`, repo di-mount ke `/app`) | **44 passed** (1,60s) | 0 | 0 | **2 warnings** |
| RAG KB validator | `python scripts/validate_rag_knowledge_base.py` | **PASS** (`Knowledge base valid: 61 documents`) | 0 | 0 | 0 |
| RAG tooling tests (`tests/rag`) | `python -m unittest discover -s tests/rag -p 'test_*.py'` | **26 passed** (0,055s) | 0 | 0 | 0 |
| Docker Compose config | `docker compose --env-file <fixture> config --quiet` (env fixture sementara) | **PASS** | 0 | 0 | 0 |
| Setup script | `bash -n scripts/docker-setup.sh`, `bash scripts/docker-setup.sh --help` | **PASS** | 0 | 0 | 0 |

Bandingkan dengan [baseline T0.1](baseline.md): 834 → **1127** test Laravel (+293), 308 → **343** file Pint, 69 → **124** test frontend.

## Rincian Skip / Deselected

1. **Laravel — `Tests\Feature\RealBertInferenceTest` (4 skipped)**: kontainer dijalankan `--network none` tanpa layanan `bert` aktif. Sama seperti baseline; bukan regresi.
2. **Python `bert-service` — marker `release` (22 deselected)**: menguji artefak rilis privat `indobert-hoax v1.0.0`. Dipilih keluar dengan `-m 'not release'` sesuai `AGENTS.md` §6.

## Rincian Warning

1. **Laravel — 25 warning** dari `Tests\Unit\SubmissionProgressPresentationTest`: `DOMDocument::loadHTML(): Tag section invalid in Entity` (parser HTML4 PHP). Assertion tetap lulus; identik dengan baseline.
2. **BERT & RAG — 3 dan 2 warning** `PytestCacheWarning` karena repo di-mount `:ro` sehingga `.pytest_cache` tidak dapat ditulis, ditambah `StarletteDeprecationWarning` (`httpx` TestClient). Tidak memengaruhi hasil test.

## Catatan Lingkungan

- Host tidak punya `vendor/`, `.venv`, atau paket Python 3.12; semua suite PHP dijalankan di image `hoaxlin-app:test`, dan suite Python di image uji terisolasi yang dibangun dari `requirements-test.txt` + `constraints-test.txt` masing-masing service (tanpa bobot, tanpa download model).
- Image uji Python dibangun dari konteks terpisah karena `.dockerignore` repo-root tidak mengizinkan `requirements-test.txt` masuk konteks (allowlist `bert-service/**` sengaja hanya memuat input inference). Ini konsisten dengan desain D2 dan tidak perlu diubah.
- `npm run build` dijalankan di stage `frontend-build`; build di host gagal meresolusi `vendor/filament/filament/resources/css/theme.css`, sama seperti catatan baseline.
- Suite RAG (`pytest tests`) memerlukan mount repo-root ke `/app` karena `tests/test_*` mengimpor `scripts.*` dan `app.*` dari root repo.

## Blocker

Tidak ada blocker teknis. Semua suite hijau.

## Batas yang belum diverifikasi di tugas ini

- Verifikasi runtime nyata (MySQL/Redis/`bert-service`/`rag-service` berjalan bersama) tidak dijalankan; suite memakai SQLite in-memory dan layanan Python terisolasi. Ini batas yang sama dengan baseline T0.1 dan bukan bagian T5.1.
- Real BERT inference (4 test yang di-skip) tetap memerlukan artefak rilis privat dan layanan aktif.
