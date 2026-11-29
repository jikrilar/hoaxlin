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
- **Status:** terbuka (dijadwalkan RC.5).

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
