# PLAN — Revamp Frontend & Alur Data Kurasi Hoaxlin

> **Dokumen ini adalah acuan eksekusi untuk AI agent.** Kerjakan berurutan: Tahap 0 → 1 → 2 → 3 → 4 → 5.
> Simpan di root repo sebagai `PLAN-frontend-revamp.md`. Centang `- [ ]` → `- [x]` saat tugas selesai dan terverifikasi.
> Dasar dokumen: audit statis kode (Blade, CSS, JS, Filament) pada commit `07d9f9f`. Aplikasi **belum dijalankan** saat audit, jadi
> item bertanda **⚠ VERIFIKASI** adalah asumsi yang harus dicek di kode/runtime sebelum dikerjakan.

---

## 0. Cara memakai dokumen ini

### 0.1 Aturan eksekusi
1. Baca `AGENTS.md`, `README.md`, `PRD.md` lebih dulu. Jika ada konflik, `AGENTS.md` menang, **kecuali** untuk hal yang secara eksplisit diubah oleh Tahap 0.4 dokumen ini.
2. Mulai tiap sesi dengan `git status`, `git branch`, `git worktree list`. Pertahankan perubahan pengguna.
3. Bekerja di branch sesuai tahap berikut. **Jangan push, merge, atau deploy tanpa instruksi pemilik.** Jangan reset/rebase/force-push/`git clean`.

   | Tahap | Branch | Dibuat dari |
   |---|---|---|
   | 0 | `docs/frontend-revamp-s0` | `main` |
   | 1 | `feat/frontend-revamp-s1` | `main` setelah S0 ter-merge |
   | 2 | `feat/frontend-revamp-s2` | `main` setelah S1 |
   | 3 | `feat/frontend-revamp-s3` | `main` setelah S2 |
   | 4 | `feat/frontend-revamp-s4` | `main` setelah S3 |
   | 5 | `chore/frontend-revamp-s5` | `main` setelah S4 |

4. **Satu tugas = satu commit** (bila tugas besar, pecah per sub-langkah). Ikuti gaya pesan commit yang sudah ada di `git log`. Periksa staged diff dan `git diff --check` sebelum commit. Jangan stage hasil test/generated build.
5. Untuk perubahan perilaku: tulis atau sesuaikan test lebih dulu, lihat gagal, baru implementasi. **Dilarang melonggarkan assertion keamanan** agar test hijau. Test yang meng-assert *teks tampilan* boleh diperbarui secara sengaja bila teksnya memang diubah oleh plan ini; catat di pesan commit.
6. Jalankan pemeriksaan sesuai tabel `AGENTS.md` §6 (Laravel/Pint, Frontend `node --test`, `npm run build`, dst.). Untuk PHP tanpa dependency host pakai target Docker `test`.
7. Jangan menjalankan: wipe DB, `migrate:fresh`, seeder demo, bootstrap `scripts/docker-setup.*` untuk sekadar mengecek UI, atau **training model sungguhan**. Untuk memeriksa UI gunakan env sementara terpisah.
8. Jika asumsi bertanda ⚠ VERIFIKASI ternyata salah, **hentikan tugas itu**, catat temuan di bagian "Catatan agent" tugas tersebut, dan lanjut ke tugas berikutnya yang tidak bergantung padanya.
9. Jika menemukan keputusan yang hanya bisa dijawab pemilik (lihat Lampiran E), jangan menebak: pakai default yang tertulis, tandai, lanjutkan.

### 0.2 Definition of Done (berlaku untuk setiap tugas)
- [ ] Perilaku sesuai kriteria penerimaan tugas.
- [ ] Test terkait hijau; test baru ditambahkan untuk perilaku baru. Skip/warning dilaporkan apa adanya.
- [ ] Pint lulus pada PHP yang berubah; `npm run build` lulus bila CSS/JS/Blade berubah.
- [ ] UI diperiksa pada **375px, 768px, 1280px**; tidak ada scroll horizontal halaman; target sentuh ≥ 44px; fokus keyboard terlihat; kontras WCAG AA.
- [ ] Tidak ada teks istilah teknis terlarang (Lampiran A) di view publik tanpa penjelasan.
- [ ] Tidak ada rahasia/`.env`/token/path privat pada kode, log, atau commit.

### 0.3 Ukuran tugas
`S` ≤ 0,5 hari · `M` ≈ 1–2 hari · `L` ≥ 3 hari (pecah bila bisa).

### 0.4 Tugas AGENTS.md (dikerjakan di Tahap 0, lihat T0.4)
Plan ini adalah **instruksi eksplisit** dari pemilik untuk: (a) mengubah UI publik dan panel admin, (b) mengubah tipografi, animasi, dan gaya komponen,
(c) mengembangkan alur Data Kurasi → pelatihan versi model. Plan ini **bukan** instruksi untuk menjalankan training, mengubah threshold/tokenizer/
preprocessing/bobot, mengganti model aktif, atau menimpa baseline `indobert-hoax v1.0.0`.

---

## 1. Konteks dan keputusan final

### 1.1 Masalah yang diselesaikan (hasil audit)
1. Layout dan komponen belum rapi/clean; disclaimer yang sama diulang 5–6× per halaman.
2. Landing page langsung berupa formulir tanpa penjelasan produk, contoh hasil, atau FAQ.
3. Dashboard admin hanya punya 1 grafik; sisanya daftar teks dan tabel.
4. Istilah teknis (abstention, classifier, retrieval, RAG, provenance, inferensi, hot-swap, F1, baseline, …) tampil tanpa penjelasan.
5. Fitur Katalog Dataset berdiri sendiri (tidak terhubung ke fitur lain).
6. Alur kerja admin terfragmentasi (9 menu, 5 ikon sama, 3 resource read-only yang saling duplikat, retry hanya via artisan).
7. Fitur esensial belum ada; fitur kurang berguna menyita ruang.

### 1.2 Keputusan pemilik (final, jangan diubah agent)
| # | Keputusan |
|---|---|
| D1 | **Tabel/Resource `datasets` dipertahankan** dan dihubungkan ke alur pelatihan (Opsi A, Tahap 4). Nama menu menjadi **"Data Kurasi"**. |
| D2 | **Fitur pelatihan versi model dipertahankan** (permintaan klien). Roadmap/PRD boleh diubah. |
| D3 | **Palet warna tetap** (ivory `#F7F6F2`, evergreen `#235C50`, token di `resources/css/design-tokens.css`). Mode **light-only** tetap. |
| D4 | **Tipografi, animasi, dan gaya komponen boleh diubah.** |
| D5 | Stack tetap Laravel 12 + Blade + Livewire 4 + Tailwind 4 + Vite + Filament 5. Bukan SPA/React. Jangan upgrade dependency di luar kebutuhan tugas. |

### 1.3 Fakta yang sudah diverifikasi di kode (rujukan agent)
- **Threshold abstention rilis = `0.99`** (README baris "Policy BERT", `.env.example`, `docker-compose.yml`). Nilai default `0.65` di `config/services.php` hanya fallback legacy. **Jangan hardcode angka ini di UI**; baca dari `BertRuntimeMetadata` (`app/Services/Bert/BertRuntimeMetadata.php`).
- Akibat threshold 0,99: hasil berlabel `valid`/`hoax` selalu berskor ≥ 99%. **Jangan membuat pita "Rendah/Sedang/Tinggi" untuk skor** — tidak informatif dan menyesatkan. Tampilkan skor apa adanya + penjelasan.
- Pelatihan memakai **file CSV** di disk `datasets` (`config/filesystems.php`, root `storage/app/datasets`, volume Docker `training_datasets`, di-mount read-only ke BERT). Tabel `datasets` (Katalog) **tidak dibaca** oleh pelatihan saat ini. Nama sama, dua hal berbeda — hindari kebingungan di kode dan UI baru.
- `BertCsvValidator` (`app/Services/Bert/BertCsvValidator.php`): header wajib `text,label`; alias label dikenali; label `meragukan` **ditolak** untuk pelatihan.
- `BertTrainingService` membaca `ModelVersion->dataset_path` dari disk `datasets` lalu meng-attach sebagai `csv_file` ke layanan BERT. `StartBertTrainingJob` dipanggil dari `CreateModelVersion::afterCreate()`.
- Retry submission gagal saat ini hanya lewat artisan: `submissions:recover {--id=} {--days=7} {--dry-run}` dan `submissions:recover-stale`.
- Data biaya OpenAI tersedia: tabel `openai_usage_periods(period, spent_microusd, reserved_microusd)` dan `openai_usage_reservations`; service `app/Services/OpenAI/OpenAiQuota.php`, `OpenAiUsageLedger.php`.
- `Feedback` fillable: `submission_id, user_id, is_correct, comment`. `Dataset` fillable: `text, label, source, verified_by`.
- Konsumen tabel `datasets` di luar resource-nya: `User::verifiedDatasets()` + aturan larangan demote admin (`app/Models/User.php`), `FilamentAuditObserver`, `MonitoringPresentation` (`dataset_updated`, target `datasets`), `DatasetSeeder`, `AdminLogSeeder` (`firstOrFail()` ke baris `TurnBackHoax.id`), 2 file test.
- Inkonsistensi: `partials/head.blade.php` meta author = "Muhamad Jikril Aryanda"; footer mencantumkan nama lain. Lihat Lampiran E.

---

## 2. Guardrail (tidak boleh dilanggar di tahap mana pun)

**Model & data**
- Jangan ubah classifier, threshold, tokenizer, preprocessing, bobot, kalibrasi. Jangan jalankan training sungguhan. Baseline `v1.0.0` tidak boleh ditimpa.
- RAG tidak mengubah label/confidence. Similarity ≠ kebenaran ≠ confidence BERT.
- Jangan klaim kenaikan akurasi. Metrik internal ≠ akurasi produk. Jangan mengarang evidence/URL/kutipan/penjelasan.
- Jangan menimpa manifest, laporan evaluasi, prediction CSV, snapshot lama. KB v1.1.1 (61 dokumen) tetap baseline runtime.
- Data submission/feedback **tidak otomatis** menjadi data latih. Hanya lewat aksi admin eksplisit (Tahap 4).

**Kontrak produk**
- Label domain tetap `valid`, `hoax`, `meragukan`. String kanonik di `DetectionPresentation::label()` **tidak diganti**; boleh **ditambah** kalimat penjelas sederhana di bawahnya. Untuk `meragukan`, kalimat "Informasi belum terverifikasi oleh sumber terpercaya" tetap dipakai dan bukan bukti benar/palsu.
- Guest hanya teks; login: `text,image,video,video_url,url`. Nama field tetap `input_type`, `raw_input`, `source_url`, `media_file`, `captcha_answer`, `website` (honeypot).
- Pertahankan CSRF, multipart, honeypot, CAPTCHA atomik, kuota/throttle, SSRF, escaping Blade, state machine, idempotency, final-only completed rendering.
- Hasil/status/PDF/media tetap butuh ownership/admin/capability tamu (`SubmissionAccess`). **Tidak boleh ada tautan berbagi publik**; "Salin ringkasan" hanya menyalin teks ke clipboard.
- Media privat: tidak ada URL publik/symlink storage untuk submission.
- Audit log: allowlist/redaksi sebelum persistence; jangan menyalin hash/token/free text/path privat ke log.
- Progress dari backend, bukan persen/countdown palsu.

**UI**
- Palet tetap; light-only. Tanpa gradient dekoratif, glow, glass. Tanpa `overflow: hidden` global untuk menutup masalah layout.
- Jangan memuat Alpine dua kali. JS publik mengikuti pola modul idempoten di `resources/js/core/{scope,lifecycle}.js` dan `resources/js/pages|components`.
- Jangan mengedit aset vendor `public/{css,js,fonts}/filament/`. Kustomisasi admin lewat `resources/css/filament/admin/theme.css` dan extension point Filament 5.
- Font baru hanya boleh bila lisensinya mengizinkan self-host dan file disertakan di `resources/css/fonts/`. Default: tetap Newsreader + Inter, ubah skala/bobot/ritme.
- Aksesibilitas wajib: label & hint di semua field, error terhubung `aria-describedby`, `prefers-reduced-motion`, kontras AA, navigasi keyboard.

---

## TAHAP 0 — Persiapan dan baseline

**Tujuan:** kondisi awal terukur, aturan agent selaras dengan plan, tidak ada kejutan di tahap berikutnya.

- [x] **T0.1 (S) Baseline test & build.** Jalankan seluruh pemeriksaan `AGENTS.md` §6 (Laravel via Docker target `test`, Pint, Python service tests, `tests/rag`, `node --test tests/Frontend/*.test.mjs`, `npm run build`). Simpan hasil di `reports/frontend-revamp/baseline.md` (jangan menimpa `reports/` lama). Catat test yang sudah gagal/skip sebelum perubahan.
- [x] **T0.2 (S) Screenshot baseline.** Dengan Playwright (sudah tersedia di lingkungan), tangkap halaman: `/`, `/cara-kerja`, `/tentang`, `/statistik`, `/login`, `/register`, hasil (selesai, gagal, meragukan), `/riwayat`, `/profil`, dan admin (dashboard + tiap resource) pada 375/768/1280px ke `reports/frontend-revamp/before/`. Gunakan data fixture/factory pada env sementara, **bukan** data pengguna nyata.
- [x] **T0.3 (S) Peta test sensitif-teks.** `grep` test yang meng-assert teks UI (`assertSee`, `assertSeeText`, selector `data-*`). Buat daftar di `reports/frontend-revamp/text-coupled-tests.md` agar perubahan copy di Tahap 1–3 tidak mengejutkan. Minimal tinjau: `AdminDatasetsResourceTest`, `DatasetCurationBoundaryTest`, `FilamentAuditObserverTest`, `AdminMonitoringResourcesTest`, `ResultEvidencePresentationTest`, `GroundedExplanationTest`, `ExplanationDegradationTest`, `ModelStatisticsClaimsTest`, `MonthlyStatisticsBoundaryTest`, `SubmissionTest`, `SubmissionProgressTest`, `CsvExportTest`, `TranslationProvenanceExportTest`, `DocumentationWorkflowContractTest`, `tests/Unit/SubmissionFormPresentationTest.php`, `tests/Frontend/*`.
- [x] **T0.4 (S) Sesuaikan dokumen acuan agent.**
  - `AGENTS.md` §1: tambahkan bahwa `PLAN-frontend-revamp.md` adalah instruksi eksplisit untuk perubahan UI dan alur Data Kurasi→pelatihan, dengan batasan 0.4 di atas tetap berlaku (tidak menjalankan training, tidak mengubah model aktif/threshold).
  - `AGENTS.md` §7: perbarui guardrail UI — palet tetap; tipografi/animasi/gaya komponen boleh disesuaikan sesuai tahap 2; larangan gradient/glow/glass tetap.
  - Tambahkan rujukan ke plan ini di `README.md` (bagian roadmap) dan **jangan** menghapus catatan "ditunda" lain.
  - Perubahan hanya pada dokumen; `DocumentationWorkflowContractTest` harus tetap hijau.
