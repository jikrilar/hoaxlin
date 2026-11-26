# T5.3 / T5.4 - Audit Istilah & Keamanan UI

Tanggal: 2026-11-26. Branch `feat/frontend-revamp-s4`.
Grep dijalankan ulang dari Lampiran A (`PLAN-frontend-revamp.md`) atas
`resources/views/`, `app/Filament/`, dan `config/glossary.php`.

## T5.3 - Audit istilah

### Publik

| Istilah | Temuan | Status |
| --- | --- | --- |
| classifier | Hanya muncul sebagai `<x-ui.term key="classifier">model analisis</x-ui.term>` di komponen prediksi | OK |
| abstention / confidence / retrieval / threshold / KB / similarity | Selalu dibungkus `x-ui.term` pada kemunculan pertama (`cara-kerja`, `statistik`, `partials/result/*`) | OK |
| provenance | Judul bagian memakai `x-ui.term key="provenance"` → "asal data" | OK |
| pipeline | Tidak ada teks publik "pipeline"; halaman memakai "tahap pemeriksaan" | OK |
| embedding, hot-swap, F1, baseline, RAG | Tidak muncul di view publik; `cara-kerja` mengecualikannya lewat `$adminOnlyTerms` | OK |
| submission | Tidak muncul di copy publik; halaman memakai "pemeriksaan" | OK |

### Admin (sebelum perbaikan)

Grep menemukan jargon **tanpa penjelasan** di panel Pemeriksaan — bukan sekadar
istilah tanpa tooltip, tapi copy Inggris-teknis yang bocor ke UI:

| Lokasi | Teks lama |
| --- | --- |
| `ListSubmissions`/`ViewSubmission` subheading | "Catatan input dan status **pipeline**. **Record classifier** parsial tidak ditampilkan sebagai hasil final." |
| `SubmissionInfolist` label | "Tahap **pipeline**", "Versi **pipeline**", "Versi model **classifier**", "**Waktu inferensi**", "**Cache classifier**", "**Cache penjelasan**", "**Cache terjemahan**" |
| `SubmissionInfolist` description | "Meragukan adalah **abstention**." |
| `SubmissionsTable` kolom | "Hasil **classifier**" |
| `ReadOnlyPresentation` | "**Record classifier** dapat tersedia sebelum submission selesai.", "**Record classifier** parsial; bukan hasil final", "tidak otomatis mengubah label **classifier**" |
| `AddFeedbackToCurationAction` | "Terisi dari teks yang dibaca **classifier**." |
| `ModelVersionWidget` | "Batas keyakinan (**abstention**)" |
| `MonitoringPresentation` | "waktu **pipeline**" |
| `latency.blade.php` | "**Waktu inferensi** model", "Median **waktu inferensi**", "waktu **inferensi** tercatat" |

### Admin (setelah perbaikan)

| Teks baru | Alasan |
| --- | --- |
| "Catatan input dan tahap pemeriksaan. Hasil model yang belum final tidak ditampilkan sebagai hasil pemeriksaan." | Menghapus "pipeline" dan "record classifier" |
| "Tahap pemeriksaan", "Versi tahap pemeriksaan", "Versi model", "Waktu analisis model", "Hasil model dari cache", "Penjelasan dari cache", "Terjemahan dari cache" | Istilah Lampiran A, tanpa singkatan Inggris |
| "Meragukan berarti model menahan keputusan karena keyakinannya belum cukup." | Mengganti "abstention" dengan kalimat penjelas |
| "Hasil model sementara; bukan hasil final", "Hasil model pada pemeriksaan yang selesai" | Mengganti "record classifier parsial/pada submission" |
| "Batas keyakinan model" | Menghapus "(abstention)" dari judul stat |
| "Terisi dari teks yang dibaca model analisis." | Istilah publik Lampiran A |
| "waktu pemeriksaan" di `MonitoringPresentation` | Konsisten dengan istilah publik |
| "Waktu analisis model", "Median waktu analisis model", "Hasil dengan waktu analisis model tercatat" | Istilah Lampiran A untuk inference |

Tidak ada label teknis admin yang kini tampil tanpa penjelasan. Tooltip
`AdminGlossary` untuk F1, akurasi, baseline, hot-swap, pelatihan bertahap, status
layanan, tugas gagal, percobaan, dan kode kendala tidak berubah.

**Regression test baru:** `AdminJargonTest::test_admin_surfaces_render_no_unexplained_technical_jargon`
menegaskan 12 frasa lama tidak muncul lagi di daftar maupun detail Pemeriksaan, dan
"tahap pemeriksaan" tampil.

## T5.4 - Audit keamanan UI

Diperiksa di browser (sesi QA T5.2, `APP_DEBUG=false`) dan di kode.

| Kontrol | Bukti |
| --- | --- |
| Satu form, satu CAPTCHA | `home` memuat satu `<form>` dengan `_token`, `captcha_answer`, dan `enctype="multipart/form-data"`; 15 kontrol, satu-satunya tanpa `label[for]` adalah honeypot `website` |
| Honeypot | `input[name=website]` ada dan disembunyikan; `AtomicCaptchaQuotaTest` menegaskan penolakan tetap terjadi |
| CSRF | `input[name=_token]` ada; `SubmissionTest`/`AtomicCaptchaQuotaTest` menegaskan token wajib |
| Kuota & throttle | `AtomicCaptchaQuotaTest` hijau pada suite penuh (1127 test); tidak ada perubahan pada limiter |
| CAPTCHA atomik | Tidak ada perubahan pada `CaptchaService`/reservasi; test atomik tetap hijau |
| Media/hasil bukan URL publik | `ResultEndpointAuthorizationTest` (owner/admin/capability tamu) dan `GuestSubmissionAccessTest` hijau; media dilayani lewat route ber-otorisasi, bukan `storage` publik |
| "Salin ringkasan" tanpa ID | `partials/result/actions.blade.php` hanya memuat label, kalimat penjelas, tanggal, dan disclaimer; `ResultSummaryPresentationTest` menegaskan URL hasil tidak ada di template ringkasan |
| Log audit tanpa payload | `FilamentAuditObserver` allowlist tidak berubah; `AdminReadOnlyResourcesTest`/`AdminSubmissionSecurityTest` menegaskan tidak ada `classifier_input`, hash tamu, atau kredensial di detail |
| Unggah CSV Data Kurasi hanya admin | `DatasetPolicy` (`viewAny/create/update/delete` = `is_admin`) dan `CurationCsvImportTest`/`DatasetCurationBoundaryTest` hijau |

**Tidak ditemukan regresi keamanan UI.** Tidak ada assertion keamanan yang
dilonggarkan pada tugas ini.

## Batas

- Audit istilah dijalankan lewat grep + pembacaan view, bukan tinjauan manual setiap
  halaman admin yang belum tersentuh Tahap 3/4.
- Pemeriksaan keamanan bersifat regresi (test + inspeksi DOM), bukan penetration test.
