---
title: "Product Requirements Document (PRD) — Hoaxlin"
subtitle: "Sistem Deteksi Hoaks Berbasis IndoBERT dengan Retrieval-Augmented Generation untuk Bukti/Rujukan"
version: "2.2"
status: "As-built; IndoBERT v1.0.0 frozen, KB v1.2.0 runtime; fokus aktif evaluasi kualitas RAG"
date: "2 November 2026"
---

# 1. Ringkasan Eksekutif

**Hoaxlin** adalah aplikasi web untuk membantu pengguna memeriksa indikasi hoaks pada informasi yang diterima melalui teks, gambar, video, atau tautan. Sistem menggunakan **IndoBERT** sebagai classifier utama untuk menghasilkan prediksi `valid` atau `hoax`, dengan `meragukan` sebagai state abstention ketika confidence model tidak memenuhi threshold runtime.

Implementasi RAG menambahkan lapisan pencarian bukti/rujukan dari knowledge base lokal. RAG tidak menggantikan IndoBERT dan tidak mengubah label classifier. Runtime saat ini menggunakan knowledge-base v1.2.0 dengan 227 dokumen; 166 tambahan berasal dari kandidat v1.2.0 (137 lolos automated checks dan 29 dari sampel tinjauan pemilik), dan pemeriksaan otomatis bukan bukti kebenaran. Report R11 v1.0.0 tetap mengukur corpus 24 dokumen/20 query yang relevance judgment-nya disetujui owner. Report R14 terpisah menerapkan 20 query yang sama ke corpus v1.1.1 dan menghasilkan Hit Rate@3/@5 1.0, Precision@3 0.383333, Precision@5 0.25, Recall@3 0.958333, Recall@5 1.0, dan MRR 0.95. Relevance judgment tetap disetujui hanya terhadap corpus v1.0.0; dokumen tambahan belum dinilai independen. Evaluasi v1.1.1 terbatas dan tidak universal. Kandidat threshold hanya eksploratif dan `RAG_MIN_SCORE` production tidak ditetapkan.

Arah output utama mengikuti masukan dosen pembimbing:

> **Status Verifikasi + Skor Keyakinan + Daftar Bukti/Rujukan**

Istilah kebutuhan awal di atas kini dipresentasikan sebagai **prediksi model + skor keyakinan model + referensi terkait**, bukan putusan verifikasi faktual. Detail label UI aktual ada di bagian 11.

Untuk label internal `meragukan`, tampilan pengguna diubah menjadi:

> **Informasi belum terverifikasi oleh sumber terpercaya**

OpenAI tetap diposisikan sebagai layanan pendukung untuk OCR, transkripsi, terjemahan EN→ID, dan penyusunan explanation. OpenAI bukan classifier utama.

---

# 2. Latar Belakang Produk

Deteksi hoaks berbasis classifier dapat memberikan prediksi dan skor keyakinan, tetapi pengguna tetap membutuhkan konteks untuk memahami dan memeriksa hasil tersebut. Hal ini terutama penting ketika model menghasilkan state `meragukan`, karena istilah tersebut tidak menjelaskan apa yang sebaiknya dilakukan pengguna selanjutnya.

Evaluasi model yang telah dilakukan juga menunjukkan bahwa performa pada data internal tidak otomatis merepresentasikan kemampuan generalisasi pada sumber dan domain baru. Karena itu, hasil Hoaxlin tidak boleh diposisikan sebagai kebenaran absolut.

RAG ditambahkan untuk menjawab kebutuhan tersebut dengan menyediakan **referensi yang relevan dan dapat ditelusuri**, sehingga pengguna tidak hanya menerima prediksi model, tetapi juga memiliki sumber untuk melakukan verifikasi lanjutan.

---

# 3. Tujuan Produk

Hoaxlin v2 bertujuan untuk:

1. Memproses berita dari beberapa jenis input menjadi teks yang siap dianalisis.
2. Menggunakan IndoBERT sebagai metode utama untuk klasifikasi hoaks.
3. Menampilkan status hasil dalam bahasa yang mudah dipahami pengguna umum.
4. Menampilkan confidence score sebagai tingkat keyakinan model, bukan probabilitas kebenaran absolut.
5. Mencari bukti/rujukan relevan dari knowledge base sumber terpercaya menggunakan RAG.
6. Memberikan explanation yang di-grounding pada hasil classifier dan evidence yang benar-benar tersedia.
7. Menjaga provenance model, dataset, knowledge base, dan sumber evidence agar dapat diaudit.
8. Mempertahankan pemisahan yang jelas antara classifier, retrieval, dan explanation.
9. Mendukung evaluasi classifier dan retrieval sebagai dua komponen yang berbeda.
10. Menyediakan pengalaman penggunaan yang aman, transparan, dan dapat direproduksi untuk kebutuhan Tugas Akhir.

---

# 4. Prinsip Produk

## 4.1 IndoBERT tetap classifier utama

IndoBERT adalah satu-satunya komponen yang menghasilkan label klasifikasi.

```text
IndoBERT
→ predicted class
→ confidence score
→ abstention bila confidence di bawah threshold
```

RAG dan OpenAI tidak boleh mengubah label tersebut secara otomatis.

## 4.2 RAG adalah evidence retrieval layer

RAG berfungsi untuk:

```text
claim / analysis text
→ semantic retrieval
→ top-k dokumen relevan
→ bukti/rujukan untuk pengguna
```

Similarity tidak boleh dianggap sebagai bukti bahwa sebuah klaim benar atau salah.

## 4.3 Explanation harus grounded

Explanation hanya boleh menggunakan:

- hasil classifier;
- analysis text;
- evidence yang diberikan retriever.

Explanation tidak boleh mengarang sumber, URL, kutipan, atau fakta yang tidak tersedia pada context.

## 4.4 Hasil bersifat probabilistik

Hoaxlin bukan lembaga pemeriksa fakta resmi, keputusan hukum, atau sumber kebenaran absolut. Produk memberikan **indikasi model dan referensi untuk verifikasi**.

---

# 5. Kondisi Sistem Saat Ini