- [x] **T0.5 (S) Struktur kerja.** Buat branch `feat/frontend-revamp-s1`. Buat `reports/frontend-revamp/` dengan `README.md` pendek berisi tautan ke baseline & screenshot.

**Selesai Tahap 0 bila:** baseline terekam, daftar test sensitif-teks ada, AGENTS.md selaras, branch siap.

---

## TAHAP 1 — Bahasa, kejelasan, dan kebersihan

**Tujuan:** semua istilah teknis dijelaskan atau diganti; disclaimer tidak berulang; navigasi dan fitur sampah dirapikan. Belum ada redesain visual besar (itu Tahap 2).

### T1.1 (M) Komponen glosarium/tooltip
- [x] Buat sumber istilah tunggal: `lang/id/glossary.php` (⚠ VERIFIKASI struktur lokalisasi yang dipakai repo; jika tidak ada `lang/`, pakai `config/glossary.php`). Isi dari **Lampiran A** (key, label publik, penjelasan singkat ≤ 160 karakter).
- [x] Komponen Blade `resources/views/components/ui/term.blade.php`: `<x-ui.term key="confidence">skor keyakinan</x-ui.term>`. Render `<button type="button">` dengan popover aksesibel (`aria-expanded`, `aria-describedby`, tutup dengan Esc/klik luar/blur, dapat dipakai di sentuh, tidak hanya hover).
- [x] Modul JS `resources/js/components/term.js` mengikuti pola `defineModule`; init idempoten; **tanpa Alpine**. Tanpa JS: penjelasan tampil sebagai teks `title`/disclosure sehingga tetap terbaca.
- [x] Test: `tests/Frontend/term.test.mjs` (buka/tutup, Esc, fokus kembali ke pemicu), test Blade render untuk key tak dikenal (fallback aman, tidak error).
- [x] **Aturan pemakaian istilah (wajib untuk T1.2 dan seterusnya):**
  1. Jelaskan sebuah istilah **hanya pada kemunculan pertama di satu halaman**; kemunculan berikutnya teks biasa.
  2. Maksimal **2 istilah berpenjelasan per paragraf**.
  3. Jangan menaruh **dua istilah berurutan** tanpa kata penghubung.
  4. Jangan membungkus kata yang sudah dijelaskan di kalimat itu sendiri (termasuk judul `h3/dt` yang langsung diikuti penjelasan sejenis).
- **Penerimaan:** komponen dapat dipakai di view publik; key tak dikenal tidak membuat halaman gagal; komponen tetap **inline** (tidak menambah tinggi baris), hanya satu penanda visual, dan tidak menyisipkan spasi sebelum tanda baca.

### T1.2 (M) Tulis ulang copy halaman publik
Gunakan **Lampiran A** sebagai satu-satunya kamus. Prinsip: kalimat pendek, sudut pandang pengguna, kata kerja aktif, satu ide per paragraf, istilah teknis → bahasa awam + `x-ui.term`.
- [x] `welcome.blade.php` + `partials/submission/*` (copy form, hint, error).
- [x] `hasil.blade.php`, `partials/result/*`, `components/results/*` (lihat juga T2.7).
- [x] `livewire/submission-progress.blade.php` + `app/Enums/ProcessingStage.php` (label tahap yang ramah; ⚠ VERIFIKASI tempat label didefinisikan).
- [x] `riwayat.blade.php`, `statistik.blade.php`, `cara-kerja.blade.php`, `tentang.blade.php`, `kebijakan-privasi.blade.php`, `profile.blade.php`, `auth/*`, `errors/*`.
- [x] Ganti kata "submission" di UI publik dengan "pemeriksaan"; "Tamu"/"Pengguna" konsisten.
- **Penerimaan:** `grep -riE` daftar istilah terlarang (Lampiran A, kolom "Dilarang di UI publik") pada `resources/views` (kecuali `filament/`) tidak menemukan kemunculan tanpa `x-ui.term`/penjelasan. Test sensitif-teks diperbarui. Terapkan juga **Aturan pemakaian istilah** dari T1.1 (kemunculan pertama saja, maksimal 2 per paragraf, tanpa istilah berurutan).

### T1.3 (M) Konsolidasi disclaimer
- [x] Buat `components/ui/disclaimer.blade.php` dengan 2 varian: `compact` (1 kalimat) dan `full` (paragraf + tautan "Cara membaca hasil").
- [x] Tetapkan aturan: **maksimal 1 disclaimer per halaman** (varian `compact` di dekat hasil/ringkasan; `full` hanya di halaman Cara kerja/Tentang). Hapus pengulangan di footer dan catatan `hl-*-note` yang duplikat.
- [x] Kalimat inti yang **wajib tetap ada** di tempat yang relevan: hasil adalah prediksi model, bukan verifikasi kebenaran; label meragukan bukan bukti benar/palsu; skor bukan persentase kebenaran.
- **Penerimaan:** tidak ada halaman publik dengan >1 disclaimer sejenis; `ModelStatisticsClaimsTest` & test klaim tetap hijau (atau diperbarui dengan alasan).

### T1.4 (M) Detail teknis hasil: sederhanakan
- [x] Di halaman hasil publik, tampilkan hanya yang berguna bagi pengguna: input asli, bahasa terdeteksi, apakah diterjemahkan (+ teks terjemahan), teks hasil ekstraksi.
- [x] Pindahkan ke **admin** (detail Submission, T3.5): provider/model terjemahan, cache terjemahan/classifier/penjelasan, versi classifier, model penjelasan, waktu inferensi, versi pipeline, timestamp selesai. **Data tetap disimpan dan tetap ada di ekspor CSV**; hanya presentasi publik yang berubah (`TranslationProvenanceExportTest`, `CsvExportTest` harus tetap hijau).
- **Penerimaan:** halaman hasil publik tidak lagi menampilkan field internal; admin tetap dapat melihatnya (setelah T3.5).

### T1.5 (S) Kebersihan layout bersama
- [x] Tambahkan **Statistik** ke `partials/navigation.blade.php`; urutan: Periksa · Cara kerja · Statistik · Tentang; konsisten desktop & mobile (menu mobile aksesibel).
- [x] Ganti favicon emoji (`partials/head.blade.php`) dengan file SVG di `public/` (wordmark/ikon sederhana, warna evergreen).
- [x] Seragamkan meta author/footer sesuai **Lampiran E-1** (default: tunggu jawaban pemilik; jangan ubah nama sendiri).
- [x] Hapus tombol "Unduh seluruh riwayat CSV" dari halaman hasil (`partials/result/actions.blade.php`); tombol itu hanya di Riwayat.
- [x] Hapus blok "Informasi model dan evaluasi" dari landing dan hentikan komputasinya di `HomeController` (hapus `BertRuntimeMetadata->fetch()` dan `latencyStats()` bila tidak lagi dipakai; sesuaikan `tests/Unit/SubmissionFormPresentationTest.php` dan test terkait). Informasi model pindah ke Statistik sebagai disclosure "Tentang model" (T2.9).
- **Penerimaan:** landing tidak lagi memanggil runtime BERT; test hijau.

### T1.6 (M) Navigasi & label panel admin
- [x] Di `AdminPanelProvider` definisikan grup navigasi: **Operasional** (Dashboard, Pemeriksaan, Umpan Balik), **Model AI** (Versi Model, Data Kurasi), **Pengguna & Keamanan** (Pengguna, Log Admin). Resource **Hasil Deteksi** dan **Processing Events** disembunyikan dari navigasi (`shouldRegisterNavigation(): false`) — dihapus permanen di T3.6 setelah datanya pindah.
- [x] Label Indonesia konsisten: "Submission"→"Pemeriksaan", "Feedback"→"Umpan Balik", "Admin Logs"→"Log Admin", "Katalog Dataset"→"Data Kurasi", "Versi Model BERT"→"Versi Model". Ikon **unik per menu** (Heroicon relevan).
- [x] Urutan: gunakan `navigationSort` eksplisit.
- **Penerimaan:** 7 item navigasi tampil dalam 3 grup; test admin (`AdminMonitoringResourcesTest`, dsb.) diperbarui.

### T1.7 (M) Istilah teknis di admin
- [x] Tambahkan penjelasan singkat (hint icon + tooltip Filament; ⚠ VERIFIKASI API Filament 5: `hintIcon`, `hintIconTooltip`, `helperText`, `Tooltip` pada kolom/ stat) untuk: Threshold abstention, F1-score, Baseline, Perbandingan vs baseline, Hot-swap/Aktifkan model, Incremental fine-tuning, Status inferensi aktif, Failed jobs, Tahap pipeline, Percobaan, Kode kendala, "n/a".
- [x] Ganti "n/a" dengan "Belum tersedia"; "Entri failed jobs" → "Tugas latar belakang gagal".
- [x] Perbaiki kolom "Verifikasi email" di tabel Pengguna (saat ini teks tetap "Terverifikasi"): tampilkan badge `Terverifikasi` (dengan tanggal pada tooltip) vs `Belum`.
- [x] Salin teks `TRAINING_NOTICE`, `CURATION_NOTICE`, dsb. ke bahasa awam (tetap akurat bahwa pelatihan tidak otomatis mengganti model aktif).
- **Penerimaan:** tidak ada istilah di Lampiran A (kolom admin) tanpa penjelasan di UI admin.

**Selesai Tahap 1 bila:** semua T1.x centang; grep istilah lolos; test + build hijau; screenshot "after-s1" disimpan.

---

## TAHAP 2 — Sistem desain dan halaman publik

**Tujuan:** tampilan rapi, konsisten, informatif, dan ramah pengguna umum. Palet tetap.

### T2.1 (M) Tipografi dan ritme
- [x] Definisikan ulang skala di `resources/css/design-tokens.css`: ukuran, line-height, bobot, tracking untuk `display`, `h1–h4`, `lead`, `body`, `small`, `meta`; ukuran dasar ≥ 16px; panjang baris baca 60–75 karakter (`--ds-reading-measure`).
- [x] Pertahankan pasangan Newsreader (judul editorial) + Inter (UI). Ubah **peran**-nya bila perlu (mis. judul hero & judul bagian = Newsreader; label, tombol, tabel = Inter). Tidak menambah font baru kecuali sesuai guardrail.
- [x] Skala spasi vertikal konsisten antar bagian (token `--ds-space-*`); hapus nilai ad-hoc di CSS halaman.
- **Bukti:** `tests/Frontend/typography.test.mjs` (8 test), screenshots 375/768/1280 di `reports/frontend-revamp/after-s2/`.
- **Penerimaan:** satu skala tipografi dipakai semua halaman; tidak ada ukuran font hard-coded di `result.css/history.css/statistics.css/information.css` yang menyimpang.

### T2.2 (S) Gerak (motion)
- [x] Tambahkan token: `--ds-motion-fast: 120ms`, `--ds-motion-base: 200ms`, `--ds-motion-slow: 320ms`, `--ds-ease-standard`, `--ds-ease-emphasis`.
- [x] Terapkan: hover/focus tombol & kartu, buka/tutup disclosure/FAQ, pergantian tab input, kemunculan hasil (fade+translateY ≤ 8px), transisi bar progres/stepper, toast/flash masuk-keluar.
- [x] **Wajib** `@media (prefers-reduced-motion: reduce)` mematikan/mengurangi semua gerak non-esensial. Tidak ada animasi berulang tanpa henti selain indikator "sedang memproses".
- **Bukti:** `tests/Frontend/motion.test.mjs` (8 test) dan `reports/frontend-revamp/after-s2/motion-verification.md` (nilai computed style mode normal dan reduced).
- **Penerimaan:** tidak ada animasi yang mengganggu keterbacaan; reduced-motion diuji.

### T2.3 (L) Pustaka komponen
Bangun/rapikan di `resources/views/components/ui/` + `resources/css/components.css` (pecah file bila terlalu besar):
- [x] `button` (primary/secondary/tertiary/danger, ukuran, state loading & disabled), `link`.
- [x] `field`, `forms/input|select|password|upload-field`: ukuran, state error/hint konsisten.
- [x] **`card`** (baru): header, body, footer, varian `interactive`.
- [x] **`badge`** (baru): tone `neutral|success|danger|warning|info`; dipakai untuk label prediksi (valid/hoax/meragukan) dengan **ikon + teks** (bukan warna saja).
- [x] **`tabs`** (baru, aksesibel: `role=tablist/tab/tabpanel`, panah kiri/kanan, Home/End). Ganti pola "tab = tautan #anchor" pada `partials/submission/input-types.blade.php` (T2.5).
- [x] **`stat`** (baru): angka + label + `x-ui.term` + deskripsi.
- [x] **`stepper`** (baru): daftar langkah bernomor, status `done|current|todo|error`.
- [x] `alert`, `disclosure`, `empty-state`, `pagination` disesuaikan gaya baru.
- [x] Halaman katalog internal opsional `/_ui` **jangan** dibuat di produksi; dokumentasikan komponen di `reports/frontend-revamp/components.md` dengan contoh pemakaian.
- **Bukti:** `tests/Unit/UiComponentsTest.php` (render tiap komponen + kontrak gagal-tertutup), `tests/Frontend/tabs.test.mjs` (keyboard: klik, `←`/`→` berputar, `Home`/`End`, `Space`, roving tabindex, dispose), `tests/Frontend/components-style.test.mjs` (satu blok gaya per komponen, tanpa restyle tombol per halaman), katalog `reports/frontend-revamp/components.md`.
- **Catatan migrasi:** pola tab masih `#anchor` di `partials/submission/input-types.blade.php`; penggantian ke `x-ui.tabs` milik T2.5 (form tunggal + `?tab=`), sehingga komponen tersedia tanpa memaksa perubahan kontrak backend sekarang.
- **Penerimaan:** komponen baru punya test render + test keyboard (untuk tabs); tidak ada duplikasi gaya tombol/kartu antar halaman.

