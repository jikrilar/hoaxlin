# RE.4 — QA visual

Tanggal: 2026-12-06. Branch: `chore/revisi-e-verification`.

## Lingkungan

Stack terisolasi (`-p hoaxlin-re2`, port 8100) dengan image `hoaxlin-app:re2`
(kode Tahap A–D), MySQL 8, RAG v1.2.0 (227 dokumen), BERT `v1.0.0`.

Data: 17 submission, 16 berkategori (setelah `categories:backfill`), 3
`completed`, tanggal rilis `2026-08-21`. Tidak ada data pengguna.

Tangkapan layar di `reports/revisi-client/after/re4/` — 20 berkas, 375/768/1280.

## Permukaan yang diperiksa

| Permukaan | Berkas | Hasil |
|---|---|---|
| `/statistik` bagian kategori | `statistik-*`, `statistik-full-*` | grafik bertumpuk + tabel pendamping, "Belum dikategorikan" muncul, 375 tanpa overflow |
| `/hasil/2` dengan referensi | `hasil-with-refs-*` | 2 referensi, "Kemiripan dengan teks Anda" 76%/80%, kategori Kesehatan, "v1.0.0 · dirilis 21 Agustus 2026" |
| `/hasil/17` tanpa referensi | `hasil-no-refs-*` | "Tidak ditemukan referensi yang cukup relevan pada basis pengetahuan saat ini." |
| Footer / beranda | `home-*` | "dirilis 21 Agustus 2026" tampil |
| Admin dashboard | `admin-dashboard-*` | tab **Kategori** ada, status layanan, model data |
| Tabel Versi Model | `admin-model-versions-*` | kolom **Dirilis = 21/08/2026**, status Aktif, akurasi 100% |

## Audit terukur (bukan penilaian mata)

Dijalankan lewat DevTools Protocol pada halaman nyata.

### Overflow horizontal

| Halaman | 375 | 768 | 1280 |
|---|---|---|---|
| `/hasil/2` | tidak | tidak | tidak |

`document.scrollWidth === window.innerWidth` pada ketiga lebar.

### Focus ring (Tab keyboard sungguhan)

14 elemen pertama berurutan mendapat outline:

| Elemen | Outline |
|---|---|
| Skip link, nav, akun, "Kembali ke beranda" | `solid 3px` `rgb(35, 92, 80)` |
| Tombol istilah (`Skor Keyakinan Model?`, `model analisis?`, `basis pengetahuan?`) | `solid 2px` `rgb(35, 92, 80)` |
| Tautan sumber referensi, "Buka sumber" | `solid 3px` `rgb(35, 92, 80)` |

Catatan: `:focus-visible` memang tidak muncul untuk `el.focus()` programatik —
itu perilaku CSS yang benar, bukan cacat. Tab keyboard membuktikan ring ada.

### Kontras (WCAG AA)

Dihitung dari `color` efektif vs latar efektif untuk setiap elemen teks:

| Halaman | Pelanggaran AA |
|---|---|
| `/statistik` | **0** |
| `/hasil/2` | **0** |

Ambang: 4,5:1 teks normal, 3:1 teks besar (≥24px atau ≥18,66px bold).

### Target sentuh

Elemen di bawah 44×44 px yang terdeteksi: tautan teks inline (URL sumber
20px tinggi), tombol istilah 24–29px, dan radio 18×18 px. Semuanya adalah
**teks inline atau kontrol native**, bukan tombol aksi utama. Tombol aksi
("Periksa informasi lain", "Unduh PDF", "Salin ringkasan", "Kirim umpan balik")
berukuran ≥44px.

Temuan ini **pre-existing** dan tidak berasal dari perubahan Tahap D. Tidak
diperbaiki dalam RE.4 karena mengubah ukuran target inline akan merusak alur
teks; dicatat sebagai backlog aksesibilitas.

### Reduced motion

`resources/css/design-tokens.css:218` berisi
`@media (prefers-reduced-motion: reduce)`. Tidak ada animasi yang berjalan
tanpa guard tersebut.

## Catatan dari dashboard

Kartu "Status layanan" menampilkan OpenAI **OK** meski kredensial mengembalikan
401 (temuan RE.2). Labelnya berbunyi "API key terkonfigurasi, kesehatan provider
tidak diperiksa" — jadi status itu jujur, bukan klaim provider sehat.

## Yang tidak diklaim

- Uji ini tidak mengukur kualitas penjelasan; explanation memakai placeholder
  karena OpenAI 401.
- Tidak ada uji PDF visual (RE.4 tidak memintanya; PDF tidak memakai Vite/JS).
- Tidak ada uji pembaca layar nyata; kontras dan fokus diukur secara terprogram.

## Kebersihan

- Stack uji dihentikan; volume `hoaxlin-re2_*` tetap ada dan dapat dihapus.
- Stack pemilik tidak disentuh.
