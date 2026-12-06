# RD.6 — Perilaku tampilan "tidak ditemukan"

Tanggal: 2026-12-06. Branch: `feat/revisi-d-rag-relevance`.

## Masalah yang diperbaiki

Sebelum perubahan, halaman hasil hanya punya satu empty-state. Baik ketika
knowledge base benar-benar tidak punya dokumen relevan **maupun** ketika layanan
RAG gagal, pengguna melihat teks yang sama:

> Tidak ditemukan referensi yang cukup relevan pada basis pengetahuan saat ini.

Untuk kasus layanan gagal, itu menyiratkan "tidak ada bukti" padahal sistem tidak
pernah menyelesaikan pencarian. Kegagalan retrieval hanya tercatat sebagai event
`degraded` untuk admin.

## ⚠ VERIFIKASI pola degradasi

Terkonfirmasi di kode sebelum perubahan:

- `RetrieveSubmissionEvidence` menangkap kegagalan retrieval, mencatat event
  `EventOutcome::Degraded` pada stage `Retrieving` dengan `service=rag`, lalu
  **tetap** mengirim job penjelasan. Jadi submission selesai `completed` dengan
  `evidence_references` kosong.
- `DeteksiController::hasil()` dan `RiwayatController::show()` **tidak** memuat
  `processingEvents`, dan `final.blade.php` tidak membacanya.
- Akibatnya kedua kondisi tidak dapat dibedakan di UI. Ini berbeda dari asumsi
  plan yang menyebut "pola degradasi saat ini di `RetrieveSubmissionEvidence`/
  `DetectionPresentation`" — polanya ada di event log, bukan di presenter.

## Perubahan

1. `DetectionPresentation::evidenceUnavailable(Submission)` — mengembalikan
   `true` hanya bila ada event `retrieving` berstatus `degraded` atau `failed`.
   Bila relasi `processingEvents` belum dimuat, mengembalikan `false` tanpa
   query (agar partial tetap aman dirender unit test).
2. `DeteksiController::hasil()` dan `RiwayatController::show()` — eager-load
   `processingEvents` (satu query tambahan, bukan N+1).
3. `partials/result/final.blade.php` — dua pesan berbeda:
   - KB tidak punya dokumen relevan: teks lama, tidak berubah.
   - Layanan tidak tersedia: "Layanan referensi sedang tidak tersedia, sehingga
     pencarian rujukan tidak dapat diselesaikan. Ini bukan berarti tidak ada
     bukti; coba lagi nanti atau kirim ulang pemeriksaan."
4. Kalimat cakupan ditambahkan **tepat satu kali** di bagian Referensi:
   "…bukan pencarian seluruh internet." Tidak ada disclaimer duplikat di halaman.
5. Tidak ada pita "tinggi/sedang/rendah" untuk kemiripan. Persentase
   "Kemiripan dengan teks Anda" tidak diubah.

## Test

`tests/Feature/ResultEvidenceDegradationTest.php` — 5 test:

| Test | Yang dikunci |
|---|---|
| `test_no_relevant_reference_says_so_without_claiming_the_service_failed` | state A tidak memunculkan teks layanan gagal |
| `test_unavailable_reference_service_uses_a_distinct_message` | event `degraded` pada stage `retrieving` memunculkan teks B |
| `test_degraded_event_for_another_stage_does_not_change_the_evidence_message` | `degraded` di stage lain tidak mengubah pesan |
| `test_the_scope_sentence_appears_once` | tepat 1 kemunculan "seluruh internet" |
| `test_evidence_similarity_has_no_high_medium_low_band` | tidak ada pita kemiripan |

## Verifikasi

| Pemeriksaan | Hasil |
|---|---|
| Laravel suite penuh | **1210 lulus, 6 skip, 25 warning, 8634 assertion** |
| `ResultEvidenceDegradationTest` | **5 lulus, 16 assertion** |
| `pint --test` | **PASS, 361 file** |
| `git diff --check` | bersih |

## QA visual

Bukti di `reports/revisi-client/after/rd6/` untuk 375, 768, 1280 px. Kedua state
dirender dengan CSS produksi (`theme.css` + `app.css` dari build terakhir).
Tidak ada scroll horizontal pada ketiga lebar; kedua pesan terbaca utuh dan
berbeda secara visual.

## Catatan

- Pesan state B tidak menyebut nama layanan internal atau kode error.
- Event `failed` pada stage `retrieving` juga memicu state B, karena submission
  yang gagal total tidak punya hasil untuk ditampilkan.
- Perubahan ini tidak mengubah pipeline, retry, atau state machine.
