# RE.1 — Regresi penuh

Tanggal: 2026-12-06. Branch: `chore/revisi-e-verification` (dari tip Tahap D,
`7bdbe56`, karena Tahap D belum di-merge ke `main`).

## Hasil aktual

| Pemeriksaan | Perintah | Hasil |
|---|---|---|
| Laravel full suite | `docker run ... hoaxlin-app:test` (datasets di-mount) | **1212 lulus, 4 skip, 25 warning, 8734 assertion** |
| Pint | `vendor/bin/pint --test` | **PASS, 361 file** |
| Node tests | `node --test tests/Frontend/*.test.mjs` | **126 lulus, 0 gagal** |
| Frontend build | `docker build --target frontend-build` | **berhasil**, manifest + aset terhasilkan |
| RAG service pytest | `pytest tests` (image, PYTHONPATH lengkap) | **66 lulus, 2 warning** |
| RAG unit | `unittest discover -s tests/rag` | **65 lulus** |
| Validator KB | `validate_rag_knowledge_base.py` | **227 dokumen valid** |
| `git diff --check` | — | bersih |

## Rincian skip (4)

| Test | Alasan |
|---|---|
| `RealBertInferenceTest` ×4 | `BERT service not reachable` — suite berjalan `--network none` tanpa layanan BERT. Bukan kegagalan; uji BERT nyata ada di RE.2. |

Dengan `datasets/` di-mount, `NewsCategoryTest` **tidak** lagi skip (8 lulus,
438 assertion). Tanpa mount, 1 test challenge-set skip. Angka 4 skip di atas
adalah kondisi dengan datasets ter-mount.

## Rincian 25 warning

Semua 25 warning berasal dari satu berkas:
`tests/Unit/SubmissionProgressPresentationTest.php:264`
(`@$document->loadHTML(...)` memicu `DOMDocument::loadHTML(): Tag section
invalid`). Ini **pre-existing** dan sudah tercatat di
`reports/revisi-client/baseline.md` serta `stage-a.md` dengan jumlah yang sama.
Bukan regresi.

Bukti: menjalankan suite dengan `error_reporting='E_ALL & ~E_WARNING'`
menghasilkan `Tests: 1241, Assertions: 8734, Skipped: 4` tanpa warning apa pun.

## Perbandingan dengan baseline

| Pemeriksaan | Baseline (S0) | Sekarang | Delta |
|---|---|---|---|
| Laravel tests | 1157 | 1212 | +55 |
| Assertions | 7973 | 8734 | +761 |
| Skip | 4 | 4 | 0 |
| Warning | 25 | 25 | 0 |
| Pint | PASS 349 | PASS 361 | +12 file |
| Node tests | 124 | 126 | +2 |
| RAG pytest | 44 | 66 | +22 |
| RAG unittest | 26 | 65 | +39 |
| Validator KB | 61 dokumen | 227 dokumen | +166 |

Tidak ada test yang sebelumnya hijau menjadi merah.

## Catatan lingkungan

- `npm run build` dijalankan lewat image `hoaxlin-app:frontend-check`
  (`--target frontend-build`) karena host tidak punya `vendor/`. Ini pola yang
  sama dengan baseline dan tercatat di `BLOCKERS.md`.
- Suite Laravel memakai SQLite in-memory. Itu **bukan** bukti perilaku MySQL;
  verifikasi MySQL adalah RE.3.
- BERT nyata tidak diuji di sini; itu RE.2.

## Kesimpulan

Regresi penuh lulus. Tidak ada kegagalan, tidak ada skip baru, tidak ada warning
baru. Semua penambahan test berasal dari tugas Tahap A–D yang sudah tercatat.