### T2.4 (M) Layout bersama
- [x] `layouts/app.blade.php`, `partials/navigation|footer|flash`: header sticky sederhana, navigasi mobile (menu tombol aksesibel), footer ringkas (tautan + kredit sesuai E-1), flash dengan tombol tutup.
- [x] `container-app` & grid: lebar konten per jenis halaman (form sempit, bacaan sedang, statistik lebar).
- **Bukti:** `tests/Unit/PublicNavigationTest.php` (header sticky-ready, tombol Menu aksesibel, flash tutup opsional, satu shell), `tests/Frontend/layout.test.mjs` (token lebar per jenis halaman, header fixed hanya saat ready, tanpa lebar literal), `reports/frontend-revamp/after-s2/components/layout-verification.md`.
- **Catatan:** shell auth tidak memakai nav publik (disengaja); kredit footer tetap TODO(E-1) sesuai keputusan plan.
- **Penerimaan:** nav konsisten di semua halaman publik & auth; skip-link tetap ada.

### T2.5 (L) Landing page + form pemeriksaan
**Struktur landing (urut, dari atas):**
1. **Hero:** judul manfaat (mis. "Periksa informasi sebelum Anda membagikannya"), 1 kalimat penjelas, tombol utama "Mulai periksa" (scroll ke form), 1 kalimat batasan ("Hasil berupa prediksi, bukan keputusan akhir").
2. **Form pemeriksaan** (kartu) — lihat di bawah.
3. **Cara kerja singkat:** 3 langkah (Kirim → Analisis → Baca hasil) dengan `stepper`/kartu.
4. **Contoh tampilan hasil:** kartu ilustratif statis **berlabel jelas "Contoh tampilan, bukan hasil nyata"**, dengan teks fiktif netral. **Jangan** memakai URL, kutipan, atau sumber nyata (guardrail "jangan mengarang evidence").
5. **Jenis input yang didukung:** kartu Teks / Tautan artikel / Gambar / Video; untuk tamu, jenis selain Teks tampil **terkunci** dengan ajakan "Masuk untuk memakai".
6. **Apa arti hasilnya:** 3 kartu (Valid / Hoaks / Belum terverifikasi) memakai `badge` + kalimat penjelas.
7. **FAQ** (disclosure): data saya aman? berapa lama hasil tersimpan? kenapa hasil "belum terverifikasi"? bisa salah? bahasa apa yang didukung? Jawaban harus konsisten dengan README/Kebijakan Privasi dan retensi media nyata (⚠ VERIFIKASI angka retensi dari config `media:prune`).
8. **Batasan & privasi:** ringkas + tautan Kebijakan Privasi.

**Form (kontrak backend tidak berubah):**
- [x] Ubah dari 4 form terpisah (masing-masing dengan CAPTCHA) menjadi **satu form** dengan `tabs` jenis input dan **satu CAPTCHA**. `input_type` dikirim sesuai tab aktif; kontrol pada panel tidak aktif **di-`disabled`** oleh JS (agar tidak ikut terkirim dan tidak memblokir validasi `required`). Pertahankan nama field, honeypot, CSRF, `enctype="multipart/form-data"`, dan preservasi input saat error (`old()`).
- [x] Tanpa JS (progressive enhancement): tampilkan hanya panel Teks (tamu) atau panel terpilih via `?tab=`; pastikan form tetap dapat dikirim.
- [x] Hitung karakter live, preview URL, preview gambar, validasi ukuran/durasi sisi klien (tetap divalidasi ulang server) — pertahankan perilaku yang sudah ada di `resources/js/pages/submission-form.js` & `submission-media.js`, sesuaikan selector.
- [x] Hint batas (ukuran/durasi/format) berasal dari `SubmissionFormOptions` seperti sekarang; **jangan hard-code angka**.
- [x] Pesan error: ringkasan di atas form dengan tautan ke field (sudah ada) tetap; perjelas bahasa.
- [x] CAPTCHA: tetap soal atomik yang sama (backend tak berubah); tampilkan sekali di bawah panel, label jelas ("Jawab soal singkat ini agar kami tahu Anda bukan robot").
- **Pengujian wajib hijau tanpa melonggarkan assertion:** `SubmissionTest`, `AtomicCaptchaQuotaTest`, `VideoMediaContractTest`, `ExternalUrlSecurityTest`, `tests/Frontend/submission-form.test.mjs`, `submission-media.test.mjs`. Tambahkan test: submit tiap jenis input dari form tunggal; panel tidak aktif tidak ikut terkirim; error mempertahankan tab & input.
- **Bukti:** `SubmissionTest` (satu form/ satu CAPTCHA/ satu honeypot, 5 tab untuk pengguna login, fieldset non-aktif `disabled`, `?tab=` dan `old()` memilih panel), `SubmissionFormPresentationTest`, `GuestSubmissionAccessTest`, `tabs.test.mjs` (+`tabchange`), `submission-media.test.mjs` (sinkronisasi panel), `reports/frontend-revamp/after-s2/t25/`.
- **Catatan:** panel Teks selalu menjadi panel pertama terpilih untuk tamu; `enctype="multipart/form-data"` tunggal dipakai semua tab sehingga unggahan tidak butuh form kedua.
- **Penerimaan:** pengunjung memahami apa itu Hoaxlin dalam ±10 detik tanpa membuka halaman lain; satu CAPTCHA per kirim.

### T2.6 (M) Halaman progres
- [x] `livewire/submission-progress.blade.php`: tampilkan `stepper` tahap (Ekstraksi → Terjemahan bila perlu → Analisis → Rujukan → Penjelasan) dengan status tiap tahap dari data backend (`ProcessingStage`). Pertahankan: polling `wire:poll.2s.visible`, `aria-live`, **tanpa persen/ETA palsu**; bila indikator persen tetap dipakai, pertahankan teks bahwa itu mengikuti tahap tercatat.
- [x] Status gagal: pesan ramah + tombol "Periksa informasi baru"; tombol "Muat ulang status" dijadikan tertiary (polling sudah otomatis).
- **Bukti:** `SubmissionProgressTest` (5 langkah, status dari `ProcessingStage::stepStates`, `aria-current`, gagal→`error` tanpa meter), `progress.test.mjs` (stepper diperbarui dari payload fallback), `reports/frontend-revamp/after-s2/t26/`.
- **Catatan:** persen indikator dipertahankan dengan teks "mengikuti tahap yang tercatat"; stepper menggambarkan tahap, bukan waktu.
- **Penerimaan:** `SubmissionProgressTest`, `PublicPipelineErrorTest`, `tests/Frontend/progress.test.mjs` hijau.

### T2.7 (L) Halaman hasil
**Urutan bagian:**
1. **Ringkasan:** `badge` label kanonik + 1 kalimat penjelas sederhana per label (kalimat tambahan, string kanonik tetap):
   - `valid`: "Pola teks ini mirip dengan informasi yang valid. Ini belum menjamin isinya benar — tetap cek sumbernya."
   - `hoax`: "Pola teks ini mirip dengan hoaks. Cek di sumber terpercaya sebelum membagikannya."
   - `meragukan`: "Model belum cukup yakin. Ini bukan berarti informasi benar atau salah — cari konfirmasi dari sumber resmi."
   - **Skor keyakinan:** tampilkan angka + `x-ui.term key="confidence"`. **Tanpa pita Rendah/Sedang/Tinggi.** Meter hanya bila membantu; tetap tampilkan angka.
2. **Langkah selanjutnya:** daftar statis per label (periksa sumber asli, cek tanggal & konteks, bandingkan beberapa sumber, jangan bagikan bila ragu). **Tanpa tautan eksternal** kecuali pemilik menyetujui daftar statis (Lampiran E-4).
3. **Penjelasan** (status jujur: siap/belum tersedia/tidak tersedia — pertahankan semantik `ExplanationStatus`).
4. **Rujukan terkait:** kartu per rujukan (judul, sumber, tanggal, kutipan, tombol "Buka sumber" `rel="noopener noreferrer"`), urut rank lalu document_id (kontrak tetap). Teks tetap menyatakan bahwa rujukan terkait **tidak otomatis mendukung** prediksi dan hanya berasal dari basis pengetahuan saat ini. Label skor kemiripan sebagai "Kemiripan dengan teks Anda" (bukan confidence).
5. **Input Anda** (disclosure): input asli, terjemahan (bila ada), teks hasil ekstraksi, media privat (tetap lewat route `hasil.media`).
6. **Umpan balik satu klik:** "Apakah hasil ini sesuai?" → Sesuai / Tidak sesuai; komentar opsional muncul setelah memilih. Aturan tetap: hanya pemilik dengan email terverifikasi, sekali kirim.
7. **Aksi:** Periksa informasi lain · Unduh PDF · **Salin ringkasan** (clipboard saja; isi: label, kalimat penjelas, tanggal; tanpa ID/URL hasil) · Kembali ke riwayat (bila terverifikasi).
- [x] Tambahkan struktur & copy; hapus tombol CSV dari halaman ini (T1.5).
- [x] PDF (`hasil-pdf.blade.php`) disesuaikan copy-nya; PDF tidak memakai Vite/JS → uji terpisah.
- **Pengujian wajib:** `FinalResultStateTest`, `ResultEvidencePresentationTest`, `GroundedExplanationTest`, `ExplanationDegradationTest`, `GuestSubmissionAccessTest`, `ResultEndpointAuthorizationTest`, `RagRetrieverTest`, test PDF. Tambah test: salin ringkasan tidak memuat ID submission/URL.
- **Bukti:** `ResultSummaryPresentationTest` (badge + kalimat penjelas + skor tanpa pita, langkah selanjutnya tanpa tautan eksternal, kemiripan rujukan, payload salin tanpa ID/URL, komentar tersembunyi), `PdfResultPresentationTest` (copy PDF + tetap satu halaman), `submission-form.test.mjs`/`result-actions.test.mjs` (sanitasi clipboard), `reports/frontend-revamp/after-s2/t27/`.
- **Catatan:** kalimat abstention kanonik tetap verbatim di dalam deskripsi; PDF hanya memuat dua langkah pertama agar kontrak satu halaman terjaga.
- **Penerimaan:** pengguna awam dapat menyebutkan arti hasil & langkah berikutnya; tidak ada klaim kebenaran.

### T2.8 (M) Riwayat
- [x] Daftar berbentuk kartu: cuplikan input, jenis, tanggal, `badge` hasil, tombol "Lihat hasil". Filter dilipat (disclosure "Filter") dengan jumlah filter aktif; ringkasan label sebagai chip di atas daftar.
- [x] Tombol "Unduh seluruh riwayat (CSV)" tetap di sini dengan penjelasan bahwa isi = seluruh riwayat akun.
- [x] Pertahankan validasi filter, pagination, empty state, `data-history-*` yang dipakai test.
- **Bukti:** `HistoryPresentationTest` (chip ringkasan, filter `<details>` + jumlah aktif, auto-open saat error, kartu + badge, CSV seluruh riwayat), `SubmissionHistoryTest` tetap hijau, `reports/frontend-revamp/after-s2/t28/`.
- **Catatan:** filter dibuka otomatis hanya ketika validasi gagal agar tautan ringkasan error tidak menunjuk field tersembunyi; tanpa JS tidak ada perubahan perilaku.
- **Penerimaan:** test riwayat hijau; 375px nyaman dipakai.

### T2.9 (M) Statistik publik
- [x] Grafik tren (Chart.js sudah menjadi dependency; `resources/js/pages/statistics*.js`) tampil **utama**, tabel menjadi fallback/`disclosure` "Lihat data tabel" (tetap ada untuk aksesibilitas).
- [x] Tambahkan donut/bar distribusi label (data sama dengan tabel; warna dari token; pola/ikon agar tidak hanya warna).
- [x] Penjelasan metodologi (periode, zona waktu, definisi hitungan) dilipat di "Cara angka ini dihitung".
- [x] Tambahkan disclosure "Tentang model" (model aktif, tanggal evaluasi) bila data runtime tersedia; **tanpa** klaim akurasi produk.
- [x] Tetap menyatakan: ini aktivitas aplikasi, bukan prevalensi hoaks.
- **Bukti:** `ModelStatisticsClaimsTest` (chart utama sebelum tabel, tabel dalam disclosure, data donut = tabel, disclosure metodologi & model tanpa klaim akurasi), `MonthlyStatisticsBoundaryTest` tetap hijau, `lifecycle.test.mjs` (donut + degradasi independen), `reports/frontend-revamp/after-s2/t29/`.
- **Catatan:** "Tentang model" memakai `ModelVersion::currentActive()` (bukan panggilan runtime BERT) agar halaman publik tetap tanpa HTTP keluar; angka akurasi sengaja tidak ditampilkan.
- **Penerimaan:** `MonthlyStatisticsBoundaryTest`, `ModelStatisticsClaimsTest` hijau.

### T2.10 (M) Cara kerja & Tentang
- [x] **Pertahankan kedua URL** (`cara-kerja`, `tentang`). Hilangkan duplikasi isi.
- [x] **Cara kerja:** `stepper` visual 5 langkah dalam bahasa awam (kirim → ubah jadi teks → terjemahkan bila perlu → analisis model → cari rujukan → penjelasan), bagian "Cara membaca hasil", bagian "Istilah" (render dari glosarium Lampiran A).
- [x] **Tentang:** tujuan, siapa yang bisa memakai (tamu vs akun), privasi & akses data ringkas, keterbatasan, konteks proyek (Tugas Akhir), FAQ.
- **Bukti:** `DocumentationWorkflowContractTest` (stepper 5 langkah tanpa status berjalan, glosarium publik dari `config/glossary.php` tanpa istilah admin, struktur Tentang + 4 FAQ, tidak ada paragraf identik), `reports/frontend-revamp/after-s2/t210/`.
- **Catatan:** disclaimer model bersama dikecualikan dari aturan "tanpa paragraf identik" karena memang notice legal yang sama di setiap halaman; kalimat batas bukti ("tidak otomatis mendukung prediksi", "tidak membatalkan klasifikasi") dipertahankan di Tentang.
- **Penerimaan:** tidak ada paragraf yang identik di dua halaman.

### T2.11 (S) Auth, profil, error
- [x] Terapkan komponen/tipografi baru pada `auth/*`, `profile.blade.php`, `errors/*`; copy ramah; tetap aksesibel. Uji `AuthenticationTest`, `ProfileTest`.
- **Bukti:** `AuthShellTest` (heading `hl-auth-heading` Inter, satu aksi utama + jalan keluar tamu, tanpa jargon), `ErrorPageTest` (kode HTTP sebagai catatan, tanpa bocoran path), `AuthenticationTest`/`ProfileTest` hijau, `reports/frontend-revamp/after-s2/t211/`.
- **Catatan:** copy yang sudah dikontrak test dokumentasi dipertahankan verbatim; badge status email di profil memakai teks sebagai pembeda utama.

