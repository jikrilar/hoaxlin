# CHANGELOG — Revamp Frontend & Alur Data Kurasi

Ringkasan seluruh tahap `PLAN-frontend-revamp.md`, dari baseline `07d9f9f` sampai
HEAD tahap 5. Rincian bukti per tugas ada di direktori ini dan di bagian
"Catatan agent" setiap tugas pada plan.

## Tahap 0 — Persiapan (branch `docs/frontend-revamp-s0`)

- Baseline test & build direkam: [`baseline.md`](baseline.md) — 834 test Laravel lulus,
  Pint 308 file, 69 test frontend, BERT 161 lulus, RAG 44 + 26 lulus.
- Screenshot awal 60 berkas di [`before/`](before/), peta test sensitif-teks di
  [`text-coupled-tests.md`](text-coupled-tests.md).
- `AGENTS.md` dan README diselaraskan dengan plan (T0.4); indeks laporan dibuat (T0.5).

## Tahap 1 — Bahasa dan kejelasan (branch `feat/frontend-revamp-s1`)

- Glosarium tunggal `config/glossary.php` + komponen `x-ui.term` (T1.1); copy publik
  ditulis ulang dengan istilah Lampiran A (T1.2).
- Satu disclaimer per halaman, bukan 5–6 kali (T1.3); provenance internal pindah dari
  halaman hasil ke detail admin (T1.4).
- Layout bersama dirapikan, favicon SVG, landing lebih ringkas (T1.5); navigasi admin
  dikelompokkan dengan label Indonesia dan ikon unik (T1.6); istilah teknis admin
  diberi penjelasan dan "n/a" dihapus (T1.7).

## Tahap 2 — Desain publik (branch `feat/frontend-revamp-s2`)

- Skala tipografi editorial (Newsreader + Inter) dengan peran token (T2.1) dan skala
  gerak bertoken dengan penjaga `prefers-reduced-motion` (T2.2).
- Pustaka komponen (card, badge, tabs, stat, stepper) di [`components.md`](components.md) (T2.3);
  shell layout dengan lebar konten per jenis halaman (T2.4).
- Landing baru dengan satu form/ satu CAPTCHA (T2.5), stepper progres dari data backend
  (T2.6), halaman hasil dengan ringkasan dan salin ringkasan tanpa ID (T2.7), riwayat
  berbasis kartu (T2.8), statistik chart-first (T2.9), halaman cara kerja/tentang
  dengan glosarium (T2.10), auth/profil/error yang lebih ramah (T2.11).
- QA visual & aksesibilitas: 27 screenshot + audit keyboard/zoom/reduced-motion/kontras
  di [`after-s2/qa/`](after-s2/qa/) (T2.12).

## Tahap 3 — Panel admin (branch `feat/frontend-revamp-s3`)

- Token tipografi/gerak/permukaan diterapkan ke panel (T3.1); dashboard dibangun ulang
  dengan widget Perlu tindakan, KPI, grafik dan tabel pendamping (T3.2); tabel admin
  distandarkan (kolom default, badge, filter sticky, ekspor CSV) (T3.3).
- Aksi "Coba lagi" dari panel (T3.4); daftar pemeriksaan dipecah per tindakan dan
  detail dilengkapi (T3.5); layar duplikat Hasil Deteksi/Processing Events dihapus (T3.6);
  alur tinjau umpan balik (T3.7); layar versi model dipadatkan (T3.8); badge verifikasi
  email diperbaiki (T3.9); QA visual & aksesibilitas tahap 3 (T3.10).
- Bukti: [`after-s3/`](after-s3/).

## Tahap 4 — Umpan Balik → Data Kurasi → Latih Versi (branch `feat/frontend-revamp-s4`)

- **T4.1** Skema Data Kurasi: `origin`, `feedback_id`, `submission_id`, `content_hash`
  unik, `verified_at`; backfill chunked yang berhenti pada duplikat lama; scope
  `trainable()`/`needsVerification()`.
- **T4.2** Impor CSV massal dengan pratinjau/dry-run, dedup, batas config.
- **T4.3** Promosi satu umpan balik menjadi Data Kurasi dengan teks input classifier
  yang dapat diedit dan label eksplisit.
- **T4.4** Alur verifikasi: tab Perlu verifikasi/Terverifikasi/Semua, verifikasi massal,
  ubah label, strip kesiapan, peringatan ketidakseimbangan, detail asal data.
- **T4.5** "Latih Versi Baru" menjadi wizard 3 langkah; `CuratedDatasetExporter`
  (snapshot BOM+CRLF ber-checksum, divalidasi `BertCsvValidator`); migrasi provenance
  `dataset_source`/`dataset_checksum`/`label_counts`.
