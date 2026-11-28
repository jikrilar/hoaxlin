# Verifikasi Asumsi Plan — Revisi Client

Tanggal: 2026-11-28. Branch `docs/revisi-client-s0` dari `main` `e810ae0`.
Tidak ada kode diubah. Setiap item **⚠ VERIFIKASI** di
[`PLAN-revisi-client.md`](../../PLAN-revisi-client.md) diperiksa terhadap checkout
ini. Selain item bertanda, dicatat juga klaim plan lain yang tidak cocok dengan
kode (bagian "Penyimpangan tambahan"), karena memengaruhi tugas berikutnya.

Legenda status: **Terkonfirmasi** (sesuai plan), **Berbeda** (kode lain dari yang
diasumsikan, dengan detail), **Tidak bisa dipastikan** (butuh data/keputusan di
luar repo).

## Ringkasan item ⚠ VERIFIKASI

| # | Plan | Item | Status |
| --- | --- | --- | --- |
| V-1 | §1.3, RA.2 | `exported_at` pada metadata rilis v1.0.0 | **Terkonfirmasi terisi** (`2026-08-21T01:03:52.509812+00:00`) |
| V-2 | §0.3, RC.2, RC.3 | Argumen CLI validator & verifikator KB | **Berbeda** dari contoh plan (nama/flag), lihat detail |
| V-3 | RB.5 | `analysis_text` lama masih tersimpan di `submissions` | **Terkonfirmasi** (turunan dari kolom tersimpan; tanpa baca data) |
| V-4 | RD.6 | Pola degradasi RAG saat ini | **Berbeda** — tidak ada pembeda tampilan (a)/(b) di halaman hasil |

## V-1 — `exported_at` rilis BERT v1.0.0

Plan (§1.3, RA.2) meminta verifikasi apakah `exported_at` terisi pada rilis
v1.0.0 yang dipakai, dan bila terisi dicatat **sebagai saran** saja.

Bukti:

- `artifacts/indobert-hoax/v1.0.0/manifest.json` → `provenance.exported_at =
  "2026-08-21T01:03:52.509812+00:00"`; `evaluation.json` tidak memuat
  `exported_at` (hanya metrik).
- `bert-service/app/inference.py:772-776` membaca `exported_at` dari
  `evaluation.json` → entri manifest → `manifest.provenance`, dalam urutan itu.
  Karena `evaluation.json` tidak punya field ini, nilai berasal dari
  `manifest.provenance`.
- Smoke check: image `hoaxlin-bert:v1.0.0` dijalankan lokal, `GET /version`
  mengembalikan `"exported_at":"2026-08-21T01:03:52.509812+00:00"` bersama
  `model_status: ready`, `threshold 0.99`, `evaluation_dataset_name
  komdigi-antara`, `evaluation_split held-out test`.

**Kesimpulan:** terisi. **Saran untuk pemilik (E-1), bukan keputusan agent:**
`exported_at` adalah waktu ekspor artefak (21 Agustus 2026), bukan tanggal
publikasi/rilis resmi. Bila pemilik menganggapnya sama dengan tanggal rilis,
nilainya dapat dipakai untuk `released_at` baseline; bila tidak, pemilik harus
menetapkan tanggal sendiri. Agent tidak mengisinya otomatis.

## V-2 — Argumen CLI validator dan verifikator KB

Plan §0.3 dan RC.2 menulis `python scripts/validate_rag_knowledge_base.py
# ⚠ VERIFIKASI argumen`; RC.3 menulis verifikator dengan `--candidate`,
`--output`, `--workers`.

Kode aktual:

- `scripts/validate_rag_knowledge_base.py` — hanya `--directory PATH`
  (default `datasets/rag/knowledge-base-v1.1.1`). Tidak ada argumen posisional,
  `--version`, atau `--candidate`. **Diverifikasi berjalan**: tanpa argumen →
  `Knowledge base valid: 61 documents`; `--directory
  datasets/rag/knowledge-base-v1.1.0` → `Knowledge base valid: 98 documents`.
  Validator membatasi `SUPPORTED_VERSIONS = {"1.0.0","1.1.0","1.1.1"}`
  (`scripts/validate_rag_knowledge_base.py:19`) — **snapshot v1.2.0 akan ditolak
  sampai daftar versi itu diperluas**. Ini pekerjaan wajib di RC.5, bukan asumsi
  plan.
- `scripts/verify_rag_knowledge_base.py` — `--candidate` (default
  `datasets/rag/knowledge-base-v1.1.0`), `--output` (default
  `datasets/rag/knowledge-base-v1.1.1`), `--workers` (default 4). Nama flag
  cocok dengan plan, tetapi **default `--output` menunjuk snapshot runtime
  v1.1.1**; RC.3 harus selalu memberi `--output` eksplisit ke direktori baru
  agar tidak menimpa baseline. Tool ini melakukan fetch jaringan ke sumber.