### T2.12 (M) QA visual & aksesibilitas tahap 2
- [x] Screenshot "after-s2" 375/768/1280 untuk semua halaman publik, simpan di `reports/frontend-revamp/after-s2/`.
- [x] Audit: keyboard-only (Tab/Shift+Tab/Enter/Esc), pembaca layar (label/role), zoom 200%, reduced-motion, kontras AA (cek token `--ds-text-muted` pada latar `--ds-bg-subtle`), konsol bebas error, jaringan tanpa 404 aset.
- [x] `npm run build` + `node --test tests/Frontend/*.test.mjs` + suite Laravel terkait hijau.
- **Bukti:** `reports/frontend-revamp/after-s2/qa/` (27 screenshot 375/768/1280 untuk 9 halaman publik + laporan audit), 117/117 frontend, 917 Laravel lulus, Pint PASS.
- **Batas:** pembaca layar diuji lewat struktur DOM (bukan NVDA/JAWS), zoom via emulasi 640px@2x, kontras dihitung dari nilai token; halaman admin milik Tahap 3.

**Selesai Tahap 2 bila:** T2.1–T2.12 centang dan bukti screenshot/QA tersimpan.

---

## TAHAP 3 — Panel admin: dashboard dan alur kerja

**Tujuan:** admin melihat kondisi sistem sekilas, menemukan yang perlu ditindak, dan menindaklanjutinya tanpa terminal. Konten pengguna tidak diekspos lebih dari yang sudah ada.

### T3.1 (M) Tema admin
- [x] `resources/css/filament/admin/theme.css`: terapkan token tipografi/gerak Tahap 2 (palet tetap; peta `colors()` di `AdminPanelProvider` harus tetap selaras dengan `design-tokens.css`). Jangan menyentuh aset vendor Filament.
- [x] Standar tabel/form/badge/notification admin; reduced-motion dihormati.
- **Bukti:** `tests/Frontend/admin-theme.test.mjs` (import token, skala tipografi, motion, palet selaras, tone badge), `AdminThemeTokensTest` (colors() = token, font lokal, mode terang, entry Vite), `reports/frontend-revamp/after-s3/`.
- **Catatan:** selektor mengikuti kelas Filament yang nyata (`fi-ta-header-cell`, `fi-fo-field-label`, `fi-badge.fi-color-*`); aset vendor tidak diubah.

### T3.2 (L) Dashboard
**Tata letak (urut):**
1. **Perlu tindakan** (widget baru): jumlah & daftar ringkas pemeriksaan **gagal** dan **tertahan** (status `processing`/`pending` lebih lama dari ambang yang sama dengan `submissions:recover-stale` — ⚠ VERIFIKASI nilai ambangnya), umpan balik "tidak sesuai" belum ditinjau (setelah T3.5), tombol **Coba lagi** (T3.4). Status layanan: BERT, RAG, OpenAI sebagai badge OK/Terganggu/Belum tersedia (⚠ VERIFIKASI sumber: `hoaxlin:doctor`/`BertRuntimeMetadata`/health RAG; tampilkan "Belum tersedia" bila tak bisa dicek, tanpa menebak).
2. **Kartu KPI** (`stat` + sparkline 7 hari): Pemeriksaan hari ini · 7 hari terakhir · Tingkat selesai (selesai ÷ total periode) · Gagal.
3. **Grafik** (Filament `ChartWidget`/Chart.js; palet token; pola/ikon selain warna):
   - Tren pemeriksaan per hari (area/line) dipisah per label (valid/hoax/meragukan) + total.
   - Distribusi label (donut).
   - Jenis input (bar).
   - Kegagalan per tahap (bar) — dari `SubmissionProcessingEvent` (⚠ VERIFIKASI kolom `stage`, `outcome`).
   - Latensi pemrosesan p50/p95 (line) — dari `detection_results.inference_ms` dan/atau durasi event (⚠ VERIFIKASI; tampilkan hanya bila sampel ≥ batas minimum, mirip `LATENCY_MINIMUM_SAMPLE`).
   - Umpan balik: rasio Sesuai vs Tidak sesuai (stacked bar), dengan catatan ini penilaian pengguna, bukan akurasi model.
   - **Biaya OpenAI bulan ini vs kuota** (gauge/progress) dari `openai_usage_periods` dan `config('services.openai.monthly_quota_usd')`.
4. **Model & data** (ringkas): model aktif, ambang keyakinan (dengan tooltip), hasil evaluasi artefak dengan keterangan dataset/split dan catatan bahwa itu bukan jaminan akurasi produk; jumlah Data Kurasi terverifikasi per label (setelah Tahap 4).
- [x] **Filter rentang waktu** bersama (7/30/90 hari) untuk widget bertanggal (⚠ VERIFIKASI API filter widget/dashboard Filament 5, mis. `HasFiltersSchema`/`InteractsWithPageFilters`).
  - Verifikasi: Filament 5.8.3 memakai `Filament\Pages\Dashboard\Concerns\HasFiltersForm` di halaman + `Filament\Widgets\Concerns\InteractsWithPageFilters` (`#[Reactive] public ?array $pageFilters`) di widget. `Panel::getPageClass()` **tidak ada**; filter dibaca dari `$this->pageFilters['range']` lewat `DashboardMetrics::rangeDays()` (fallback 30).
- [x] Query diagregasi & di-cache singkat (≤ 60 dtk) dengan penanganan `PDOException` seperti widget sekarang (tampilkan "Belum tersedia" bukan error). Periksa indeks yang dibutuhkan; tambah migrasi indeks bila perlu (additive, reversible).
  - `App\Services\Admin\DashboardMetrics` (cache 60 dtk per rentang, fallback `available=false`) dan `App\Services\Admin\ServiceHealth`; migrasi `2026_11_13_000001_add_admin_dashboard_indexes` (additive, reversible).
- [x] Pertahankan tabel data sebagai `disclosure` "Lihat data tabel" untuk aksesibilitas (atribut `data-admin-*` yang diuji dipertahankan atau test diperbarui).
  - `data-admin-kpis`, `data-admin-needs-action`, `data-admin-service-health`, `data-admin-latency`, `data-admin-openai-spend`, `data-admin-curation`, `data-admin-trend`, `data-admin-breakdown`. Widget lama `StatsOverview`/`SubmissionTrendChart` dihapus; `AdminDashboardTest` dan `AdminJargonTest` diperbarui ke widget pengganti.
- [x] Semua definisi hitung dijelaskan lewat tooltip; sertakan teks "bukan prevalensi hoaks, bukan akurasi model".
  - Komponen `resources/views/components/admin/definition.blade.php` (icon-button + tooltip Filament, `aria-label` "Penjelasan: …"); 10 definisi dirender dan diuji jumlahnya.
- **Penerimaan:** setiap data di dashboard punya visual yang jelas; tidak ada widget kosong tanpa empty state; `AdminMonitoringResourcesTest`, `FilamentAuditObserverTest` tetap hijau; dashboard < 2 dtk pada data fixture ≥ 10k pemeriksaan (⚠ VERIFIKASI dengan seed sementara di env terpisah).
  - Terverifikasi: 12.000 submission + 2.000 hasil di env sementara (SQLite, `APP_DEBUG=false`): TTFB 86–140 ms, halaman siap 325–516 ms per rentang 7/30/90 (Chromium, 375/768/1280). Tidak ada overflow horizontal. `AdminMonitoringResourcesTest`, `FilamentAuditObserverTest`, suite penuh hijau. Bukti: `reports/frontend-revamp/after-s3/`.
  - **Ditunda sesuai ketergantungan plan:** tombol/aksi **Coba lagi** (T3.4) dan daftar umpan balik "tidak sesuai" belum ditinjau (T3.5). Widget hanya menautkan ke daftar Pemeriksaan dan tidak mengubah data.

### T3.3 (M) Standarisasi tabel admin
Berlaku untuk Pemeriksaan, Umpan Balik, Pengguna, Log Admin, Versi Model, Data Kurasi:
- [x] ≤ 6 kolom default terlihat; kolom lain `toggleable(isToggledHiddenByDefault: true)`. ID teknis disembunyikan default.
  - Pemeriksaan 5 kolom (ID, Pengguna, Tahap akhir, Kode kendala tersembunyi), Umpan Balik 4 (ID pemeriksaan), Pengguna 5, Log Admin 4 (ID catatan, ID target), Data Kurasi 4 (Sumber), Versi Model 5 (Perbandingan vs Baseline, Baris dataset, F1-score, Durasi). Email pengguna **tetap** default: itu identitas akun, bukan kolom teknis, dan `AdminPanelThemeTest` memakainya untuk mengenali akun.
- [x] Badge berwarna + ikon untuk status/label; urutan default `created_at desc`.
  - `ReadOnlyPresentation::statusColor/statusIcon/labelColor/labelIcon/assessmentColor/assessmentIcon/submissionResultColor/submissionResultIcon`, `MonitoringPresentation::actionColor/actionIcon`, `ModelVersionResource::statusIcon`. Record classifier parsial tetap `gray` + ikon jam.
- [x] Filter di atas tabel, simpan di session (`persistFiltersInSession`); pencarian global tetap.
  - `FiltersLayout::AboveContent` + `persistFiltersInSession()` pada keenam tabel; test lama yang mem-assert populasi independen kini memanggil `removeTableFilters()` lebih dulu (assertion tidak dilonggarkan).
- [x] **Ekspor CSV** pada tabel yang relevan (Pemeriksaan: tanpa isi pengguna — hanya metadata; Umpan Balik; Pengguna: tanpa data sensitif). Reuse helper escape CSV yang ada (⚠ VERIFIKASI helper di `CsvExportTest` path) dan **escape formula** (`=`, `+`, `-`, `@`) untuk sel berasal dari pengguna.
  - Verifikasi: helper adalah `App\Support\CsvCellSanitizer` (dipakai `SubmissionCsvExporter`, diuji `CsvExportTest`). `Filament\Actions\ExportAction` **tidak dipakai**: butuh class `Exporter` + tabel `exports` yang tidak ada di repo. Pengganti: `App\Filament\Support\TableCsvExport` (streamed, BOM + CRLF, sanitizer sama, mengikuti filter/pencarian tabel). Pemeriksaan hanya metadata; Pengguna tanpa hash/remember token; Umpan Balik memuat komentar yang memang sudah tampil ke admin.
- [x] Empty state informatif; notifikasi konsisten.
  - Heading/description dipertahankan dan diuji non-kosong untuk keenam tabel; ekspor yang gagal disiapkan memakai notifikasi danger yang sama dengan aksi admin lain.
- **Bukti:** `tests/Feature/AdminTableStandardTest.php` (32 test: kolom default, toggleable, layout filter, persistensi session, badge+ikon, ekspor, empty state), `reports/frontend-revamp/after-s3/tables.md` + `table-*-{375,768,1280}.png`.
- **Catatan agent:** ekspor Pemeriksaan sengaja tidak memuat `raw_input`/`source_url`/media, jadi tidak ada sel pengguna yang perlu disanitasi di tabel itu; sanitasi formula diverifikasi pada ekspor Pengguna dan Umpan Balik.

### T3.4 (M) Aksi "Coba lagi" tanpa terminal
- [x] Ekstrak logika dari `RecoverFailedSubmissions` / `RecoverStaleSubmissions` ke service bersama (mis. `App\Services\Pipeline\SubmissionRecovery`) yang dipakai **command dan UI** (perilaku command tidak berubah; test command tetap hijau).
  - `App\Services\Pipeline\SubmissionRecovery`: `failedQuery()`, `retry()`, `retryQuery()`, `isRetryable()`, `isStalled()`. `RecoverFailedSubmissions` kini hanya memanggil service (signature, output, dan `--dry-run` tidak berubah). Jalur tertahan tetap didelegasikan ke `StaleSubmissionRecovery::recover()` supaya tahap pipeline yang dilanjutkan sama dengan watchdog — perilaku `submissions:recover-stale` tidak disentuh.
- [x] Aksi Filament di daftar & detail Pemeriksaan: **Coba lagi** (hanya status `failed`/tertahan), konfirmasi modal dengan penjelasan, **bulk action**, hanya admin (policy), idempoten (pemanggilan ganda tidak membuat job ganda), menghormati state machine.
  - `App\Filament\Actions\RetrySubmissionAction` (`make()` + `bulk()`), dipakai di `SubmissionsTable` (record + toolbar) dan `ViewSubmission` (header). Otorisasi: `App\Policies\SubmissionPolicy::retry` (admin) + `authorizeIndividualRecords('retry')` untuk bulk. Idempotensi: conditional `UPDATE ... WHERE status='failed' AND updated_at=<snapshot>` sehingga hanya satu pemanggil yang menang; baris tertahan memakai klaim atomik watchdog.
- [x] Catat ke Log Admin dengan **allowlist** (aksi, target id, jumlah) — tanpa isi pengguna. Perbarui `MonitoringPresentation` dan `FilamentAuditObserver`/log untuk aksi baru.
  - `AdminLog` ditulis eksplisit (`FilamentAuditObserver` hanya mencatat request `/admin*`, sedangkan aksi Livewire berjalan di `/livewire/update`). Metadata hanya `count` + `submission_ids`; `MonitoringPresentation::action/actionColor/actionIcon` dan filter Log Admin mengenali `submission_retried`.
- [x] Test: otorisasi, idempotensi, audit tanpa payload pengguna, status akhir.
  - `tests/Feature/AdminSubmissionRetryTest.php` (12 test), termasuk perilaku command `submissions:recover` (`--days`, `--id`, `--dry-run`) setelah ekstraksi.
- **Bukti:** `reports/frontend-revamp/after-s3/tables.md` bagian T3.4 + `retry-*.png`.
- **Catatan agent:** cacat visual ditemukan saat verifikasi browser dan diperbaiki — sel tabel menyusut di bawah kontennya sehingga tanggal/aksi terpotong ("13:4"); kini `min-inline-size: max-content` dan overflow tetap di dalam kartu.

### T3.5 (L) Pemeriksaan: tab & detail (menggantikan Hasil Deteksi + Processing Events)
- [x] Daftar Pemeriksaan: tab **Perlu tindakan** (gagal/tertahan) · Diproses · Selesai · Semua, dengan badge jumlah.
  - `ListSubmissions::getTabs()` memakai `HasTabs` bawaan Filament 5 (`#[Url(as: 'tab')]`). "Perlu tindakan" memakai `SubmissionRecovery::actionableQuery()` — definisi yang sama dengan aksi "Coba lagi" (T3.4) dan widget dashboard. Default tetap **Semua** agar populasi yang sudah diuji tidak berubah; "Diproses" sengaja memuat baris tertahan juga.