- **T4.6** Dokumentasi: PRD (C-04, 24.7, FR-33/34), README (alur 4 langkah), AGENTS §1/§4,
  dan bagian Kebijakan Privasi "Data kurasi untuk pelatihan" (disetujui pemilik, E-3).

## Tahap 5 — Verifikasi akhir (branch `feat/frontend-revamp-s4`)

- **T5.1** Regresi penuh: [`final.md`](final.md) — Laravel 1128 lulus (4 skip, 25 warning),
  Pint PASS 343 file, frontend 124 lulus, `npm run build` PASS, BERT 161 lulus,
  RAG 44 + 26 lulus, KB 61 dokumen, Compose PASS.
- **T5.2** QA lintas perangkat: [`after-final/`](after-final/) — 57 screenshot
  375/768/1280, keyboard, zoom 200%, reduced motion, struktur a11y, kontras token.
  Browser kedua tidak diuji (tidak tersedia).
- **T5.3/T5.4** Audit istilah & keamanan UI: [`term-audit-final.md`](term-audit-final.md) —
  jargon admin yang bocor ("pipeline", "classifier", "abstention", "inferensi") diganti
  istilah Lampiran A, dengan test regresi baru.
- **T5.5** Migrasi & rollback: seluruh migrasi naik/turun bersih di DB sementara, backfill
  `content_hash` diuji atas baris legacy dan aman diulang.
- **T5.6** Dokumen ini.

## Test yang diubah dan alasannya

| Test | Perubahan | Alasan |
| --- | --- | --- |
| `DocumentationWorkflowContractTest` | Urutan `<h2>` privasi + tanggal revisi; test baru untuk bagian kurasi | Copy kebijakan privasi memang diubah oleh T4.6 |
| `AdminReadOnlyResourcesTest` | Label "Record classifier…", "Cache …" → istilah baru | T5.3 mengganti jargon admin; assertion mengikuti teks baru, bukan dilonggarkan |
| `AdminSubmissionDetailTest` | Label cache dan konteks hasil | Sama, T5.3 |
| `AdminSubmissionSecurityTest` | Label konteks hasil | Sama, T5.3 |
| `AdminJargonTest` | Test baru: 12 frasa jargon tidak boleh muncul | Menegakkan audit T5.3 secara otomatis |
| `AdminDatasetsResourceTest` | Populasi daftar memakai tab "Semua" (T4.4) | Default tab kini menyembunyikan baris terverifikasi |
| `test_curation_action_is_not_rendered_until_stage_four` | Diganti test yang melarang jalur massal (T4.3) | Kontrak "belum ada" berakhir di tugas itu |

Tidak ada assertion keamanan yang dilonggarkan.

## Keputusan terbuka (Lampiran E)

| # | Status |
| --- | --- |
| E-1 | Nama pembuat di meta author/footer belum diputuskan; tidak diubah |
| E-2 | Hasil evaluasi eksternal tidak ditampilkan di dashboard |
| E-3 | **Disetujui pemilik 2026-11-28.** Teks Kebijakan Privasi (T4.6) final; tombol T4.3 boleh aktif di produksi |
| E-4 | Tidak ada tautan eksternal di "Langkah selanjutnya" |
| E-5 | 50 baris/kelas dan 70:30 tetap placeholder |
| E-6 | Backfill berhenti dan melaporkan bila menemukan duplikat lama |
| E-7 | Hanya peringatan teks soal external challenge |
| E-8 | Favicon SVG sederhana evergreen |

## Langkah rilis yang disarankan

1. E-3 sudah disetujui pemilik (2026-11-28); tombol promosi umpan balik boleh aktif
   setelah migrasi dan rebuild aset selesai.
2. Jalankan `php artisan migrate --force` pada DB produksi; migrasi additive dan
   reversible. Bila backfill `content_hash` menemukan duplikat lama, migrasi berhenti
   dan melaporkan — tinjau manual, jangan hapus otomatis.
3. Seed baris baseline `v1.0.0` bila belum ada: `php artisan db:seed --class=ModelVersionSeeder --force`.
4. Rebuild image (aset Vite berubah) dan pastikan `public/build` baru ikut terpakai.
5. Tidak ada perubahan pada `bert-service`, threshold, kalibrasi, atau model aktif.
   Tidak ada training yang dijalankan.

## Batas

- Browser kedua (Firefox/WebKit) tidak diuji; hanya Chromium tersedia.
- Verifikasi runtime nyata dengan MySQL/Redis/BERT/RAG berjalan bersama tidak
  dijalankan; suite memakai SQLite in-memory dan layanan Python terisolasi.
- Pembaca layar diuji lewat struktur DOM, bukan NVDA/JAWS/VoiceOver.
- Tidak ada push/merge/deploy pada tahap 5.