- `scripts/evaluate_rag_retrieval.py` — `--evaluation-directory`,
  `--corpus-directory`, `--output`; `top_k` tetap 5 (hard-coded, tidak ada flag
  `--top-k`), dan threshold candidate di-hard-code
  `0.0…0.9` (`DEFAULT_THRESHOLD_CANDIDATES`), bukan sweep 0.20–0.70 langkah
  0.025 seperti RD.3. RD.2 ("tanpa `min_score`, `top_k=3`") **tidak bisa**
  dijalankan apa adanya dengan CLI ini: evaluator selalu `top_k=5` dan hanya
  mencatat `production_min_score: null`. Perlu perubahan tool atau penyesuaian
  laporan RD.2/RD.3.

**Kesimpulan:** berbeda dari contoh perintah plan. Rujukan yang benar:
validator `--directory`, verifikator `--candidate/--output/--workers` (beri
`--output` eksplisit). Perluasan `SUPPORTED_VERSIONS` untuk `1.2.0` dan
kemampuan `top_k`/sweep evaluator adalah pekerjaan Tahap C/D yang belum ada.

## V-3 — `analysis_text` lama masih tersimpan?

Plan RB.5 mengasumsikan backfill hanya bisa memakai baris lama bila teks analisis
masih tersimpan.

Kode aktual:

- `analysis_text` **bukan kolom**; ia accessor di `app/Models/Submission.php:72`:
  `translated_text` bila terisi, jika tidak `extracted_text`.
- `extracted_text` disimpan `longText` nullable
  (`database/migrations/2026_07_28_115556_create_submissions_table.php`), diisi
  `SubmissionStateMachine::markExtracted()` untuk setiap submission yang berhasil
  diekstraksi (`app/Services/Pipeline/SubmissionStateMachine.php:38`).
  `translated_text` disimpan pada `TranslateSubmissionText` (nullable bila tidak
  diterjemahkan).
- Tidak ada command/pruner yang mengosongkan `extracted_text`, `translated_text`,
  atau `raw_input`: `media:prune` hanya `media_path`
  (`app/Console/Commands/PruneOldMedia.php:56`), `config/data_retention.php` hanya
  `media_hours`, `DeleteUserAccount` tidak menyentuh teks. `ExtractSubmissionText`
  melewati ekstraksi bila `content_hash` terisi tetapi teks tetap tersimpan.

**Kesimpulan:** terkonfirmasi secara skema/alur — baris lama yang berhasil
diekstraksi masih menyimpan teks. Yang tidak bisa dipastikan tanpa membuka
database: berapa banyak baris historis benar-benar punya `extracted_text` /
`translated_text` (baris `failed` sebelum ekstraksi bisa kosong). Agent tidak
membaca DB sesuai instruksi; backfill wajib melaporkan jumlah dilewati karena
teks kosong dan pemilik memverifikasi angka di lingkungan nyata. Perilaku
"baris tanpa teks dilewati dan dilaporkan" harus diimplementasikan di RB.5.

## V-4 — Pola degradasi RAG vs "tidak ditemukan"

Plan RD.6 meminta pemastian bahwa halaman hasil membedakan (a) tidak ada
referensi relevan dari (b) layanan referensi tidak tersedia.

Kode aktual:

- `app/Jobs/RetrieveSubmissionEvidence.php`: kegagalan RAG ditangkap, dicatat
  sebagai `EventOutcome::Degraded` (`stage=retrieving`) lewat
  `PipelineFailureReporter` + `ProcessingEventRecorder`, lalu pipeline lanjut ke
  explanation. Tidak ada flag/kolom pada `submissions` atau
  `detection_results` yang menandai "retrieval gagal"; status submission tetap
  `completed`.
- `app/Services/Rag/EvidenceReferencePersister::persist()` mengembalikan lebih
  awal bila `$evidence === []`; tidak ada baris evidence.
- `resources/views/partials/result/final.blade.php:13` menampilkan satu-satunya
  empty state: `Tidak ditemukan referensi yang cukup relevan pada basis
  pengetahuan saat ini.` untuk **semua** kasus evidence kosong.
- `app/View/Presenters/DetectionPresentation.php` tidak punya metode status
  retrieval; `DeteksiController::hasil()` tidak memuat `processingEvents`.
  Halaman hasil publik tidak membaca event degradasi.
- `RagRetriever` tidak memakai `CircuitBreaker` (binding langsung
  `EvidenceRetriever::class => RagRetriever::class` di
  `AppServiceProvider.php:54`); plan RB.3 menyebut "pola yang sama dengan
  `RagRetriever`: timeout, circuit breaker" — **RagRetriever tidak punya circuit
  breaker**, hanya timeout dan `AiServiceException`.