- [x] Halaman detail (infolist): Ringkasan (pengguna/tamu, jenis, waktu, status) · **Hasil** (label, skor, versi model, waktu inferensi, cache — data yang dipindah dari publik di T1.4) · **Rujukan** (daftar evidence) · **Timeline pemrosesan** (relation manager/infolist dari `SubmissionProcessingEvent`: tahap, hasil operasi, layanan, percobaan, durasi, kode kendala) · **Terjemahan** (provider/model/cache) · tindakan (Coba lagi).
  - `SubmissionInfolist` kini berisi enam bagian itu; Rujukan dan Timeline memakai `ViewEntry` + view khusus (`submission-evidence`, `submission-timeline`). Aksi "Coba lagi" sudah ada di header sejak T3.4. Field `DetectionResult` yang dulu hanya ada di resource Hasil Deteksi (konteks record, status & isi penjelasan, model penjelasan, cache) dan kolom Processing Events (tahap, hasil, layanan, percobaan, durasi, kode kendala, metadata allowlist) kini tersedia di halaman ini.
- [x] **Tidak menambah eksposur** isi pengguna melebihi yang sudah diizinkan sekarang (AGENTS §3: jangan membaca/mengekspor payload pengguna untuk laporan). Pertahankan `read-only`.
  - Halaman tetap read-only (tanpa aksi edit/hapus); `guest_access_token_hash` tidak pernah dipilih, media tetap teks path privat tanpa URL publik, dan timeline memakai `MonitoringPresentation::eventMetadata()` yang sudah meredaksi nilai tak dikenal.
- [x] Tautan "Buka tampilan pengguna" (hasil publik) hanya untuk admin sesuai `SubmissionAccess`.
  - Hanya dirender untuk submission dengan `user_id` (admin diizinkan membuka submission terdaftar). Submission tamu tidak diberi tautan karena admin tidak memegang capability tamu — tautan itu akan selalu 404 (`ResultEndpointAuthorizationTest`).
- **Penerimaan:** semua data yang sebelumnya hanya tersedia di Hasil Deteksi/Processing Events dapat diakses dari detail Pemeriksaan.
  - Terverifikasi di browser: tab badge 2/1/2/4 dan populasi tiap tab cocok; detail menampilkan 6 bagian, 3 rujukan urut peringkat 1-2-3, 4 event timeline urut waktu, tanpa overflow di 375/768/1280.
- **Bukti:** `tests/Feature/AdminSubmissionDetailTest.php` (15 test), `reports/frontend-revamp/after-s3/submission-detail.md` + `detail-*.png`.
- **Catatan agent:** `MonitoringPresentation::eventMetadata()` memang meredaksi `model_version` dan `input_trace` (allowlist lama, diuji `AdminMonitoringResourcesTest`); detail tidak melonggarkannya.

### T3.6 (M) Hapus resource duplikat
- [x] Setelah T3.5 lulus: hapus `DetectionResultResource` dan `SubmissionProcessingEventResource` beserta halaman/tabel/policy-nya, serta entri di `AdminPanelProvider` (scopes `read-only-notice`). Migrasikan test yang relevan ke Pemeriksaan (jangan menghapus assertion keamanan/otorisasi — pindahkan).
  - 11 file dihapus (2 resource, 4 page, 3 schema/table). Tidak ada policy khusus untuk keduanya; otorisasi tetap lewat `SubmissionPolicy`. Scope `read-only-notice` tinggal Pemeriksaan, Umpan Balik, Log Admin.
- [x] **Jangan** menghapus model/tabel (`DetectionResult`, `SubmissionProcessingEvent`) — hanya UI-nya.
  - Model, tabel, relasi, dan `MonitoringPresentation` tidak disentuh; timeline detail memakai proyeksi yang sama.
- **Penerimaan:** suite Laravel hijau; tidak ada rute/menu yang mengarah ke resource yang dihapus.
  - `route:list --path=admin` tanpa `detection-results`/`submission-processing-events`; kedua URL 404; navigasi tetap 7 item; suite 1007 lulus.
- **Bukti:** `tests/Feature/AdminSubmissionSecurityTest.php` (7 test, termasuk kelas/rute hilang dan proyeksi metadata), `reports/frontend-revamp/after-s3/resource-removal.md` + `t36-detail-*.png`.
- **Catatan agent:** dua kapabilitas hilang bersama resource dan **dipulihkan di UI**, bukan dengan melonggarkan test — pencarian berdasarkan versi model classifier kini ada di kolom "Hasil classifier" daftar Pemeriksaan, dan tooltip glossary tahap/percobaan/kode kendala ditambahkan ke timeline detail. Tabel assertion yang dipindahkan didaftar di laporan bukti.

### T3.7 (M) Umpan Balik: alur tinjau
- [x] Migrasi **additive & reversible**: `feedback.reviewed_at` (nullable timestamp), `feedback.reviewed_by` (nullable FK `users`, `nullOnDelete`). Update model/factory.
  - `2026_11_13_000002_add_review_columns_to_feedback_table.php` (`dropConstrainedForeignId` + `dropColumn` di `down`, data lama tidak disentuh). Model: `reviewed_at` cast datetime, scope `pendingReview()`/`reviewed()`, relasi `reviewer()`. Factory: default `null` + state `reviewed()`.
- [x] Daftar: tab **Perlu ditinjau** (belum `reviewed_at`) · Tidak sesuai · Semua. Aksi: **Tandai sudah ditinjau** (single & bulk), lihat Pemeriksaan terkait, ekspor CSV.
  - `ListFeedback::getTabs()` (Perlu ditinjau default, badge jumlah), `MarkFeedbackReviewedAction` di record + toolbar + header detail, kolom "Status tinjau" (badge+ikon+tooltip peninjau). Tautan Pemeriksaan dan ekspor CSV dari T3.3 dipertahankan.
- [x] Aksi **Tambahkan ke Data Kurasi** disiapkan sebagai tombol (diimplementasikan penuh di T4.3); sampai T4.3 selesai, tombol tidak ditampilkan.
  - Tidak dirender sama sekali; diuji `assertTableActionDoesNotExist('addToCuration')` pada daftar dan detail.
- [x] Audit log untuk "Tandai ditinjau" (allowlist).
  - `App\Services\Admin\FeedbackReview` menulis `feedback_reviewed` dengan metadata hanya `count` + `feedback_ids`; komentar pengguna tidak pernah disalin. `MonitoringPresentation` (label/warna/ikon/target/metadata) dan filter Log Admin diperbarui.
- **Penerimaan:** `FeedbackTest`/test terkait + test baru hijau.
  - `tests/Feature/AdminFeedbackReviewTest.php` (16 test) + `FeedbackTest`, `AdminReadOnlyResourcesTest`, `AdminMonitoringResourcesTest`, `AdminTableStandardTest` hijau; suite penuh 1023 lulus.
- **Bukti:** `reports/frontend-revamp/after-s3/feedback-review.md` + `t37-*.png`.
- **Catatan agent:** cacat ditemukan saat verifikasi browser dan diperbaiki — badge "Status tinjau" tidak merender teks karena closure `?string` tidak cocok dengan state `Carbon` dari cast `reviewed_at`; kini memakai `mixed`.

### T3.8 (M) Versi Model: ringkas & jelas
- [x] Kolom default: Versi · Status (badge) · Akurasi · Dibanding baseline · Aktif · Dibuat. Kolom lain (Baris dataset, F1, Durasi) toggleable-hidden.
  - Urutan nyata: `version_name`, `status`, `accuracy`, `baseline_accuracy`, `is_active`, `created_at`; `total_rows`, `f1_score`, `training_duration` tetap toggleable-hidden. Test T3.3 yang menegaskan `baseline_accuracy` tersembunyi diperbarui karena T3.8 menetapkannya sebagai kolom default.
- [x] Tooltip untuk semua istilah (Akurasi, F1, Baseline, Aktif). Notice pelatihan diganti bahasa awam tetapi akurat (tidak otomatis menggantikan model aktif; aktivasi manual).
  - Tooltip memakai `AdminGlossary`; dua istilah baru ditambahkan (`accuracy`, `model_status`). `TRAINING_NOTICE` menyebut "tidak otomatis", "model aktif", "manual", dan "tidak dihapus".
- [x] Aksi "Aktifkan Baseline v1.0.0" dipindah ke menu overflow (`ActionGroup`) agar tidak bersaing dengan "Latih Versi Baru".
  - `ActionGroup` berlabel "Aksi lain"; aksi tetap dapat dipanggil lewat `getFlatActions()` sehingga test perilaku lama tetap hijau.
- [x] Tambahkan tautan **unduh templat CSV** (`text,label`, 3 baris contoh fiktif) di form unggah.
  - `ModelVersionCsvTemplateController` + route `admin.model-versions.template` (auth + throttle, hanya admin), dipasang sebagai `hintAction` "Unduh templat CSV" pada `FileUpload`. Templat lolos `BertCsvValidator` (3 baris, label `valid`/`hoax`).
- [x] Modal aktivasi: tambahkan peringatan bahwa metrik berasal dari data validasi internal dan tidak menjamin kualitas pada data baru; sarankan evaluasi eksternal sebelum aktivasi (teks saja; tanpa mengubah logika aktivasi).
  - `ModelVersionResource::activationDescription()` kini memuat ketiga kalimat itu; modal baseline tetap menjelaskan versi tidak dihapus.
- [x] **Jangan** mengubah `BertTrainingService::activateModelVersion/activateBaseline` atau kontrak ke layanan BERT.
  - Service tidak disentuh; test memastikan kedua method masih ada dan aksi aktivasi tetap muncul untuk versi selesai.
- **Bukti:** `tests/Feature/AdminModelVersionClarityTest.php` (11 test), `reports/frontend-revamp/after-s3/model-versions.md` + `t38-*.png`.
- **Catatan agent:** route templat tidak boleh berada di bawah `/admin/model-versions/` — Filament mendaftarkan wildcard `{record}` lebih dulu sehingga path saudara tertangkap route detail (ditemukan lewat 404 di test).

### T3.9 (S) Pengguna
- [x] Perbaiki kolom verifikasi email (T1.7), tambah filter Peran/Verifikasi, ekspor opsional. Aturan "admin verifier tidak bisa di-demote" tetap berlaku (disesuaikan ke alur Data Kurasi pada Tahap 4 bila relasi berubah).
  - Kolom kini memakai `state()` eksplisit (badge + ikon + tooltip tanggal) karena Filament melewati formatting untuk state `null` dan model meng-cast timestamp ke Carbon; sebelumnya badge "Belum" tidak pernah dirender. Filter `is_admin` dan `email_verified_at` (Ternary) sudah ada sejak T3.3 dan diuji ulang di sini; ekspor CSV (nama, email, peran, verifikasi, terdaftar — tanpa hash/remember token) juga dari T3.3.
  - Aturan demote tetap di `User::booted()`; test baru memastikan `update(['is_admin' => false])` untuk verifier tetap ditolak dengan pesan yang sama, sehingga perubahan tabel tidak memindahkan guard.
- **Bukti:** `tests/Feature/AdminUsersResourceTest.php` (17 test), `reports/frontend-revamp/after-s3/users.md` + `t39-users-*.png`.
- **Catatan agent:** dua cacat ditemukan lewat test/browser dan diperbaiki di UI: formatter `?string` vs state Carbon, lalu state `null` yang tidak diformat Filament.

### T3.10 (M) QA tahap 3
- [x] Screenshot "after-s3" (375/768/1280 untuk dashboard & tiap resource). Uji keyboard, kontras, dan empty/error state (BERT mati, DB lambat).
  - 49 screenshot di `reports/frontend-revamp/after-s3/qa/` (21 publik, 24 admin, 4 state). Semua 200/404-sesuai-uji, satu `h1`, overflow horizontal 0 pada 375/768/1280. Keyboard: outline 3px, 0 tombol tanpa nama, 0 `img` tanpa `alt`, grafik `canvas[role=img]` berlabel. Kontras ter-render 5.73–13.52:1. BERT/RAG/OpenAI mati → badge "Belum tersedia" tanpa stack trace; daftar kosong → empty state informatif.
  - **Temuan yang diperbaiki:** 10 jenis kontrol admin di bawah 44px (tab 40, header sort 20, aksi baris 20, tautan sel 32, breadcrumb 20, "Atur ulang filter" 20, wordmark 20, menu pengguna 32, select non-native 36, item sidebar 40). Semua dinaikkan ke 44px di `theme.css`; audit ulang menghasilkan daftar kosong.
- [x] Suite Laravel penuh + Pint + `npm run build` hijau.
  - 1037 lulus / 4 skip / 25 warning; Pint PASS; `node --test` 124 lulus; `npm run build` lulus.
- **Bukti:** `reports/frontend-revamp/after-s3/qa/README.md` + 49 PNG.
- **Catatan agent:** "DB lambat" tidak dapat disimulasikan lewat lock SQLite (lock total memblokir login dan semua request, sehingga bukan state UI yang sah); penanganan `PDOException` per widget sudah tercakup `AdminDashboardTest`/`AdminDashboardMetricsTest`. Pembaca layar diuji lewat struktur DOM, bukan NVDA/VoiceOver.

**Selesai Tahap 3 bila:** T3.1–T3.10 centang.

---

## TAHAP 4 — Alur data: Umpan Balik → Data Kurasi → Latih Versi Model (Opsi A)

**Tujuan:** menyatukan tiga fitur menjadi satu alur kerja admin yang dapat ditelusuri. **Tidak ada training dijalankan oleh agent.** Semua langkah manual oleh admin; tidak ada data masuk otomatis.

**Aturan kelayakan data latih (kontrak):** baris Data Kurasi **layak dilatih** bila `label ∈ {valid, hoax}` **dan** `verified_by IS NOT NULL`. Label `meragukan` tetap boleh ada di katalog sebagai catatan kurasi tetapi **tidak pernah diekspor** untuk pelatihan (sejalan dengan `BertCsvValidator`).

### T4.1 (M) Skema Data Kurasi
- [x] Migrasi **additive & reversible** pada `datasets`:
  - `origin` string/enum: `manual|import|feedback` (default `manual`)
  - `feedback_id` nullable FK → `feedback` (`nullOnDelete`), `submission_id` nullable FK → `submissions` (`nullOnDelete`)
  - `content_hash` char(64) nullable + **unique index** (SHA-256 dari teks yang dinormalisasi: Unicode NFKC, trim, spasi ruas dipadatkan, huruf kecil)
  - `verified_at` nullable timestamp
  - `2026_11_21_000001_add_curation_provenance_to_datasets_table.php`; `origin` juga diindeks untuk filter tab T4.4.