Keputusan proyek C-04 (diperbarui untuk alur Data Kurasi): IndoBERT v1.0.0 tetap classifier utama dan artefak baseline-nya tidak ditimpa. Alur **Data Kurasi → pelatihan versi model** aktif sebagai fitur admin di `/admin`; tidak ada training otomatis dan tidak ada baris yang masuk data latih tanpa tindakan admin. Kurasi dataset skala penuh serta benchmark BERT eksternal lanjutan tetap ditunda. Fokus berikutnya adalah evaluasi dan peningkatan kualitas RAG melalui perbandingan baseline vs improvement; KB v1.2.0 menjadi corpus runtime dan v1.1.1 dipertahankan sebagai pembanding. Tooling/laporan lama dipertahankan untuk provenance, bukan instruksi menjalankan roadmap BERT lama. Kontrak kelayakan data latih dan provenance versi ada di [24.7](#247-data-kurasi-kelayakan-data-latih-dan-provenance-versi). Panduan setup dan operasi utama ada di [README](README.md).

R1-R11 telah diimplementasikan dan digabungkan ke `main`; setelah R12, snapshot corpus 24 dokumen dan 20 relevance judgment disiapkan, disetujui owner, lalu dievaluasi dengan framework R11. Report final terikat pada kedua checksum snapshot tersebut. Evaluasi classifier tetap terpisah.

Pipeline aplikasi saat ini:

```text
Input
  ↓
Extraction
  ↓
Translation
  ↓
IndoBERT Classification
  ↓
Evidence Retrieval
  ↓
Grounded Explanation
  ↓
Result
```

Tiga job pipeline setelah translation adalah `ClassifySubmission` → `RetrieveSubmissionEvidence` → `GenerateSubmissionExplanation`. Retrieval baru dijalankan setelah classification berhasil. Stage yang tersedia adalah `queued`, `extracting`, `translating`, `classifying`, `retrieving`, `explaining`, dan `done`; named queue meliputi `default`, `extract-text`, `extract-media`, `inference`, `retrieval`, dan `explanation`.

Stack Docker aktual terdiri dari `app`, `queue`, `scheduler`, `mysql`, `redis`, `bert`, dan `rag`. Service RAG hanya berada di network internal; healthcheck container menguji `/health/live`. Saat KB kosong, `/health/ready` memang mengembalikan 503 `knowledge_base_empty`, tanpa menghentikan container atau worker.

Model classifier aktif adalah frozen `indobert-hoax v1.0.0` dengan training classes `valid` dan `hoax`. `meragukan` bukan kelas training; serving layer menggunakannya sebagai abstention saat confidence di bawah threshold. Threshold classifier tidak berubah karena RAG.

OpenAI menghasilkan grounded explanation dari hasil classification, excerpt, dan retrieved evidence, serta tetap dipakai untuk OCR, transkripsi, dan terjemahan EN→ID pada tahap input. OpenAI bukan classifier atau retriever.

---

# 6. Arsitektur Hoaxlin yang Diimplementasikan

```text
Input → Extraction → Translation → IndoBERT Classification
                                      ↓
                          Evidence Retrieval (RAG)
                                      ↓
                    Grounded Explanation (OpenAI)
                                      ↓
                                    Result
```

| Komponen | Tanggung jawab aktual |
|---|---|
| Laravel | Authentication/authorization, validasi, persistence, pipeline, queue, dan UI |
| `bert-service` | Inference classifier IndoBERT frozen dan metadata runtime |
| `rag-service` | Embedding CPU, cosine retrieval lokal, serta top-k evidence dari KB v1.2.0 |
| OpenAI | Grounded explanation; juga OCR, transkripsi, dan EN→ID translation pada jalur input |
| MySQL | Submission, detection result, evidence reference, processing events, dan data aplikasi |
| Redis | Queue, cache, session, lock, dan limiter |
| Knowledge base RAG | Runtime v1.2.0: 227 dokumen lokal berversi; v1.1.1 (61 dokumen) dan v1.0.0 (24 dokumen) tetap snapshot historis |

Boundary metodologisnya tetap: **IndoBERT = classifier**, **RAG = evidence retrieval**, **OpenAI = explanation**. RAG tidak mengubah label atau confidence classifier. Similarity score mengukur relevansi retrieval, bukan kebenaran dokumen dan bukan confidence classifier.

---

# 7. Pipeline yang Diimplementasikan

```text
ProcessSubmission
    ↓
ExtractSubmissionText
    ↓
TranslateSubmissionText
    ↓
ClassifySubmission
    ↓
RetrieveSubmissionEvidence
    ↓
GenerateSubmissionExplanation
    ↓
completed | failed
```

Stage progres: `queued` → `extracting` → `translating` → `classifying` → `retrieving` → `explaining` → `done`. Named queue yang dikonsumsi worker adalah `default`, `extract-text`, `extract-media`, `inference`, `retrieval`, dan `explanation`.

`RetrieveSubmissionEvidence` mengambil teks analisis dan memakai contract Laravel `EvidenceRetriever`; hasilnya dipersist sebagai `EvidenceReference` secara idempotent. `GenerateSubmissionExplanation` membaca evidence yang tersimpan tanpa retrieval ulang. Evidence kosong tetap dikirim sebagai daftar kosong; kegagalan RAG ditangani sebagai degradation dan tidak menghapus `DetectionResult`. Explanation yang unavailable juga tidak membatalkan hasil classifier.

---

# 8. Target Pengguna

| Persona | Kebutuhan |
|---|---|
| Masyarakat umum | Memeriksa informasi secara mudah dan memperoleh sumber untuk verifikasi |
| Pengguna media sosial | Memeriksa teks/forward, screenshot, video, atau artikel yang diragukan |
| Mahasiswa/akademisi | Melihat hasil, confidence, provenance model, dan referensi terkait |
| Pengelola komunitas | Menggunakan hasil sebagai bantuan sebelum menyebarkan informasi |
| Administrator | Memantau sistem, data, metadata model, knowledge base, dan audit operasional |

---

# 9. Ruang Lingkup

## 9.1 In Scope

- Input teks untuk guest dan user login.
- Input gambar untuk user login.
- Input video/file media langsung untuk user login.
- Direct media URL sesuai media contract aplikasi.
- Input URL artikel untuk user login.
- OCR gambar.
- Transkripsi audio/video.
- Deteksi bahasa.
- Terjemahan Inggris ke Indonesia.
- Klasifikasi IndoBERT.
- Runtime abstention `meragukan`.
- Evidence retrieval berbasis knowledge base terkurasi.
- Penyimpanan evidence beserta provenance.
- Grounded explanation.
- Halaman hasil dengan prediksi model, skor keyakinan model, dan referensi terkait (kebutuhan awal Status Verifikasi/Bukti-Rujukan).
- Riwayat hasil pengguna.
- Feedback hasil.
- PDF/CSV sesuai kemampuan existing aplikasi.
- Panel admin dan statistik existing.
- Authentication dan email verification.
- Rate limiting, CAPTCHA, guest capability, dan kontrol keamanan existing.
- Docker sebagai environment lokal/deployment referensi.

## 9.2 Out of Scope

- Retraining IndoBERT sebagai bagian implementasi RAG.
- Mengubah model binary menjadi model tiga kelas.
- Menjadikan `meragukan` sebagai kelas training.
- RAG mengganti atau mengoreksi label classifier secara otomatis.
- LLM menentukan label final.
- Live web search untuk setiap request.
- Crawler media sosial real-time.
- Fine-tuning embedding model pada MVP.
- Deepfake/video visual manipulation detection.
- Dukungan penuh bahasa selain Indonesia dan Inggris.
- Klaim bahwa sistem memberikan keputusan faktual absolut.
- Menggunakan frozen external challenge sebagai knowledge base production.

---

# 10. Input dan Access Rules

## 10.1 Guest

Guest hanya dapat menggunakan input teks.

Guest result/status harus dilindungi menggunakan capability yang telah dibuat aplikasi dan tidak boleh dapat diakses oleh guest lain.

## 10.2 User Login

User terautentikasi dapat menggunakan:

- teks;
- gambar;
- video;
- direct media URL yang didukung;
- URL artikel.

Riwayat/CSV riwayat dan feedback memerlukan email terverifikasi sesuai middleware. Hasil, status, PDF, dan media memerlukan akses submission oleh pemilik/admin atau capability tamu sesuai authorization aplikasi; ID saja bukan izin berbagi publik.

---

# 11. Semantik Hasil

## 11.1 Label internal

Database tetap menggunakan:

```text
valid
hoax
meragukan
```

`meragukan` bukan kelas yang dilatih. Nilai ini berasal dari mekanisme abstention runtime.

## 11.2 Presentation layer

Tampilan utama:

| Internal | Tampilan |
|---|---|
| `valid` | Prediksi model: Valid |
| `hoax` | Prediksi model: Hoaks |
| `meragukan` | Informasi belum terverifikasi oleh sumber terpercaya |

Istilah kebutuhan awal “Status Verifikasi” tidak boleh dibaca sebagai putusan resmi. Implementasi UI saat ini membingkai label sebagai prediksi model; heading hasil:

> **Hasil analisis**

Status harus disertai konteks bahwa hasil merupakan keluaran sistem/model dan bukan keputusan resmi.

## 11.3 Skor keyakinan

UI harus menggunakan istilah:

> **Skor Keyakinan Model**

Skor tidak boleh dijelaskan sebagai “persentase kebenaran berita”.

## 11.4 Bukti/Rujukan

Kebutuhan bukti/rujukan pada UI saat ini disajikan sebagai:

> **Referensi terkait**

Setiap item minimal berisi:

- sumber;
- judul;
- URL asli;
- tanggal publikasi jika tersedia;
- snippet/ringkasan relevan.

Similarity score disimpan untuk audit dan evaluasi, tetapi tidak wajib ditampilkan kepada pengguna umum.

Jika tidak ada hasil retrieval yang memenuhi syarat:

> **Belum ditemukan rujukan yang cukup relevan pada basis pengetahuan saat ini.**

Sistem tidak boleh membuat referensi fiktif.

---

# 12. User Flow

## 12.1 Teks

```text
User input teks
→ normalisasi/extraction
→ language detection
→ EN→ID translation bila perlu
→ IndoBERT classification
→ evidence retrieval
→ grounded explanation
→ result
```

## 12.2 Gambar

```text
Upload gambar
→ OCR
→ language detection
→ translation bila perlu
→ IndoBERT
→ evidence retrieval
→ explanation
→ result
```

## 12.3 Video

```text
Upload/direct media URL
→ ekstraksi/transkripsi audio
→ language detection
→ translation bila perlu
→ IndoBERT
→ evidence retrieval
→ explanation
→ result
```

## 12.4 URL artikel

```text
URL artikel
→ safe HTTP fetch
→ ekstraksi isi artikel
→ language detection
→ translation bila perlu
→ IndoBERT
→ evidence retrieval
→ explanation
→ result
```

---

# 13. Functional Requirements

Prioritas: **Must / Should / Could**.

| ID | Requirement | Priority |
|---|---|---|
| FR-01 | Guest dapat membuat submission teks | Must |
| FR-02 | User login dapat membuat submission teks, gambar, video, dan URL | Must |
| FR-03 | Sistem mengekstrak teks dari gambar melalui OCR | Must |
| FR-04 | Sistem mentranskripsi media audio/video yang didukung | Must |
| FR-05 | Sistem mengekstrak konten utama dari URL artikel secara aman | Must |
| FR-06 | Sistem mendeteksi bahasa dan menerjemahkan EN→ID bila diperlukan | Must |
| FR-07 | IndoBERT menghasilkan klasifikasi dan confidence score | Must |
| FR-08 | Sistem mempertahankan `meragukan` sebagai abstention state | Must |
| FR-09 | Sistem menjalankan evidence retrieval setelah classification | Must |
| FR-10 | Retrieval berjalan untuk hasil valid, hoax, maupun meragukan | Must |
| FR-11 | RAG mengembalikan top-k evidence dengan provenance | Must |
| FR-12 | Evidence tidak boleh mengubah `DetectionResult.label` | Must |
| FR-13 | Evidence disimpan per submission dan dapat diaudit | Must |
| FR-14 | Halaman hasil menampilkan status/prediksi model dengan batasan, bukan putusan verifikasi definitif | Must |
| FR-15 | Halaman hasil menampilkan Skor Keyakinan Model | Must |
| FR-16 | Halaman hasil menampilkan daftar bukti/rujukan sebagai Referensi terkait | Must |
| FR-17 | `meragukan` ditampilkan sebagai “Informasi belum terverifikasi oleh sumber terpercaya” | Must |
| FR-18 | Explanation menggunakan classifier result + retrieved evidence | Must |
| FR-19 | Explanation tidak boleh mengubah label model | Must |
| FR-20 | Retrieval tanpa hasil memiliki empty state yang jujur | Must |
| FR-21 | Failure RAG tidak menggagalkan classification yang sudah sukses | Must |
| FR-22 | Failure explanation non-kritis tidak menggagalkan classification | Must |
| FR-23 | User login terverifikasi dapat melihat riwayat submission miliknya | Should |
| FR-24 | User terverifikasi dapat memberi feedback sesuai aturan akses hasil | Should |
| FR-25 | User dapat mengekspor hasil sesuai fitur existing | Should |
| FR-26 | Admin dapat memantau metadata runtime/evaluation model | Should |
| FR-27 | Sistem menyimpan processing events untuk audit pipeline | Must |
| FR-28 | Sistem mendukung stale-processing recovery dan retry secara idempotent | Must |
| FR-29 | Email verification tersedia untuk akun pengguna | Should |
| FR-30 | Admin dapat melihat informasi versi knowledge base RAG | Should |
| FR-31 | Admin dapat menjalankan incremental fine-tuning IndoBERT secara asynchronous dan melihat perbandingan metrik (`Accuracy` & `Macro F1 Score`) terhadap baseline `v1.0.0` sebelum aktivasi | Should |
| FR-32 | Admin dapat mengaktifkan versi model yang telah selesai dilatih (*hot-swap*) atau melakukan rollback ke baseline `v1.0.0` tanpa me-restart container | Should |
| FR-33 | Admin dapat mengimpor CSV dan mengurasi umpan balik menjadi baris Data Kurasi, lalu memverifikasinya; hanya baris berlabel `valid`/`hoax` yang terverifikasi yang layak dilatih | Should |
| FR-34 | Admin dapat melatih versi baru dari Data Kurasi terverifikasi sebagai snapshot ber-checksum, dan versi tersebut menyimpan provenance sumber data | Should |

---

# 14. RAG Knowledge Base

## 14.1 Boundary data

Knowledge base RAG harus terpisah dari:

```text
datasets/processed/...
datasets/challenge/external-challenge-v1/...
```

Training corpus, test set, external challenge, dan knowledge base memiliki tujuan berbeda dan tidak boleh dicampur.

## 14.2 Struktur aktual

```text
datasets/rag/
├── knowledge-base-v1/
│   ├── documents.jsonl
│   └── manifest.json
├── knowledge-base-v1.1.0/  (candidate, 98 dokumen)
│   ├── documents.jsonl
│   ├── manifest.json
│   └── review-report.md
├── knowledge-base-v1.1.1/  (retained, 61 dokumen)
│   ├── documents.jsonl
│   ├── manifest.json
│   └── review-report.md
├── knowledge-base-v1.2.0-candidates/  (berkas kerja, 255 dokumen)
└── knowledge-base-v1.2.0/  (runtime, 227 dokumen)
    ├── documents.jsonl
    ├── manifest.json
    └── review-report.md
```

Runtime RAG memilih snapshot v1.2.0 (227 dokumen) melalui konfigurasi service.
Snapshot ini mempertahankan seluruh 61 dokumen v1.1.1 tanpa perubahan dan
menambahkan 166 dokumen dari kandidat v1.2.0: 137 yang lolos automated
source/content checks ditambah 29 yang masuk sampel tinjauan pemilik
(disetujui 2026-12-05). Hasil otomatis ini bukan bukti kebenaran dan tidak
mencakup seluruh kandidat. Snapshot v1.1.1 tetap tersedia dan tidak diubah.
Snapshot v1.0.0 tetap menjadi corpus evaluation R11 yang disetujui, sehingga
metric R11 tidak mengukur snapshot runtime v1.2.0.

Minimum document schema:

```json
{
  "id": "string",
  "title": "string",
  "content": "string",
  "source": "string",
  "source_url": "string",
  "published_at": "date|null",
  "topic": "string|null"
}
```

`published_at` dan `topic` menerima nilai `null` sesuai schema. Manifest v1 menyimpan versi/schema, jumlah dokumen, checksum SHA-256 file JSONL, dan provenance. Validator tersedia di `scripts/validate_rag_knowledge_base.py`; ia memvalidasi schema, ID/duplikasi, checksum/count, dan boundary input lokal. Validator tidak memverifikasi kebenaran isi atau melakukan fetch URL.

Snapshot runtime production saat ini adalah knowledge-base v1.2.0 dengan **227 dokumen**; seluruh 61 dokumen v1.1.1 dipertahankan dan 166 tambahan berasal dari kandidat v1.2.0 (137 lolos pemeriksaan otomatis, 29 dari sampel tinjauan pemilik). Evaluation v1.0.0 memuat 20 query dengan relevance judgment yang disetujui owner untuk corpus v1.0.0 berisi 24 dokumen, bukan v1.1.1. `datasets/processed/`, test set classifier, dan `datasets/challenge/` termasuk external challenge tidak boleh menjadi sumber knowledge base. Tidak ada dokumen sintetis di corpus production.

## 14.3 Sumber prioritas

Knowledge base dapat memuat sumber terpercaya seperti:

- TurnBackHoax / MAFINDO;
- CekFakta;
- AFP Fact Check Indonesia;
- Komdigi;
- BMKG;
- Bank Indonesia;
- Kementerian Kesehatan RI;
- ANTARA;
- sumber resmi lain dengan provenance yang dapat diverifikasi.

## 14.4 Governance

Setiap dokumen wajib:

- memiliki ID stabil;
- memiliki sumber;
- memiliki URL sumber asli;
- memiliki content non-empty;
- tidak merupakan synthetic evidence dari LLM;
- lolos validasi duplicate minimum;
- tercatat dalam manifest knowledge-base version.

---

# 15. RAG Retrieval Service yang Diimplementasikan

Lokasi service:

```text
rag-service/
```

Service terpisah dari `bert-service`.

## 15.1 Endpoint minimum

```text
GET  /health/live
GET  /health/ready
GET  /version
POST /retrieve
POST /categorize
```

Request:

```json
{
  "text": "klaim pengguna",
  "top_k": 3
}
```

Response:

```json
{
  "results": [
    {
      "document_id": "doc-001",
      "title": "Judul",
      "source": "BMKG",
      "source_url": "https://...",
      "published_at": "2026-09-01",
      "snippet": "Potongan informasi relevan...",
      "score": 0.82,
      "rank": 1
    }
  ]
}
```

## 15.1a Klasifikasi kategori berita (perkiraan otomatis)

Kategori berita adalah pengelompokan topik kasar untuk statistik publik; **bukan fakta, bukan kelas training, dan bukan bagian dari prediksi model**. Daftar kategori bersumber tunggal di `config/news_categories.php` (11 kategori Lampiran A: slug, label, deskripsi, pemetaan topik KB, prototipe), diekspor ke `rag-service/app/category_prototypes.json` oleh `scripts/export_category_prototypes.py` dan dijaga sinkron oleh test.

- `POST /categorize {text}` → `{category, score, margin, version}`; memakai embedding yang sama dengan retrieval dan skor kosinus tertinggi terhadap prototipe. Teks 1–4000 karakter setelah trim; field asing ditolak. Kategori `lainnya` dipakai bila skor/margin di bawah ambang; berkas prototipe rusak hanya menonaktifkan endpoint ini (503) tanpa memengaruhi `/retrieve`.
- Ambang kategori ditetapkan dari evaluasi berlabel pemilik (E-4, disetujui 2026-12-06): `CATEGORY_MIN_MARGIN=0.02`, `CATEGORY_MIN_SCORE=0.0`. Akurasi 0,4697 pada 132 klaim; kategori tetap perkiraan otomatis dan tidak boleh dikutip sebagai temuan tervalidasi.
- Set evaluasi `datasets/category-eval-v1/` berisi 132 klaim (12 per kategori, ditulis ulang dari artikel cek fakta publik MAFINDO); label disetujui pemilik 2026-12-06. Ambang `margin=0.02` dipilih dari sweep dan diverifikasi stabil pada leave-one-out 132/132.
- Penyimpanan: `detection_results.category` (string 32, nullable, berindeks), `category_score` (decimal 5,4), `category_version` (string 16). Kategori dihitung pada tahap `retrieving` sebelum retrieval; kegagalan bersifat non-fatal (hasil classifier tetap final, event `degraded` tanpa teks) dan retry dengan `category_version` sama tidak menulis ulang.
- Backfill: `php artisan categories:backfill {--dry-run} {--limit=} {--chunk=100}` hanya mengisi baris `category IS NULL` yang masih punya teks analisis, mencetak angka saja (tanpa teks pengguna), dan aman diulang. Dijalankan pemilik setelah backup.
- Tampilan: `/statistik` (bagian "Berita menurut kategori" + tabel), lencana di halaman hasil, detail Pemeriksaan admin, dan view Kategori pada dashboard admin. CSV riwayat tidak memuat kategori.

## 15.2 Model dan perilaku retrieval aktual

Service memakai pretrained CPU embedding `sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2` pada revision `e8f8c211226b894fcb81acc59f3b34ba3efd5f42` (384 dimensi); tidak ada training atau fine-tuning. `CosineIndex` membangun index in-memory dari chunk 90 kata dengan overlap 15, menggabungkan title ke teks embedding, dan memilih paling banyak satu hasil per `document_id`. Ranking memakai cosine similarity dengan tie-break deterministik. Tidak ada FAISS, persisted vector index, atau live web fetch.

Request menerima teks 1–4000 karakter, `top_k` 1–10 (default 3), dan `min_score` opsional dalam rentang cosine -1 sampai 1. Tidak ada minimum score default. Image Docker menyiapkan model pada build; runtime offline dan tidak mengunduh model saat request. Dengan KB kosong, service tidak memuat embedder; `/health/live` tetap sehat, `/health/ready` 503 `knowledge_base_empty`, dan `/retrieve` mengembalikan `results: []`.

---

# 16. Grounded Explanation

Explainer target menerima:

```text
classification
+ analysis excerpt
+ evidence list
```

Prompt wajib menginstruksikan model untuk:

- menjelaskan dalam Bahasa Indonesia;
- bersikap netral;
- tidak mengubah label classifier;
- tidak mengarang sumber;
- tidak membuat URL;
- tidak membuat kutipan yang tidak tersedia;
- tidak menyebut similarity sebagai bukti kebenaran;
- menjelaskan jika evidence tidak tersedia.
- hanya memakai classification, excerpt, dan evidence terstruktur yang diberikan aplikasi;
- tidak membuat judul sumber atau tanggal publikasi baru;
- tidak melakukan re-classification meskipun evidence tampak bertentangan dengan label classifier.

Cache explanation harus mempertimbangkan perubahan evidence atau knowledge-base version.

`GenerateSubmissionExplanation` membaca `EvidenceReference` yang sudah dipersist, tanpa memanggil ulang retriever. Field `similarity_score` adalah skor relevansi retrieval; nilainya bukan confidence classifier atau ukuran benar/salah. Evidence kosong dikirim sebagai daftar kosong dan tidak diganti placeholder.

---

# 17. Data Model RAG yang Diimplementasikan

Existing core:

```text
users
submissions
detection_results
feedback
datasets
model_versions
admin_logs
submission_processing_events
openai usage/accounting tables
```

Tabel evidence RAG aktual:

```text
evidence_references
```

Minimum fields:

```text
id
submission_id
document_id
title
source
source_url
published_at
snippet
similarity_score
rank
knowledge_base_version
created_at
updated_at
```

`knowledge_base_version` nullable; implementasi Laravel saat ini belum mengisi versi KB pada record evidence hasil pipeline, sehingga nilainya dapat `null`.

Relasi:

```text
Submission
├── hasOne DetectionResult
└── hasMany EvidenceReference
```

Evidence harus terhapus mengikuti lifecycle submission.

Retry tidak boleh membuat evidence duplicate.

---

# 18. Processing State dan Failure Policy

## 18.1 Core failure

Jika extraction, translation yang diperlukan, atau IndoBERT classification gagal secara final:

```text
submission → failed
```

## 18.2 RAG degradation

Jika classification berhasil tetapi RAG gagal:

```text
classification → dipertahankan
evidence → unavailable / empty
pipeline → lanjut
```

RAG adalah dependency non-kritis terhadap classifier result.

## 18.3 Explanation degradation

Jika explanation provider gagal secara non-kritis:

```text
classification → dipertahankan
evidence → tetap dapat ditampilkan
explanation_status → unavailable
submission → completed
```

## 18.4 Idempotency

Setiap stage asynchronous harus aman terhadap:

- retry;
- redelivery;
- duplicate dispatch;
- worker restart.

---

# 19. Non-Functional Requirements

| Area | Requirement |
|---|---|
| Reliability | Core classification tidak gagal hanya karena RAG atau explanation unavailable |
| Reproducibility | Model version, knowledge-base version, dan pipeline metadata dapat ditelusuri |
| Performance | Proses berat berjalan asynchronous melalui queue |
| Security | Input divalidasi; SSRF protection untuk URL; secret hanya melalui environment |
| Privacy | Media mengikuti retention policy existing dan tidak disimpan tanpa batas |
| Authorization | Result, status, media, dan export hanya dapat diakses pemilik/capability yang sah |
| Observability | Processing events, error code, stage, retry, dan duration dapat dicatat |
| Cost Control | Penggunaan OpenAI mengikuti quota, rate limit, cache, dan usage accounting existing |
| Accessibility | Status dan hasil tidak hanya bergantung pada warna |
| Usability | Istilah teknis diminimalkan; confidence dijelaskan sebagai keyakinan model |
| Maintainability | Classifier, retriever, dan explainer menggunakan abstraction/contract terpisah |
| Portability | Docker menjadi reference environment lokal |
| Data Integrity | Evidence provenance tidak boleh berubah menjadi source yang tidak dapat ditelusuri |

---

# 20. Security Requirements

- API key/token tidak boleh di-hardcode atau di-commit.
- `bert-service` memvalidasi token internal. `rag-service` saat ini hanya dibatasi melalui network internal Docker dan belum memvalidasi bearer token; `RAG_SERVICE_TOKEN` pada Laravel dapat menambahkan header, tetapi bukan pengganti autentikasi yang ditegakkan oleh service.
- Service internal tidak perlu diekspos ke host/public pada deployment normal.
- URL artikel/direct media harus mengikuti SSRF protection existing.
- HTML/source content dari knowledge base harus diperlakukan sebagai untrusted text.
- UI wajib escape title dan snippet.
- External evidence links menggunakan atribut link yang aman.
- Public error tidak boleh membocorkan:
  - API key;
  - token;
  - filesystem path;
  - stack trace;
  - internal provider response sensitif.
- Guest access tetap menggunakan capability yang tidak dapat ditebak.
- Account deletion dan retention behavior existing tetap dipertahankan.
- Retensi media default 24 jam adalah cutoff eligibility setelah completed/failed; penghapusan aktual bergantung scheduler/storage, bukan deadline pasti. Teks/hasil/riwayat tidak dihapus oleh pruning media.
- Writer audit baru memakai allowlist/redaksi sebelum persistence. Log historis/backup dapat tetap berisiko; penilaian/redaksi historis memerlukan tugas terotorisasi, tanpa menghapus jejak audit otomatis.

---

# 21. Integrasi Docker yang Diimplementasikan

Compose aktual:

```text
app
queue
scheduler
mysql
redis
bert
rag
```

Internal communication:

```text
Laravel → http://bert:8001
Laravel → http://rag:8002
```

Environment RAG yang didukung aplikasi:

```text
RAG_SERVICE_URL
RAG_SERVICE_TOKEN
RAG_SERVICE_CONNECT_TIMEOUT
RAG_SERVICE_TIMEOUT
RAG_TOP_K
RAG_MIN_SCORE
```

Nilai Docker menggunakan `RAG_SERVICE_URL=http://rag:8002`, connect timeout 3 detik, timeout 15 detik, `RAG_TOP_K=3`, token kosong, dan `RAG_MIN_SCORE=0.60` (keputusan pemilik E-6, 2026-12-06, dari sweep evaluation-v2). `RAG_SERVICE_TRIES` serta `RAG_KNOWLEDGE_BASE_VERSION` bukan konfigurasi yang tersedia di `config/services.php`. Queue worker mengonsumsi queue `retrieval`, tetapi tidak bergantung pada health/readiness RAG untuk startup. Service `rag` menggunakan healthcheck `/health/live`, `expose: 8002`, dan tidak memiliki host `ports:`.

Queue worker aktual:

```text
default,extract-text,extract-media,inference,retrieval,explanation
```

---

# 22. Evaluasi

## 22.1 Evaluasi classifier dan validasi mutu pra-aktivasi (*hot-swap*)

IndoBERT dievaluasi secara terpisah menggunakan:

- accuracy;
- precision;
- recall;
- macro F1;
- confusion matrix.

Frozen external challenge tetap merupakan evaluation-only artifact dan tidak boleh dijadikan knowledge base.

Untuk fitur **Incremental Fine-Tuning & Model Versioning** pada panel `/admin/model-versions`, sistem menerapkan mekanisme **perbandingan metrik otomatis terhadap baseline `v1.0.0` sebelum aktivasi model (*hot-swap*)** sebagai bagian dari validasi mutu:

- Setiap proses pelatihan bertahap mengevaluasi model baseline `v1.0.0` (`baseline_accuracy`, `baseline_f1_score`) dan model kandidat baru (`accuracy`, `f1_score`) pada **split validasi deterministik yang sama**.
- Metrik kandidat beserta metrik pembanding baseline disimpan ke `evaluation.json` pada artefak model baru dan dikirim melalui callback internal ke tabel `model_versions`.
- Selesainya pelatihan (`status = completed`) **tidak** langsung mengaktifkan model kandidat untuk trafik publik. Halaman daftar dan detail `/admin/model-versions` menampilkan kolom **Perbandingan vs Baseline** (selisih/*delta* Accuracy dan Macro F1 terhadap `v1.0.0`) agar administrator dapat memvalidasi mutu model baru terlebih dahulu sebelum mengeksekusi **Aktifkan Model** (*hot-swap* via `POST /activate-model`) atau mengembalikan runtime ke **Aktifkan Baseline v1.0.0**.

## 22.2 Evaluasi retrieval

RAG memiliki evaluation dataset terpisah dan berversi di `datasets/rag/evaluation-v1/`. Evaluator memakai corpus version/checksum yang tercatat pada manifest run dan menjalankan `CosineIndex` serta embedding revision yang sama dengan `rag-service`. Metric calculator mendukung Hit Rate@3, Hit Rate@5, Precision@3, Precision@5, Recall@3, Recall@5, dan MRR pada tingkat document ID. Hasil reproducible untuk dataset, corpus, model revision, dan code yang sama.

Evaluation v1.0.0 berisi 20 query dengan relevance judgment yang disetujui owner untuk corpus v1.0.0 (24 dokumen). Report baseline `reports/rag-retrieval-evaluation-v1.json` melaporkan Hit Rate@3/@5 1.0, Precision@3 0.4, Precision@5 0.25, Recall@3 0.975, Recall@5 1.0, dan MRR 0.95. R14 menghasilkan artifact terpisah `reports/rag-retrieval-evaluation-v1.1.1.json` untuk corpus v1.1.1 (61 dokumen), memakai query dan relevance judgment yang sama tanpa mengubah isinya. Metric v1.1.1 adalah Hit Rate@3/@5 1.0, Precision@3 0.383333, Precision@5 0.25, Recall@3 0.958333, Recall@5 1.0, dan MRR 0.95. Approval relevance judgment tetap hanya berlaku untuk corpus v1.0.0; dokumen tambahan v1.1.1 belum mendapat judgment independen. Karena itu, metric terbatas pada set 20 query dan label relevansi yang tersedia, bukan hasil universal; dokumen baru yang belum terlabel dapat memengaruhi precision. Perbedaan angka antarcorpus bersifat deskriptif dan bukan bukti peningkatan atau penurunan kualitas absolut.

Threshold sweep R14 bersifat eksploratif. Pada min_score 0.4, coverage 100% dan Precision@5 0.279167; pada 0.5, coverage tetap 100%, Precision@5 0.490833 dan Hit Rate@5/Recall@5 0.95; pada 0.6, coverage 95%, Precision@5 0.731667 dan Recall@5 0.925. `RAG_MIN_SCORE=0.60` ditetapkan dari sweep evaluation-v2 (E-6, 2026-12-06): 93,2% query negatif menghasilkan nol dokumen, recall turun 10,3%. Threshold similarity berbeda dari confidence threshold classifier. Threshold similarity berbeda dari confidence threshold classifier.

## 22.3 Usability

Questionnaire/usability testing dapat digunakan untuk mengukur:

- apakah Status Verifikasi mudah dipahami;
- apakah kalimat untuk state `meragukan` lebih jelas;
- apakah Bukti/Rujukan membantu pengguna melakukan verifikasi;
- apakah sumber mudah ditemukan/dibuka;
- apakah explanation mudah dipahami.

Questionnaire tidak digunakan sebagai pengganti evaluasi accuracy classifier.

---

# 23. Konteks Kualitas Model Saat Ini

Model IndoBERT `v1.0.0` memiliki hasil sangat tinggi pada held-out internal, tetapi frozen external challenge menunjukkan generalization gap yang besar, terutama kecenderungan memprediksi banyak contoh valid sebagai hoax.

Implikasi produk:

- UI tidak boleh menyampaikan hasil sebagai fakta absolut.
- Confidence score harus diberi konteks sebagai keyakinan model.
- Evidence retrieval dibutuhkan untuk mendukung verifikasi pengguna.
- RAG tidak boleh diklaim memperbaiki accuracy classifier kecuali ada eksperimen yang secara eksplisit membuktikan hal tersebut.
- External challenge tetap terpisah dari knowledge base untuk menjaga integritas evaluasi.

---

# 24. Status Implementasi dan Kesiapan Pelaporan

## 24.1 R1-R10 - implementasi tersedia

Boundary arsitektur, knowledge-base schema/validator, local retrieval service, Laravel client, evidence persistence, pipeline retrieval, grounded explanation, result UI, Docker integration, dan regression tests telah diimplementasikan. IndoBERT `indobert-hoax v1.0.0` tetap classifier frozen dengan kelas training `valid` dan `hoax`; `meragukan` adalah abstention serving. RAG hanya menambah evidence, dan OpenAI menyusun explanation dari classification, excerpt, serta evidence yang tersimpan. Perubahan RAG tidak mengubah label atau confidence classifier.

Production KB memiliki schema, manifest, checksum, dan validator terpisah. Snapshot runtime v1.2.0 memuat 227 dokumen: 61 dokumen v1.1.1 dipertahankan dan 166 tambahan dari kandidat v1.2.0. Dari kandidat, 107 dikecualikan dan 11 masih memerlukan review oleh gate otomatis; 29 dokumen yang tidak lolos gate tetapi masuk sampel tinjauan pemilik disertakan atas persetujuan pemilik 2026-12-05. Report R11 baseline tetap mengikat corpus v1.0.0 berisi 24 dokumen; report R14 terpisah mengevaluasi corpus v1.1.1 dengan 20 query lama dan menjelaskan batas judgment yang belum mencakup dokumen tambahan. Service mendukung kondisi KB kosong, retrieval kosong tidak menghasilkan evidence palsu, dan kegagalan RAG tidak menghapus hasil classifier.

## 24.2 R11 - evaluasi snapshot selesai, threshold production belum ditetapkan

Evaluation dataset v1, evaluator, metric calculator, automated tests, dan artifact final sudah tersedia. Snapshot 24 dokumen/20 query telah dievaluasi dengan embedding revision yang dipatok. Hasil dan kandidat threshold eksploratif tercatat pada report; threshold production ditetapkan 0,60 pada 2026-12-06 dari evaluation-v2 (E-6), dengan catatan ukuran dataset 121 query dan korpus 227 dokumen.

## 24.3 R14 - evaluasi terbatas pada corpus v1.1.1

R14 menjalankan ulang evaluator R11 dengan 20 query v1.0.0 pada corpus runtime v1.1.1 berisi 61 dokumen. Hasil dan failure analysis tersimpan di `reports/rag-retrieval-evaluation-v1.1.1.json`; report baseline v1.0.0 tidak ditimpa. Relevance judgment disetujui owner untuk corpus v1.0.0 saja. Dokumen tambahan belum memiliki judgment independen, sehingga hasil ini terbatas dan tidak universal; metrik precision dapat dipengaruhi oleh dokumen relevan yang belum dinilai. Threshold production `RAG_MIN_SCORE=0.60` ditetapkan 2026-12-06 dari evaluation-v2 (E-6).

## 24.4 R13 dan pekerjaan lanjutan

R13 memperluas corpus melalui pemeriksaan otomatis atas provenance dan isi. Sebanyak 37 kandidat baru masuk snapshot runtime setelah melewati seluruh gate otomatis; 21 dikecualikan dan 16 tetap review-required. Pemeriksaan ini bukan human review dan bukan evaluasi retrieval formal. Evaluasi pada R14 menggunakan query lama, sehingga evaluasi yang lebih representatif memerlukan query dan relevance judgment independen yang mencakup topik serta dokumen baru. `RAG_MIN_SCORE=0.60` ditetapkan dari evaluation-v2 (E-6, 2026-12-06); dasar dan batasannya ada di `reports/revisi-client/rag/threshold-decision.md`. Questionnaire/usability testing untuk menilai kegunaan referensi masih merupakan pekerjaan lanjutan.

## 24.5 Roadmap aktif setelah C-04

| Status | Arah kerja |
| --- | --- |
| Baseline dipertahankan | IndoBERT v1.0.0 dan KB RAG v1.1.1; report historis tidak ditimpa |
| Tersedia sebagai fitur admin | Alur Data Kurasi → pelatihan versi model (impor CSV, kurasi umpan balik, verifikasi, ekspor, antrean pelatihan, aktivasi manual); lihat [24.7](#247-data-kurasi-kelayakan-data-latih-dan-provenance-versi) |
| Prioritas berikutnya | Query/judgment relevansi independen yang sesuai baseline runtime, lalu evaluasi baseline vs improvement yang sederhana |
| Rencana, belum dijalankan | Bekukan corpus/query/model/code/parameter/resource, ukur baseline, uji satu perubahan yang disetujui pada kondisi sepadan, laporkan metrik retrieval dan failure analysis pada output berbeda |
| Ditunda | Kurasi dataset skala penuh dan benchmark BERT eksternal lanjutan |
| Tidak aktif | Penimpaan baseline `v1.0.0`, perubahan threshold/calibration, dan training otomatis tanpa tindakan admin |

Evaluator yang ada tetap mengikat checksum corpus melalui manifest; default-nya R11 v1.0.0. Mengarahkan flag corpus ke v1.1.1 saja bukan evaluasi baru yang sah. Set/judgment yang cocok dan output versioned terpisah perlu disiapkan dalam tugas berikutnya. Tidak ada klaim peningkatan akurasi dari roadmap ini; promosi improvement memerlukan hasil evaluasi yang mendukung. RAG tidak mengubah classifier accuracy secara otomatis.

## 24.6 Incremental Fine-Tuning, Model Versioning, dan Validasi Mutu Pra-Aktivasi (*Hot-Swap*)

Dukungan pelatihan bertahap (*incremental fine-tuning*) dan manajemen versi model IndoBERT telah diimplementasikan pada `bert-service` dan panel Filament `/admin/model-versions` dengan pengamanan staging berikut:

- **Perlindungan artefak baseline `v1.0.0` & auto-seed volume**: artefak `indobert-hoax v1.0.0` tidak pernah ditimpa; image `bert` menyimpan salinan fallback di `/opt/hoaxlin/baseline/indobert-hoax/v1.0.0` yang otomatis di-*seed* ke volume `ai_models` (`/app/models/indobert-hoax/v1.0.0`) bila direktori belum ada atau kosong. `ModelVersionSeeder` pada `DatabaseSeeder` memastikan baris acuan `v1.0.0` tampil dan aktif di `/admin/model-versions`.
- **Validasi mutu berbasis perbandingan metrik otomatis (Accuracy & F1 Score) terhadap baseline**: sebelum model baru diaktifkan, `trainer.py` menghitung `baseline_accuracy` dan `baseline_f1_score` dari `v1.0.0` pada split validasi yang sama dengan model kandidat, lalu menampilkannya beserta selisih (*delta*) di `/admin/model-versions`.
- **Aktivasi eksplisit (*hot-swap*) dan rollback**: model yang selesai dilatih (`completed`) tetap nonaktif sampai admin menekan **Aktifkan Model** (`POST /activate-model` dengan `threading.RLock()` tanpa me-restart container) setelah meninjau perbandingan metrik, dengan opsi rollback instan melalui **Aktifkan Baseline v1.0.0**.
- **Tanggal rilis versi (`released_at`)**: setiap baris `model_versions` dapat menyimpan tanggal rilis. Nilainya *write-once* — diisi sekali dan tidak berubah ketika versi diaktifkan/dinonaktifkan — sehingga bukan `updated_at` dan bukan tanggal aktivasi. Callback `completed` pertama mengisi tanggal rilis versi hasil pelatihan; baseline `v1.0.0` hanya diisi dari keputusan pemilik (`BERT_BASELINE_RELEASED_AT`, format `YYYY-MM-DD`) atau command `model-versions:set-release-date`, dan dibiarkan kosong bila pemilik belum menetapkannya.
  Tanggal ini ditampilkan kepada pengguna di beranda, halaman hasil dan PDF hasil (selalu versi yang menghasilkan hasil itu, bukan model aktif saat ini), disclosure "Tentang model" di `/statistik`, serta kolom **Dirilis** pada tabel dan detail versi di panel admin. Nilainya dibaca dari database; halaman publik tidak memanggil `bert-service /version`. Bila tanggal belum tersedia, UI menampilkan versi saja atau "Belum tersedia" — sistem tidak menebak tanggal.

## 24.7 Data Kurasi, Kelayakan Data Latih, dan Provenance Versi

Alur **Umpan Balik → Data Kurasi → Latih Versi** tersedia sebagai fitur admin di panel `/admin`. Semua langkah bersifat manual: tidak ada pemeriksaan, umpan balik, atau baris kurasi yang masuk data latih tanpa tindakan administrator, dan model aktif tidak berubah tanpa aktivasi manual.

**Kelayakan data latih (kontrak).** Baris pada tabel `datasets` (Data Kurasi) layak dilatih bila `label ∈ {valid, hoax}` **dan** `verified_by IS NOT NULL`. Label `meragukan` boleh disimpan sebagai catatan kurasi tetapi tidak pernah diekspor; `BertCsvValidator` juga menolaknya pada jalur unggahan. Tabel `datasets` berbeda dari disk `datasets` (`storage/app/datasets`) yang menyimpan berkas CSV pelatihan.

**Sumber baris Data Kurasi.**

- `origin=manual` — dibuat administrator langsung di panel.
- `origin=import` — impor CSV massal dengan pratinjau/dry-run (jumlah siap diimpor, duplikat, baris ditolak beserta alasan) sebelum konfirmasi; baris masuk dengan `verified_by=null`.
- `origin=feedback` — promosi satu umpan balik lewat aksi admin; teks awal adalah teks yang dibaca classifier (`Submission::analysis_text`, dipotong ke `services.bert.max_text_length`), dapat diedit untuk menghapus data pribadi, dan label dipilih eksplisit tanpa default dari prediksi maupun penilaian pengguna.

Duplikat dicegah dengan hash teks ternormalisasi (`content_hash`, unik) dan dilewati, bukan ditimpa. Verifikasi massal hanya menyentuh baris yang belum diverifikasi dan mencatat admin verifier beserta waktunya.

**Ekspor dan prasyarat.** `CuratedDatasetExporter` menulis snapshot imutabel `batches/curated-{timestamp}-{checksum8}.csv` pada disk `datasets` dengan UTF-8 BOM dan CRLF, urut `id`, hanya dari `Dataset::trainable()`, lalu memvalidasinya dengan `BertCsvValidator` yang sama dengan jalur unggahan; berkas yang gagal dihapus. Kumpulan data kosong memblokir pengiriman; jumlah di bawah `curation.minimum_per_class` (default 50 per kelas) atau sebaran di atas `curation.imbalance_ratio` (default 0,7) hanya dapat dilanjutkan setelah konfirmasi eksplisit yang divalidasi ulang di server. Angka-angka tersebut placeholder, bukan rekomendasi statistik.

**Provenance versi.** Setiap `model_versions` baru mencatat `dataset_source` (`upload|curated`), `dataset_checksum` (sha256 berkas), dan `label_counts` (jumlah baris per label), dan detail versi menampilkan asal data tersebut. Baris historis tetap `upload` dengan checksum/kount kosong karena data lamanya tidak ditebak. Perubahan atau penambahan Data Kurasi setelah ekspor tidak mengubah snapshot versi yang sudah dibuat.

**Batas yang dipertahankan.** Baseline `v1.0.0` tidak dapat ditimpa (aturan nama versi dan perlindungan artefak); pelatihan tetap memakai `CreateModelVersion` → `StartBertTrainingJob` tanpa perubahan kontrak ke `bert-service`, threshold, kalibrasi, atau aktivasi. Teks dari external challenge/set evaluasi beku tidak boleh masuk Data Kurasi; aplikasi hanya menampilkan peringatan teks karena daftar checksum challenge tidak disertakan ke image aplikasi.

**Penghapusan akun.** Baris Data Kurasi tidak ikut terhapus bersama akun: relasi `feedback_id`/`submission_id` menjadi kosong dan `verified_by` menjadi kosong (baris tidak lagi terverifikasi sampai ditinjau ulang). Berkas snapshot yang sudah diekspor tidak ditulis ulang. Kebijakan Privasi menjelaskan batas ini ke pengguna.

---

# 25. Risks dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Classifier salah pada domain baru | Hasil dapat menyesatkan | Tampilkan probabilistic framing, evidence, dan disclaimer |
| RAG mengambil dokumen relevan tetapi tidak membuktikan klaim | Pengguna dapat salah menafsirkan | Jangan equate similarity dengan truth; gunakan wording “Bukti/Rujukan” dan sumber asli |
| Knowledge base terlalu kecil | Banyak query tidak menemukan evidence | Empty state jujur; perluas KB bertahap |
| Knowledge base bias pada sumber tertentu | Retrieval tidak representatif | Diversifikasi sumber dan audit provenance |
| RAG service unavailable | Evidence tidak muncul | Graceful degradation; classifier result tetap final |
| OpenAI unavailable | Explanation tidak tersedia | Evidence + classifier tetap ditampilkan |
| Evidence hallucination | Kehilangan kepercayaan | Evidence hanya berasal dari retrieval result terverifikasi |
| External challenge tercampur dengan KB | Evaluasi menjadi tidak valid | Boundary dataset eksplisit dan automated checks |
| Dependency model embedding terlalu berat | Docker/laptop melambat | Pilih pretrained embedding model yang sesuai resource dan CPU-friendly |
| Queue retrieval tidak dikonsumsi | Submission tertunda | Worker Docker dan konfigurasi Horizon yang tersedia mencakup queue `retrieval`; Compose memakai `queue:work`, bukan proses Horizon; pantau backlog serta gunakan stale recovery |
| Referensi URL mati | UX buruk | Simpan provenance; lakukan maintenance KB terpisah |
| Terminologi “Status Verifikasi” dianggap keputusan resmi | Overclaim | Tambahkan copy bahwa hasil adalah indikasi sistem dan verifikasi lanjutan tetap dianjurkan |

---

# 26. Assumptions

- Deployment utama proyek tetap dapat berjalan menggunakan Docker.
- IndoBERT classifier aktif tetap `v1.0.0` selama implementasi RAG.
- Embedding retriever MVP menggunakan pretrained model tanpa training.
- Knowledge base dibuat khusus untuk retrieval dan tidak berasal dari evaluation-only artifacts.
- OpenAI tetap tersedia sebagai optional supporting service, bukan source of classifier truth.
- RAG MVP bersifat retrieval dari local/versioned knowledge base, bukan live internet retrieval.

---

# 27. Non-Goals Metodologis

Implementasi RAG tidak menjadi alasan untuk:

- retrain IndoBERT;
- tune threshold classifier menggunakan external challenge;
- melakukan calibration ulang tanpa requirement penelitian baru;
- menyatakan RAG meningkatkan accuracy classifier;
- menggabungkan evidence retrieval dengan keputusan label final tanpa evaluasi sistem hybrid;
- mengubah external challenge;
- menghapus baseline TF-IDF + Logistic Regression;
- menjadikan LLM sebagai pengganti metode BERT pada judul Tugas Akhir.

---

# 28. Milestone Implementasi

| Milestone | Status dan hasil |
|---|---|
| M1 | Selesai - boundary arsitektur dan knowledge-base contract |
| M2 | Selesai - KB v1 schema, provenance contract, dan validator; snapshot data-preparation berisi 24 dokumen bersumber |
| M3 | Selesai - `rag-service`, embedding CPU, dan cosine index lokal |
| M4 | Selesai - retriever contract dan HTTP adapter Laravel |
| M5 | Selesai - persistence `EvidenceReference` |
| M6 | Selesai - job dan pipeline retrieval |
| M7 | Selesai - grounded explanation |
| M8 | Selesai - presentation status, confidence, dan evidence |
| M9 | Selesai - Docker service RAG internal-only |
| M10 | Selesai - automated tests dan regression |
| M11 | Selesai - evaluasi final pada corpus 24 dokumen dan 20 query yang disetujui; threshold production 0,60 ditetapkan (E-6, 2026-12-06) |
| M12 | Selesai - sinkronisasi dokumentasi dan catatan keterbatasan |
| M13 | Selesai - pemeriksaan otomatis kandidat KB; snapshot v1.1.1 berisi 61 dokumen, tanpa klaim human approval |

Detail implementasi aktual dijelaskan pada bagian 24, [dokumentasi RAG](rag-service/README.md), dan [kontrak KB/evaluasi](datasets/rag/README.md). Laporan di `reports/` dipertahankan dengan cakupan historisnya; dokumen backlog lama yang sudah dihapus bukan sumber status aktif.

---

# 29. Product Acceptance dan Batas Kesiapan

- [x] IndoBERT artifact `indobert-hoax v1.0.0` dan frozen external challenge tidak diubah oleh RAG.
- [x] Knowledge base memiliki struktur, schema, versioning, provenance contract, dan validator terpisah dari training/test/external challenge classifier.
- [x] Pipeline menjalankan classification, retrieval, lalu explanation pada stage dan queue berbeda.
- [x] UI mempertahankan label internal, copy abstention `meragukan`, confidence classifier, dan empty state evidence.
- [x] Persistence evidence menyimpan provenance dan idempotent; RAG failure tetap graceful.
- [x] Docker Compose menyediakan service RAG internal-only dan healthcheck liveness.
- [x] Regression R1-R10 dan framework evaluation R11 tersedia.
- [x] Dokumentasi R12 diselaraskan dengan implementasi dan artifact yang ada.
- [x] Evaluasi retrieval pada snapshot 24 dokumen dan 20 relevance judgment yang disetujui owner.
- [ ] Threshold retrieval production: belum ditentukan.
- [ ] Questionnaire/usability testing: pekerjaan lanjutan untuk laporan TA.

Jangan membaca checklist framework yang selesai sebagai klaim bahwa retrieval production sudah dievaluasi.

---

# 30. Glossary

| Istilah | Definisi |
|---|---|
| IndoBERT | Model bahasa Indonesia berbasis BERT yang menjadi classifier utama Hoaxlin |
| Classifier | Komponen yang menghasilkan prediksi valid/hoax dan confidence |
| `meragukan` | Abstention state ketika confidence tidak memenuhi threshold |
| RAG | Retrieval-Augmented Generation; pada Hoaxlin difokuskan pada evidence retrieval + grounded explanation |
| Evidence | Dokumen/rujukan relevan hasil retrieval dengan provenance |
| Knowledge Base | Kumpulan dokumen terkurasi yang digunakan RAG |
| Embedding | Representasi vector dari teks untuk semantic retrieval |
| Similarity Score | Ukuran kedekatan semantik, bukan ukuran kebenaran |
| Grounded Explanation | Penjelasan yang dibatasi pada classifier result dan evidence tersedia |
| Confidence Score | Tingkat keyakinan classifier terhadap prediksi, bukan persentase kebenaran absolut |
| Tanggal Rilis Model | Tanggal versi model diterbitkan (`model_versions.released_at`); tetap sama saat versi diaktifkan atau dinonaktifkan |
| Provenance | Informasi asal dokumen/model/dataset yang memungkinkan audit dan reproduksi |
| External Challenge | Dataset evaluasi eksternal yang dibekukan dan tidak digunakan untuk training atau knowledge base |

---

# 31. Ringkasan Boundary Akhir

```text
TRAINING DATA
→ melatih IndoBERT

INDOBERT
→ menentukan label + confidence

EXTERNAL CHALLENGE
→ mengevaluasi generalisasi classifier
→ evaluation-only

RAG KNOWLEDGE BASE
→ menyediakan dokumen untuk retrieval

RAG
→ mengambil evidence terkait

OPENAI
→ menyusun explanation dari classifier + evidence

USER
→ menerima:
   Status Verifikasi
   + Skor Keyakinan Model
   + Daftar Bukti/Rujukan
   + Explanation
```

Boundary ini merupakan prinsip utama Hoaxlin v2 dan tidak boleh diubah tanpa keputusan metodologis baru.
