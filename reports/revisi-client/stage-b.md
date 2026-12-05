# Tahap B — Kategori berita dan statistik

Status: **RB.1 selesai dan terverifikasi.** RB.2–RB.8 belum dikerjakan.
Tanggal: 2026-12-05. Branch: `feat/revisi-b-news-category` dari `main`
`9720eaa` (PR #61 Tahap A sudah di-merge).

## Hasil aktual

| Pemeriksaan | Hasil |
| --- | --- |
| PHPUnit penuh (target Docker `test`) | **Lulus** — 1169 tes, 8529 assertion, 4 skip, 25 warning |
| `NewsCategoryTest` | **Lulus** — 7 tes, 424 assertion |
| Pint pada file baru | **PASS** — 3 file |
| `git diff --check` | bersih |

4 skip tetap `RealBertInferenceTest` (`BERT service not reachable`); 25 warning
tetap `DOMDocument::loadHTML(): Tag section invalid` di
`SubmissionProgressPresentationTest` (baseline). Belum ada UI yang berubah pada
RB.1, jadi pemeriksaan 375/768/1280 px dan build frontend belum dijalankan.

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

## Catatan untuk tugas berikutnya

- RB.2 membutuhkan `scripts/export_category_prototypes.py` yang menghasilkan
  `rag-service/app/category_prototypes.json` dari config ini; prototipe dan
  `version` sengaja stabil agar berkas turunan dapat di-checksum.
- RB.2e (ambang kategori) memerlukan persetujuan pemilik **E-4**; tanpa itu
  laporan evaluasi berstatus `DRAFT` dan ambang tidak dipakai produksi.