- [x] **Backfill** `content_hash` untuk baris lama secara chunked di dalam migrasi (atau command terpisah yang aman diulang). Tangani duplikat lama: laporkan, jangan hapus otomatis; bila ada duplikat yang membuat unique index gagal, hentikan dan laporkan ke pemilik (Lampiran E-6).
  - Backfill chunked 500 baris di dalam migrasi; mengumpulkan id per hash lalu melempar `RuntimeException` berisi hash + id bila ada duplikat, **sebelum** unique index dibuat. Diverifikasi manual pada data lama: 2 baris unik → berhasil; 2 baris duplikat (beda spasi/kapital) → migrasi berhenti dan kedua baris tetap ada.
- [x] Model `Dataset`: isi hash saat `saving`; scope `trainable()` (aturan kelayakan), `needsVerification()`; pertahankan validasi `verified_by` = admin dan relasi `verifier`. Perbarui `DatasetFactory`, `DatasetSeeder` (tetap berjalan; `AdminLogSeeder` tidak boleh rusak), `FilamentAuditObserver` allowlist (kolom baru **tanpa** menyalin teks bebas ke log), `MonitoringPresentation`.
  - `App\Support\CurationTextNormalizer` (NFKC + zero-width + spasi + lowercase) **terpisah** dari `TextNormalizer` agar cache key pipeline classifier tidak berubah. `verified_at` mengikuti `verified_by` (diisi saat verifier ditetapkan, dikosongkan saat dilepas). Factory: `unique()` text + state `import()`, `fromFeedback()`, `verifiedBy()`. `DatabaseSeeder` penuh dijalankan: 12 baris, 12 hash, 12 `verified_at`, `AdminLogSeeder` tetap jalan. Allowlist audit dipersempit ke field operasional: `text`, `source`, `content_hash` tidak lagi muncul (lebih kuat daripada redaksi).
- [x] Ganti nama kelas/teks UI dari "katalog dataset" ke "Data Kurasi" (label sudah di T1.6). Tambahkan komentar kode yang membedakan **tabel `datasets`** dari **disk `datasets`** (pelatihan) untuk mencegah salah paham.
  - Teks diganti di form, infolist, tabel, halaman edit, `UserForm`, dan pesan validasi model (`User` + test terkait). Docblock `Dataset` menyatakan eksplisit perbedaan tabel vs disk.
- **Test:** hash konsisten untuk teks setara (spasi/kapital), duplikat ditolak, scope `trainable()`, FK null-on-delete, rollback migrasi.
  - `tests/Feature/DatasetSchemaTest.php` (13 test) mencakup semua itu plus NFKC, backfill duplikat, invariant verifier admin, dan audit allowlist. Suite penuh 1057 lulus.
- **Bukti:** `tests/Feature/DatasetSchemaTest.php`, `tests/Feature/FilamentAuditObserverTest.php` (allowlist diperbarui).
- **Catatan agent:** test lama `FilamentAuditObserverTest` menegaskan `text`/`source` muncul sebagai `[nilai disembunyikan]`; allowlist baru menghilangkannya sepenuhnya. Assertion diubah menjadi "tidak ada key" — lebih ketat, bukan pelonggaran.

### T4.2 (M) Impor CSV massal ke Data Kurasi
- [x] Aksi header "Impor CSV" pada daftar Data Kurasi: unggah → **pratinjau/dry-run** ("N baris valid, X duplikat, Y ditolak + alasan") → konfirmasi → simpan. Besar file/baris dibatasi dari config (reuse `services.bert.max_train_csv_bytes` atau config baru `curation.*`); proses antrean bila besar.
  - `App\Filament\Actions\ImportCurationCsvAction` di header `ListDatasets`. Satu modal: memilih berkas menjalankan dry run (`live()`), ringkasan + alasan penolakan tampil di dalam modal, tombol **Impor** menulis. Konfirmasi = klik kedua, dan pratinjau tidak pernah menulis.
  - **Tidak memakai antrean**: batas baris (`CURATION_MAX_IMPORT_ROWS`, default 2000) membuat pekerjaan selesai di dalam request. Aplikasi tidak punya tabel notifikasi database, jadi job tidak bisa melaporkan hasil tanpa infrastruktur baru di luar lingkup tugas ini. Dicatat sebagai batas, bukan deferral diam-diam.
- [x] Kolom: `text,label` wajib; `source` opsional (default "Impor CSV {tanggal}"). Reuse aturan normalisasi label (alias) dari `BertCsvValidator` **tanpa menolak `meragukan`** (katalog boleh menyimpannya; ekspor yang menyaringnya). Refactor aman: ekstrak parser/normalizer bersama; jangan mengubah perilaku `BertCsvValidator` untuk jalur pelatihan.
  - `App\Services\Bert\CsvLabelNormalizer` menjadi satu-satunya sumber alias (`valid`/`0`/`benar`/`fakta`/`info`… dan `hoax`/`hoaks`/`1`/`salah`/`keliru`/…, plus `meragukan`/`uncertain`). `BertCsvValidator` sekarang memanggilnya tetapi **tetap menolak** `meragukan` dengan pesan yang sama persis; 44 test jalur pelatihan lulus tanpa perubahan.
- [x] Baris impor: `origin=import`, `verified_by=null` (perlu verifikasi). Duplikat (hash sama) dilewati dan dilaporkan.
  - Duplikat dicek terhadap `content_hash` yang sudah ada **dan** di dalam berkas itu sendiri; baris lama yang sudah terverifikasi tidak pernah ditimpa. Unique index tetap menjadi pengaman terakhir (balapan dua admin), dan pelanggarnya dihitung sebagai duplikat.
- [x] Keamanan: hanya admin; tolak non-UTF-8/biner; batasi panjang teks per baris; tidak ada fetch URL; file sementara dihapus; tidak ada payload pengguna di log (hanya jumlah).
  - Otorisasi `auth()->user()->is_admin`; non-UTF-8 dan payload ber-`\0` ditolak sebelum `fgetcsv`; `CURATION_MAX_TEXT_LENGTH` per baris; tidak ada HTTP sama sekali (`Http::preventStrayRequests` + `assertNothingSent` di test); payload **dan sidecar `<hash>.csv.json`** (berisi nama berkas asli) dihapus setelah impor; audit hanya `imported`/`duplicates`/`rejected`/`dataset_ids`.
- **Test:** impor sukses, duplikat dilewati, baris rusak dilaporkan, `meragukan` tersimpan tapi tak terekspor, non-admin ditolak, file besar ditolak.
  - `tests/Feature/CurationCsvImportTest.php` — **18 test**: dry run tanpa tulis, pratinjau di modal, impor + audit, `origin`/`verified_by`/`source` default, `source` eksplisit, duplikat DB dan duplikat dalam berkas, non-UTF-8/biner, batas byte, batas baris, batas panjang teks, header hilang, batas jumlah alasan, aksi admin-only, berkas tidak tersimpan ke disk `datasets`, pembersihan berkas sementara + sidecar. Suite penuh 1075 lulus.
- **Bukti:** `tests/Feature/CurationCsvImportTest.php`, `tests/Feature/AdminMonitoringResourcesTest.php` (opsi filter baru), verifikasi browser: pratinjau "3 baris siap diimpor, 1 baris ditolak", impor tersimpan `Belum diverifikasi`, impor ulang "0 baris siap diimpor, 3 duplikat dilewati", `livewire-tmp` kosong, 375/768/1280 tanpa scroll horizontal.
- **Catatan agent:** `BertCsvValidator` dipecah agar alias bersama, tetapi perilaku dan pesan untuk jalur pelatihan tidak berubah — itu syarat eksplisit tugas. Filter Log Admin bertambah satu opsi (`curation_imported`), jadi satu assertion daftar opsi diperbarui.

### T4.3 (L) Umpan Balik → Data Kurasi
- [x] Aksi **"Tambahkan ke Data Kurasi"** pada Umpan Balik (list & detail), hanya admin, hanya untuk umpan balik pada hasil **selesai**.
  - `App\Filament\Actions\AddFeedbackToCurationAction` di record actions tabel dan header halaman detail. `visible()` menuntut submission berstatus `completed` **dan** umpan balik belum pernah dikurasi; `authorize()` menuntut `is_admin`. Bukan aksi massal — setiap baris butuh teks dan label sendiri.
- [x] Modal: (a) **teks** terisi dari **teks yang benar-benar dibaca classifier** — ⚠ VERIFIKASI di `app/Jobs/ClassifySubmission.php` (kemungkinan `translated_text ?? extracted_text ?? raw_input`); gunakan sumber yang sama persis; **dapat diedit** admin (untuk menghapus data pribadi sebelum disimpan); (b) **label** dipilih admin **secara eksplisit** (tanpa default otomatis dari umpan balik; boleh tampilkan saran netral "Prediksi model: X; penilaian pengguna: sesuai/tidak sesuai"); (c) sumber = "Umpan balik pengguna #id" (hanya id, bukan identitas pengguna); (d) peringatan privasi singkat.
  - **VERIFIKASI: asumsi plan salah sebagian.** Sumbernya bukan `translated_text ?? extracted_text ?? raw_input` melainkan `Submission::analysis_text` = `translated_text` bila terisi, jika tidak `extracted_text`; **`raw_input` tidak pernah dipakai**. `ClassifySubmission` lalu memotong ke `services.bert.max_text_length`. `FeedbackCuration::sourceText()` meniru ekspresi itu persis (termasuk pemotongan dan `trim()`), sehingga prefill = input classifier.
  - Label tanpa default; saran netral memakai `DetectionResult::label` + `is_correct`. Peringatan privasi ada di `modalDescription` ("Hapus data pribadi dari teks sebelum menyimpan"). Sumber hanya memuat id umpan balik.
- [x] Simpan: `origin=feedback`, `feedback_id`, `submission_id`, `verified_by=null`. Tandai umpan balik `reviewed_at/by` (T3.7). Cegah duplikat (hash) dan penambahan ganda dari umpan balik yang sama.
  - `FeedbackCuration::promote()` dalam satu transaksi: buat baris + klaim `reviewed_at/by` lewat `FeedbackReview::claim()` (conditional UPDATE, tanpa baris audit kedua) + satu baris audit. Duplikat dicek lewat `textProblem()` (hash ternormalisasi) dan tetap dijaga unique index; penambahan ganda dari umpan balik yang sama ditolak sebelum menulis.
- [x] Audit log (allowlist: id feedback/dataset, aksi) — tanpa teks.
  - `feedback_curated`, target `datasets`, metadata `{dataset_id, feedback_id, submission_id, origin}`. Teks kurasi, komentar pengguna, dan identitas pengguna tidak pernah masuk log.
- **Test:** hanya admin; teks sumber benar; edit tersimpan; duplikat ditolak; umpan balik ditandai; tidak ada otomatisasi (tidak ada observer yang menyalin otomatis).
  - `tests/Feature/FeedbackToCurationTest.php` — **19 test** mencakup semuanya, plus: pemotongan teks sumber, prefill bukan `raw_input`, saran netral, label tanpa default, aksi hanya untuk hasil selesai, penolakan teks pendek/kosong, `meragukan` tersimpan tapi tidak trainable, audit tanpa teks/komentar, aksi di halaman detail, dan pipeline/classifier tidak tersentuh.
- **Bukti:** `tests/Feature/FeedbackToCurationTest.php`, `tests/Feature/AdminFeedbackReviewTest.php` (placeholder "belum ada di Tahap 4" diganti kontrak yang masih berlaku). Browser: modal memuat teks terjemahan (bukan raw input), label kosong; simpan menghasilkan `origin=feedback`, `verified_by=NULL`, feedback `reviewed_by` terisi, audit tanpa teks; aksi hilang setelah dikurasi (7 → 6 baris); 375/1280 tanpa scroll horizontal, Enter membuka modal.
- **Catatan agent:** (1) Test lama `test_curation_action_is_not_rendered_until_stage_four` sengaja diganti: kontrak "belum ada" memang berakhir di tugas ini, dan penggantinya tetap melarang jalur massal. (2) `FeedbackReview::claim()` dijadikan `public` agar promosi tidak menulis dua baris audit untuk satu tindakan. (3) **E-3 disetujui pemilik pada 2026-11-28**: teks Kebijakan Privasi ditulis di T4.6 dan kini final, sehingga tombol promosi ini boleh aktif di produksi setelah rilis tahap 4.

### T4.4 (M) Alur verifikasi di Data Kurasi
- [x] Tab: **Perlu verifikasi** · Terverifikasi · Semua. Filter `origin`, label.
  - `ListDatasets::getTabs()`; tab "Perlu verifikasi" memimpin karena itu antrean kerja. `SelectFilter` asal (`manual`/`import`/`feedback`) ditambahkan di samping filter label yang sudah ada.
- [x] Aksi massal: **Verifikasi** (set `verified_by = admin saat ini`, `verified_at = now`, hanya admin), **Ubah label**, **Hapus** (konfirmasi; tetap tidak melatih model).
  - `App\Filament\Actions\VerifyCurationBulkAction` untuk Verifikasi dan Ubah label. Keduanya memakai `getSelectedRecordsQuery()` + conditional `WHERE verified_by IS NULL`, sehingga baris yang sudah diverifikasi admin lain **dilewati, bukan ditimpa**; `verified_at` tetap diisi hook `Dataset::saving` agar tidak bisa berbeda dari `verified_by`. Hapus tetap `DeleteBulkAction` dengan konfirmasi dan kalimat "tidak melatih ulang".
  - Kedua aksi wajib `accessSelectedRecords()`: tanpa itu Filament tidak mengisi `$records` untuk bulk action dan aksi berjalan pada koleksi kosong (ditemukan saat verifikasi browser).
- [x] Strip ringkasan: jumlah **layak dilatih** per label (`valid`/`hoax`), total `meragukan` (tidak dipakai), peringatan **ketidakseimbangan** (default: tampil bila rasio > 70:30) dan **jumlah minimum** per kelas (nilai dari `config/curation.php`; default awal `50` per kelas — **angka placeholder, bukan rekomendasi statistik**, lihat E-5).
  - `App\Services\Curation\CurationReadiness` + `CurationReadinessWidget` (header widget). Hitungan memakai scope `Dataset::trainable()` — sumber kontrak yang sama dengan ekspor — bukan query tandingan. Ambang: `curation.minimum_per_class` (50) dan `curation.imbalance_ratio` (0.7). Rasio tepat 70:30 dianggap batas, bukan pelanggaran. Setiap peringatan menyebut bahwa angkanya placeholder (E-5).