**Kesimpulan:** berbeda dari asumsi plan. Saat ini tidak ada pembedaan (a)/(b);
keduanya tampil sebagai "tidak ditemukan". RD.6 memerlukan jalur data baru
(mis. status retrieval per submission atau pembacaan event `degraded` terakhir
yang aman untuk publik) dan teks berbeda untuk degradasi. Perubahan ini belum
ada dan tidak boleh disamakan dengan "tidak ada bukti".

## Penyimpangan tambahan (klaim plan yang tidak cocok dengan kode)

Ini bukan item ⚠ VERIFIKASI, tetapi memengaruhi tugas berikutnya dan dicatat agar
tidak dijadikan asumsi.

1. **`$byTopic`** — terkonfirmasi: `StatistikController` memakai variabel
   `$byTopic` berisi distribusi `detection_results.label` (`groupBy('label')`).
   View juga memakai `$byTopic`. Nama menyesatkan seperti disebut plan.
2. **"Tanggal evaluasi" dari `updated_at`** — terkonfirmasi di
   `resources/views/statistik.blade.php:115` (`$activeModel?->updated_at`).
   `model_versions` tidak punya kolom tanggal rilis
   (`database/migrations/2026_11_08_000001_create_model_versions_table.php` dan
   dua migrasi lanjutan). Admin `ModelVersionInfolist` menampilkan `updated_at`.
3. **Halaman publik tidak memanggil BERT `/version`** — terkonfirmasi:
   `BertRuntimeMetadata` hanya dipakai `ModelVersionWidget` dan `ServiceHealth`
   (admin). `HomeController`, `StatistikController`, `DeteksiController` tidak
   memakainya.
4. **Kategori belum ada** — terkonfirmasi: tidak ada `category` di
   `detection_results` (migrasi hanya `label`, `confidence_score`,
   `model_version`, `explanation`, `timestamps`), tidak ada
   `config/news_categories.php`, `app/Support/NewsCategory.php`,
   `app/Contracts/CategoryClassifier.php`, endpoint `/categorize`, atau command
   `categories:backfill`.
5. **KB runtime & topik** — terkonfirmasi: `rag-service/app/config.py`
   `KNOWLEDGE_BASE_DIRECTORY = datasets/rag/knowledge-base-v1.1.1`, 61 dokumen,
   median 33 kata (min 22, maks 56). Distribusi topik aktual: bencana-cuaca 19,
   kesehatan 13, bantuan-publik 7, keuangan-digital 6, pendidikan 5, lingkungan 4,
   energi 2, layanan-publik 1, ekonomi-keuangan 1, pemerintahan 1, olahraga 1,
   keamanan-digital 1. Lampiran A menambahkan slug topik baru (`pajak`,
   `penipuan`, `hiburan`, `gaya-hidup`, `agama`, `sosial-budaya`) yang belum ada
   di KB — konsisten dengan plan, tetapi validator belum menerima versi 1.2.0
   (V-2).
6. **`RAG_MIN_SCORE` kosong** — terkonfirmasi di `config/services.php:83`,
   `docker-compose.yml:80`, `.env.docker.example:72`, `.env.example:136`;
   `RagRetriever` hanya mengirim `min_score` bila tidak null.
7. **`knowledge_base_version` pada evidence** — terkonfirmasi nullable dan
   pipeline tidak mengisinya: `EvidenceReferencePersister::persist()` menerima
   parameter opsional tetapi `RetrieveSubmissionEvidence` memanggil
   `persist($submission, $evidence)` tanpa versi. README sudah menyatakan ini.
8. **Tidak ada test frontend khusus statistik** — Lampiran D menyebut
   `tests/Frontend/*statistics*`; direktori `tests/Frontend/` tidak memuat file
   itu (14 file, tanpa `statistics`). RB.6 perlu menambah test baru, bukan
   memperbarui yang ada.
9. **`tests/Unit/SubmissionProgressPresentationTest`** menghasilkan 25 warning
   `DOMDocument::loadHTML(): Tag section invalid` (baseline). Bukan blocker,
   tetapi akan muncul di setiap laporan regresi sampai diperbaiki terpisah.
10. **Tahap C menyebut CI `.github/workflows/ci.yml` ~baris 102** — pada baris
    itu memang langkah validator/unittest RAG (`python
    scripts/validate_rag_knowledge_base.py` dan `unittest discover`). Setelah
    KB v1.2.0 dipilih sebagai default, langkah ini otomatis memvalidasi snapshot
    baru; tidak perlu ubah CI selain memastikan `SUPPORTED_VERSIONS` diperluas.