- [x] Detail baris menampilkan asal (manual/impor/umpan balik) dengan tautan ke umpan balik/pemeriksaan sumbernya.
  - Section "Asal data" di `DatasetInfolist`, plus `verified_at`. Tautan memakai resource admin (izin tetap ditegakkan). Baris `origin=feedback` yang umpan baliknya sudah dihapus menampilkan "Sumber umpan balik tidak tersedia" alih-alih tautan mati.
- [x] Sesuaikan aturan "admin verifier tidak boleh di-demote" (`User` model) agar tetap konsisten dan teruji.
  - Aturannya sudah benar dan tetap dipertahankan; yang kurang adalah jalan keluarnya. Helper `UserForm` sekarang menjelaskan bahwa verifier harus dilepas dulu, dan test baru membuktikan alur itu: lepas `verified_by` → `verified_at` ikut kosong → admin bisa diturunkan. Guard hanya melindungi verifier yang masih ditugaskan.
- **Test:** otorisasi, aksi massal, penghitungan strip, peringatan ketidakseimbangan.
  - `tests/Feature/DatasetVerificationFlowTest.php` — **19 test**: tab & hitungan badge, filter asal/label, verifikasi massal (admin + timestamp), baris terverifikasi admin lain dilewati, ubah label hanya untuk seleksi, label tak dikenal ditolak, hapus dengan konfirmasi, otorisasi non-admin, hitungan layak dilatih, ambang minimum, ketidakseimbangan di atas rasio, batas tepat 70:30, peringatan placeholder, strip ter-render, detail asal + tautan, asal manual/impor, sumber umpan balik terhapus, pelepasan verifier, dan tidak ada training/HTTP. Suite penuh 1113 lulus.
- **Bukti:** `tests/Feature/DatasetVerificationFlowTest.php`, `tests/Feature/AdminDatasetsResourceTest.php` (populasi daftar kini memakai tab "Semua"). Browser: strip "Layak dilatih 10 → 13" setelah verifikasi massal, tab "Perlu verifikasi 0", ubah label menulis audit `curation_label_changed`, detail menampilkan "Umpan balik pengguna / Umpan balik #7 / Pemeriksaan #11", 375/1365 tanpa scroll horizontal.
- **Catatan agent:** (1) `accessSelectedRecords()` adalah syarat wajib untuk bulk action yang membaca seleksi; tanpa itu aksi tampak sukses tetapi tidak melakukan apa pun. (2) Satu test lama di `AdminDatasetsResourceTest` mengasumsikan daftar menampilkan semua baris; default tab sekarang menyembunyikan baris terverifikasi, jadi test itu memakai tab "Semua" — konsekuensi sah dari T4.4, bukan pelonggaran assertion.

### T4.5 (L) Latih versi baru dari Data Kurasi
- [x] Ubah form **Latih Versi Baru** menjadi alur 3 langkah (Filament Wizard): **1) Identitas versi** (aturan nama yang ada tetap, termasuk larangan menimpa `v1.0.0`) → **2) Sumber data** (pilih: *Unggah CSV* [perilaku sekarang] atau *Dari Data Kurasi terverifikasi*) → **3) Tinjau & kirim** (ringkasan jumlah baris per label, peringatan, tombol "Masukkan ke antrean pelatihan").
  - `Wizard` di `ModelVersionForm`; seluruh aturan `version_name` dipindah apa adanya ke langkah 1 (regex, larangan `..`/`indobert-hoax`/`v1.0.0`, unique). Langkah 2 memilih sumber; unggahan hanya wajib pada cabang `upload`. Langkah 3 menampilkan ringkasan sumber, peringatan, dan centang konfirmasi.
- [x] Layanan `CuratedDatasetExporter` (mis. `app/Services/Bert/`): saring `Dataset::trainable()`, tulis CSV UTF-8 `text,label` ke disk `datasets` pada `batches/curated-{timestamp}-{checksum8}.csv`, lalu **validasi dengan `BertCsvValidator`** yang sama sebelum dipakai (gagal → batalkan, hapus file, tampilkan alasan). Snapshot **imutabel**: perubahan Data Kurasi setelahnya tidak memengaruhi versi yang sudah dibuat.
  - `App\Services\Bert\CuratedDatasetExporter`: urut `id` (deterministik), BOM UTF-8 + CRLF seperti templat, checksum sha256 penuh, `label_counts`, validasi via validator yang sama, file dihapus bila gagal. Snapshot dibuktikan oleh test: mengubah/menambah Data Kurasi setelah ekspor tidak mengubah berkas.
- [x] Pra-syarat di langkah 3: tidak ada baris layak → blokir; di bawah minimum per kelas atau tidak seimbang → peringatan keras (dapat dilanjutkan hanya dengan centang konfirmasi eksplisit).
  - Kosong = blokir (`dataset_source` error), bukan konfirmasi. Di bawah minimum/tidak seimbang = `confirm_imbalance` wajib, divalidasi server-side di `mutateFormDataBeforeCreate` sehingga centang palsu di klien tidak cukup.
- [x] Migrasi additive pada `model_versions`: `dataset_source` (`upload|curated`), `dataset_checksum` (sha256 file), `label_counts` (json). Isi untuk kedua jalur. Tampilkan di detail versi sebagai **provenance** ("Data latih: Data Kurasi, N valid + M hoaks, checksum …").
  - `2026_11_26_000001_add_dataset_provenance_to_model_versions_table.php`, reversible. Baris lama tetap `upload` dengan checksum/kount null (data historis tidak ditebak). Kedua cabang mengisi provenance; detail menampilkan "Data Kurasi terverifikasi · N valid + M hoaks · checksum …".
- [x] Tetap memakai `CreateModelVersion` → `StartBertTrainingJob` yang ada; **jangan mengubah** `BertTrainingService`, kontrak ke layanan BERT, aktivasi, threshold, atau kalibrasi. Agent **tidak** menjalankan training; test memakai fake/stub layanan BERT.
  - `afterCreate` tidak berubah. Test memakai `Queue::fake()` + `Http::preventStrayRequests()` dan menegaskan tidak ada request HTTP; tidak ada training sungguhan.
- [x] Peringatan di UI: jangan memasukkan teks dari **external challenge** / set evaluasi beku ke Data Kurasi (pemisahan KB / training / challenge per AGENTS §4). Tambahkan teks bantuan di Data Kurasi dan wizard; pemeriksaan otomatis hanya bila daftar checksum challenge tersedia untuk app (⚠ VERIFIKASI; bila tidak, hanya peringatan teks — E-7).
  - **VERIFIKASI: daftar checksum tidak tersedia untuk aplikasi.** `datasets/challenge/...` ada di repo, tetapi `.dockerignore` hanya mengizinkan `datasets/samples/`, dan disk `datasets` aplikasi menunjuk `storage/app/datasets` (bukan repo). Jadi E-7 dipenuhi sebagai **peringatan teks** di halaman Data Kurasi dan di langkah 2 wizard; tidak ada pemeriksaan otomatis, dan UI menyatakan itu eksplisit.
- **Test:** ekspor hanya baris layak; checksum benar; CSV lolos `BertCsvValidator`; blokir saat tidak ada data; konfirmasi ketidakseimbangan; `ModelVersion` menyimpan provenance; jalur unggah CSV lama tetap lolos (regresi).
  - `tests/Feature/ModelVersionCurationTest.php` — **13 test** mencakup semuanya, termasuk imutabilitas snapshot, batas minimum, kedua jalur upload/curated, provenance upload, dan regresi `meragukan` ditolak pada unggahan. Regresi lama (`AdminModelVersionsResourceTest`, `AdminModelVersionClarityTest`, `BertCsvValidatorTest`) tetap hijau.
- **Bukti:** `tests/Feature/ModelVersionCurationTest.php`; browser end-to-end: langkah 1→2→3, tombol submit hanya muncul di langkah 3, gate konfirmasi menolak submit, centang → versi `v2.0.2` dibuat dengan provenance "Data Kurasi terverifikasi · 13 valid + 5 hoaks · checksum 5a420aee0b2d…", berkas `batches/curated-<ts>-<sum8>.csv` berisi BOM+CRLF, 375/1280 tanpa scroll horizontal.
- **Catatan agent:** (1) Slot submit milik `Wizard` tidak dapat dipakai: view-nya mencetak slot melalui `e()`, sehingga markup apa pun ter-escape dan tampil sebagai teks. Tombol submit karena itu berada di form actions halaman dan **hanya dirender setelah wizard mencapai langkah 3** (`wizardStepReached()` dipanggil oleh `Step::afterValidation()`), sehingga "tinjau sebelum latih" ditegakkan server-side, bukan dengan menyembunyikan tombol di klien. (2) `getCreateFormAction()->submit(null)->action('create')` diperlukan karena `type=submit` di dalam subtree `wire:ignore.self` wizard tidak mencapai handler setelah morph. (3) Label `label_counts` untuk jalur unggahan memakai urutan `hoax,valid` yang sama dengan jalur kurasi agar perbandingan konsisten.

### T4.6 (M) Dokumentasi, roadmap, privasi
- [x] **PRD.md**: ubah keputusan C-04 dan baris roadmap "Kurasi dataset… ditunda" → alur Data Kurasi→pelatihan **aktif sebagai fitur admin**; pertahankan bahwa baseline `v1.0.0` tidak ditimpa dan tidak ada training otomatis; tambahkan kontrak kelayakan data latih & provenance versi.
  - C-04 (§5) kini menyebut alur aktif sebagai fitur admin, baseline `v1.0.0` tidak ditimpa, dan tidak ada training otomatis. Tabel 24.5 mendapat baris "Tersedia sebagai fitur admin" dan baris "Ditunda" dipersempit ke kurasi skala penuh/benchmark eksternal. Bagian baru **24.7** memuat kontrak kelayakan (`label ∈ {valid, hoax}` + `verified_by`), tiga asal baris, dedup `content_hash`, prasyarat ekspor, provenance `dataset_source`/`dataset_checksum`/`label_counts`, batas baseline/threshold, dan efek penghapusan akun. FR-33/FR-34 ditambahkan.
- [x] **README.md**: perbarui ringkasan fitur admin, bagian Versi Model & Data Kurasi (alur 4 langkah), tabel roadmap; pertahankan kalimat bahwa submission/feedback/katalog tidak *otomatis* menjadi data latih (kini: hanya lewat aksi admin eksplisit).
  - Ringkasan Fitur memakai istilah "Data Kurasi" (bukan "katalog dataset") dan menyebut syarat ekspor. Bagian Incremental Fine-Tuning mendapat subbagian **alur 4 langkah** (kumpulkan → verifikasi → latih → aktifkan) dan daftar batas config/peringatan challenge. Baris Security dan tabel Status diperbarui: hanya aksi admin eksplisit yang mempromosikan baris terverifikasi, dan penghapusan akun tidak menghapus teks kurasi/snapshot latih.
- [x] **AGENTS.md** §1/§4: selaraskan (training UI/ekspor data adalah area kerja yang diizinkan; menjalankan training, mengubah threshold/model aktif tetap butuh instruksi eksplisit).
  - §1: alur Data Kurasi → pelatihan sebagai fitur admin dengan daftar area kerja yang diizinkan, sementara menjalankan training/mengubah threshold/mengganti model aktif tetap butuh instruksi eksplisit; larangan training tanpa instruksi dan status "ditunda" untuk kurasi skala penuh tetap ada. §4: batas Data Kurasi vs KB vs external challenge, kontrak `Dataset::trainable()`, imutabilitas snapshot, dan larangan menghapus/menebak provenance.
- [x] **Kebijakan Privasi** (`kebijakan-privasi.blade.php`): tambahkan penjelasan bahwa **umpan balik dan, bila admin memutuskan, teks pemeriksaan yang dinilai pengguna dapat dikurasi untuk meningkatkan model**, siapa yang dapat mengaksesnya, dan bahwa admin menghapus data pribadi sebelum disimpan. **Teks final perlu persetujuan pemilik** (E-3); sebelum itu tandai sebagai draft di PR dan jangan mengaktifkan tombol T4.3 di produksi.
  - Bagian baru "Data kurasi untuk pelatihan" (antara retensi dan penghapusan): tidak ada promosi otomatis, teks berasal dari input classifier dan diedit admin untuk menghapus data pribadi, label dipilih eksplisit, hanya baris `valid`/`hoaks` terverifikasi yang dapat melatih, akses hanya administrator, dan provenance versi mencatat jumlah baris per label. Klausa penghapusan menyatakan teks kurasi tetap tersimpan sebagai salinan, tautan sumber dikosongkan, baris tidak lagi terverifikasi, dan snapshot latih lama tidak ditulis ulang. Tanggal revisi dinaikkan ke `2026-11-26`. **Teks ini disetujui pemilik (E-3) pada 2026-11-28** dan menjadi teks final; tombol T4.3 boleh aktif di produksi setelah rilis tahap 4.
- [x] `DocumentationWorkflowContractTest` hijau; tautan lokal Markdown valid.
  - Test diperbarui: urutan `<h2>` kini memuat "Data kurasi untuk pelatihan", tanggal revisi baru, dan test baru `test_privacy_copy_explains_curation_access_and_what_survives_account_deletion` menegakkan isi bagian kurasi (tanpa HTTP keluar). Tautan lokal Markdown di README/PRD/AGENTS/plan diverifikasi dengan skrip ad-hoc: 39 tautan lokal, 0 hilang.
- **Bukti:** `tests/Feature/DocumentationWorkflowContractTest.php` (seluruh test file lulus), Pint pada file PHP yang berubah, `npm run build` untuk perubahan Blade, dan pemeriksaan visual `/kebijakan-privasi` pada 375/768/1280.
- **Catatan agent:** (1) Heading `### T4.6` sebelumnya tertelan ke akhir baris "Catatan agent" T4.5 saat tugas itu dikerjakan; heading dipulihkan di tugas ini tanpa mengubah isi. (2) Sebelum menulis copy, perilaku penghapusan akun diverifikasi di kode: FK `datasets.feedback_id`/`submission_id` memakai `nullOnDelete`, `datasets.verified_by` juga `nullOnDelete`, dan `DeleteUserAccount` tidak menyentuh tabel `datasets`; karena itu copy menyatakan teks kurasi tetap ada tanpa tautan sumber dan tidak lagi terverifikasi. (3) E-3 disetujui pemilik pada 2026-11-28: copy menjadi teks final dan tombol T4.3 boleh aktif di produksi setelah rilis tahap 4.

**Selesai Tahap 4 bila:** T4.1–T4.6 centang; alur Umpan Balik → Data Kurasi → Latih Versi teruji end-to-end dengan stub BERT; tidak ada perubahan pada model/threshold/baseline.

---

## TAHAP 5 — Verifikasi akhir dan serah terima

- [x] **T5.1 (M) Regresi penuh:** suite Laravel penuh (Docker target `test`), Pint (`--test`), `node --test tests/Frontend/*.test.mjs`, `npm run build`, pytest `bert-service` (`-m 'not release'`), pytest `rag-service`, `python -m unittest discover -s tests/rag -p 'test_*.py'`, validasi Compose. Laporkan hasil aktual, skip, warning, blocker di `reports/frontend-revamp/final.md`.
  - **Bukti:** [`reports/frontend-revamp/final.md`](reports/frontend-revamp/final.md). Laravel **1128 passed** (4 skipped, 25 warning), Pint PASS (343 file), frontend **124 passed**, `npm run build` PASS (3,08s), BERT **161 passed** (22 deselected), RAG **44 passed**, `tests/rag` **26 passed**, KB validator 61 dokumen, Compose config PASS. 0 gagal, 0 blocker.
- [x] **T5.2 (M) QA lintas perangkat:** screenshot "after-final" semua halaman publik & admin pada 375/768/1280; uji Chrome + satu browser lain; keyboard-only; zoom 200%; reduced-motion; pembaca layar pada halaman hasil & form.
  - **Bukti:** [`reports/frontend-revamp/after-final/`](reports/frontend-revamp/after-final/) — 57 screenshot (19 halaman × 375/768/1280), tanpa overflow horizontal, satu `h1` per halaman, keyboard-only berurutan dengan `outline: 3px solid`, zoom 200% tanpa scroll horizontal, `prefers-reduced-motion` menetralkan token gerak, 0 error konsol/request gagal di 11 halaman. **Browser kedua tidak diuji**: hanya Chromium tersedia di host; Firefox/WebKit tidak terpasang. Batas ini dicatat di laporan, bukan dinyatakan lulus.
- [x] **T5.3 (S) Audit istilah:** jalankan ulang grep Lampiran A (publik & admin); pastikan semua istilah teknis berpenjelasan.
  - **Bukti:** [`reports/frontend-revamp/term-audit-final.md`](reports/frontend-revamp/term-audit-final.md). Publik sudah bersih. Admin **tidak** bersih: 12 frasa Inggris-teknis tampil tanpa penjelasan di panel Pemeriksaan ("status pipeline", "Record classifier", "Tahap pipeline", "Versi pipeline", "Versi model classifier", "Waktu inferensi", "Cache classifier/penjelasan/terjemahan", "Hasil classifier", "Meragukan adalah abstention", "Batas keyakinan (abstention)"). Semua diganti istilah Lampiran A; test baru `AdminJargonTest::test_admin_surfaces_render_no_unexplained_technical_jargon` menegaskan frasa lama tidak muncul lagi.
- [x] **T5.4 (S) Audit keamanan UI:** form tunggal — CSRF, honeypot, CAPTCHA atomik, kuota; tidak ada URL publik untuk media/hasil; "Salin ringkasan" tanpa ID; log audit tanpa payload; unggahan CSV Data Kurasi hanya admin.
  - **Bukti:** [`reports/frontend-revamp/term-audit-final.md`](reports/frontend-revamp/term-audit-final.md) §T5.4. Diperiksa di DOM (`_token`, `captcha_answer`, `website`, `enctype`) dan lewat test regresi: `AtomicCaptchaQuotaTest`, `ResultEndpointAuthorizationTest`, `GuestSubmissionAccessTest`, `ResultSummaryPresentationTest`, `AdminSubmissionSecurityTest`, `CurationCsvImportTest`, `DatasetCurationBoundaryTest`. `DatasetPolicy` tetap `is_admin` untuk semua aksi. Tidak ada assertion keamanan yang dilonggarkan.
- [x] **T5.5 (S) Migrasi & rollback:** jalankan semua migrasi baru pada DB sementara (naik & turun); pastikan backfill aman diulang.
  - **Bukti:** DB SQLite sementara (`/tmp/t55db`) — `migrate` penuh naik (semua 22 migrasi), `migrate:rollback --step=2` menurunkan `add_dataset_provenance_to_model_versions_table` dan `add_curation_provenance_to_datasets_table`, lalu `migrate:fresh` + rollback penuh juga bersih. Backfill `content_hash` diuji dengan 2 baris legacy tanpa hash: keduanya terisi dan `origin` terisi `manual`; siklus naik/turun diulang tiga kali berturut-turut tanpa error (aman diulang).
- [x] **T5.6 (S) Ringkasan perubahan:** `reports/frontend-revamp/CHANGELOG.md` (per tahap), daftar test yang diubah beserta alasannya, daftar keputusan terbuka yang tersisa (Lampiran E), dan langkah rilis yang disarankan. **Jangan** push/merge/deploy; serahkan ke pemilik.
  - **Bukti:** [`reports/frontend-revamp/CHANGELOG.md`](reports/frontend-revamp/CHANGELOG.md) — ringkasan Tahap 0–5, tabel test yang diubah, status Lampiran E, langkah rilis, dan batas verifikasi. Tidak ada merge ke `main` atau deploy.

---

## Lampiran A — Kamus istilah (satu-satunya sumber copy)

| Istilah teknis | Dilarang di UI publik tanpa penjelasan | Teks publik | Penjelasan singkat (tooltip) |
|---|---|---|---|
| classifier / IndoBERT | ya | model analisis (IndoBERT) | Program AI yang membaca pola bahasa untuk menebak apakah teks mirip hoaks atau informasi valid. |
| confidence / skor keyakinan | ya | skor keyakinan model | Seberapa yakin model terhadap tebakannya. Bukan persentase kebenaran berita. |
| abstention / meragukan | ya | belum terverifikasi | Model menahan diri karena belum cukup yakin. Bukan bukti informasi benar atau palsu. |
| threshold / ambang | ya | batas keyakinan | Skor minimal agar model berani memberi label valid atau hoaks. |
| retrieval / RAG | ya | pencarian rujukan | Pencarian dokumen terkait di basis pengetahuan Hoaxlin. Tidak mencakup seluruh internet. |
| basis pengetahuan / KB | ya | kumpulan rujukan Hoaxlin | Kumpulan dokumen yang dikurasi dan dipakai sebagai bahan rujukan. |
| skor kemiripan | ya | kemiripan dengan teks Anda | Seberapa mirip rujukan dengan teks Anda. Bukan tanda rujukan membenarkan atau menyalahkan. |
| OCR | ya | membaca teks dari gambar | Mengubah tulisan pada gambar menjadi teks. |
| transkripsi | ya | mengubah suara menjadi teks | Menulis ucapan pada audio/video menjadi teks. |
| provenance | ya | asal data | Dari mana teks dan hasil berasal dan bagaimana diproses. |
| pipeline / tahap pemrosesan | ya | tahap pemeriksaan | Urutan langkah yang dilalui informasi Anda sampai hasil muncul. |
| inferensi | ya | waktu analisis | Lama model menganalisis teks. |
| cache | ya | hasil tersimpan sementara | Hasil yang dipakai ulang agar lebih cepat. |
| submission | ya | pemeriksaan | Satu kiriman informasi untuk diperiksa. |
| runtime | ya | layanan model | Layanan yang sedang menjalankan model. |
| endpoint, queue, job | ya | (hindari) | — |

**Khusus admin (wajib berpenjelasan):** F1-score ("ukuran keseimbangan ketepatan dan kelengkapan model"), Akurasi evaluasi ("benar pada data uji tertentu; bukan jaminan pada data baru"), Baseline ("versi model acuan v1.0.0"), Perbandingan vs baseline, Hot-swap/Aktifkan model ("mengganti model yang melayani pengguna tanpa memulai ulang"), Incremental fine-tuning ("melatih lanjutan model dengan data tambahan"), Status inferensi aktif, Tugas latar belakang gagal, Percobaan ("berapa kali tahap dicoba"), Kode kendala, Data Kurasi ("kumpulan teks berlabel yang disusun admin; hanya baris terverifikasi berlabel valid/hoaks yang dapat dipakai melatih").

## Lampiran B — Peta file utama (terverifikasi ada)

- **View publik:** `resources/views/{welcome,hasil,hasil-pdf,riwayat,statistik,cara-kerja,tentang,kebijakan-privasi,profile}.blade.php`, `auth/*`, `errors/*`, `livewire/submission-progress.blade.php`, `partials/{head,navigation,footer,flash,runtime}.blade.php`, `partials/submission/*`, `partials/result/*`, `components/{ui,forms,results}/*`, `layouts/*`.
- **CSS:** `resources/css/{app,base,components,design-tokens,theme,fonts,errors,history,information,profile,result,statistics,submission-progress}.css`, `resources/css/filament/admin/theme.css`.
- **JS:** `resources/js/{app,bootstrap}.js`, `core/{lifecycle,scope}.js`, `pages/{result,statistics,statistics-chart,submission-form,submission-media}.js`, `components/*`, `progress/*`. **Test:** `tests/Frontend/*.test.mjs`.
- **Presenter/Controller:** `app/View/Presenters/DetectionPresentation.php`, `app/Http/Controllers/{Home,Deteksi,Feedback,Riwayat,Statistik,Submission,Profile}Controller.php`.
- **Admin:** `app/Providers/Filament/AdminPanelProvider.php`, `app/Filament/Resources/{AdminLogs,Datasets,DetectionResults,Feedback,ModelVersions,SubmissionProcessingEvents,Submissions,Users}/`, `app/Filament/Widgets/{StatsOverview,SubmissionTrendChart,ModelVersionWidget}.php`, `resources/views/filament/admin/**`, `app/Filament/Support/{MonitoringPresentation,ReadOnlyPresentation}.php`.
- **Data/ML:** `app/Models/{Dataset,Feedback,ModelVersion,Submission,DetectionResult,AdminLog,SubmissionProcessingEvent}.php`, `app/Services/Bert/{BertCsvValidator,BertTrainingService,BertRuntimeMetadata}.php`, `app/Jobs/{StartBertTrainingJob,ClassifySubmission}.php`, `config/filesystems.php` (disk `datasets`), `docker-compose.yml` (volume `training_datasets`).
- **Command:** `submissions:recover`, `submissions:recover-stale`, `media:prune`, `hoaxlin:doctor`.

## Lampiran C — Test yang kemungkinan terdampak (periksa di T0.3)

`AdminDatasetsResourceTest`, `DatasetCurationBoundaryTest`, `FilamentAuditObserverTest`, `AdminMonitoringResourcesTest`, `SubmissionTest`, `AtomicCaptchaQuotaTest`, `VideoMediaContractTest`, `ExternalUrlSecurityTest`, `SubmissionProgressTest`, `FinalResultStateTest`, `PublicPipelineErrorTest`, `GuestSubmissionAccessTest`, `ResultEndpointAuthorizationTest`, `ResultEvidencePresentationTest`, `GroundedExplanationTest`, `ExplanationDegradationTest`, `RagRetrieverTest`, `AuthenticationTest`, `ProfileTest`, `CsvExportTest`, `TranslationProvenanceExportTest`, `ModelStatisticsClaimsTest`, `MonthlyStatisticsBoundaryTest`, `DocumentationWorkflowContractTest`, `tests/Unit/SubmissionFormPresentationTest.php`, `tests/Frontend/*.test.mjs`.

## Lampiran D — Perintah verifikasi (rujukan)

```sh
git status && git branch && git worktree list
docker build --target test -t hoaxlin-app:test .
docker run --rm --network none -e APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= hoaxlin-app:test
docker run --rm --network none hoaxlin-app:test vendor/bin/pint --test
node --test tests/Frontend/*.test.mjs
npm run build
(cd bert-service && python -m pytest -m 'not release')
python -m unittest discover -s tests/rag -p 'test_*.py'
git diff --check
```
(`APP_KEY` di atas fixture test saja. PHPUnit memakai SQLite in-memory; test real-BERT dapat skip dan itu bukan validasi inferensi.)

## Lampiran E — Keputusan terbuka untuk pemilik (default dipakai bila belum dijawab)

| # | Pertanyaan | Default sementara |
|---|---|---|
| E-1 | Nama pembuat yang benar untuk meta author dan footer? (saat ini berbeda) | Jangan diubah; tandai TODO di PR |
| E-2 | Menampilkan hasil evaluasi eksternal (akurasi rendah) di dashboard admin? | Tidak; hanya tampilkan metadata evaluasi artefak + catatan keterbatasan |
| E-3 | Teks final Kebijakan Privasi untuk kurasi data dari umpan balik | **Disetujui pemilik 2026-11-28.** Teks di T4.6 (bagian "Data kurasi untuk pelatihan") menjadi final; tombol T4.3 boleh aktif di produksi |
| E-4 | Boleh menampilkan daftar tautan statis situs cek-fakta resmi di "Langkah selanjutnya"? | Tidak ada tautan eksternal |
| E-5 | Jumlah minimum baris per kelas dan batas ketidakseimbangan untuk pelatihan | 50 per kelas, peringatan di atas 70:30 (placeholder, bukan rekomendasi statistik) |
| E-6 | Bila backfill `content_hash` menemukan duplikat lama | Berhenti dan laporkan; jangan hapus otomatis |
| E-7 | Apakah checksum set external challenge boleh tersedia bagi aplikasi untuk mencegah kebocoran ke Data Kurasi? | Hanya peringatan teks |
| E-8 | Mengganti favicon: apakah ada logo resmi? | Ikon SVG sederhana evergreen |

## Lampiran F — Urutan dan ketergantungan (ringkas)

`T0.*` → `T1.1` → `T1.2/T1.3/T1.4/T1.5` → `T1.6/T1.7` → `T2.1/T2.2` → `T2.3` → `T2.4` → `T2.5–T2.11` → `T2.12` → `T3.1` → `T3.2/T3.3` → `T3.4` → `T3.5` → `T3.6` → `T3.7` → `T3.8/T3.9` → `T3.10` → `T4.1` → `T4.2` → `T4.3` (butuh T3.7) → `T4.4` → `T4.5` → `T4.6` → `T5.*`.

Ketergantungan penting: T1.4 ↔ T3.5 (data teknis pindah ke admin; jangan hapus dari publik sebelum admin siap menerimanya — boleh dikerjakan berpasangan dalam satu rilis), T3.6 setelah T3.5, T4.3 setelah T3.7, T4.5 setelah T4.1–T4.4.
