# T5.2 - QA Lintas Perangkat (after-final)

Tanggal: 2026-11-26. Branch `feat/frontend-revamp-s4`, HEAD `1a27124`.
Aplikasi berjalan di container `hoaxlin-app:test` (`php artisan serve`), SQLite hasil
`migrate` + `DatabaseSeeder`, `APP_DEBUG=false`, aset dari stage `frontend-build`.

## 1. Screenshot after-final (57 berkas, 375/768/1280)

Direktori ini berisi berkas berikut:

| Kelompok | Halaman |
| --- | --- |
| Publik | `home`, `cara-kerja`, `tentang`, `kebijakan-privasi`, `statistik`, `login`, `register` |
| Hasil & akun | `hasil-selesai` (#1), `hasil-meragukan` (#6), `hasil-gagal` (#9), `riwayat`, `profil` |
| Admin | `admin-dashboard`, `admin-datasets`, `admin-model-versions`, `admin-feedback`, `admin-submissions`, `admin-users`, `admin-admin-logs` |

Hasil ukur di browser untuk setiap halaman: `documentElement.scrollWidth - clientWidth = 0`
di 375/768/1280, tepat satu `<h1>` di `main`, empat landmark (header/nav/main/footer).

## 2. Keyboard-only

| Pemeriksaan | Hasil |
| --- | --- |
| Urutan fokus beranda | `hl-skip-link` → wordmark → Periksa → Cara kerja → Statistik → Tentang → menu akun → tab input → panel teks → `#teks-input` → `#captcha-answer` → tombol submit |
| Skip-link | `href="#main-content"`, `main[tabindex="-1"]` |
| Fokus terlihat | `outline: 3px solid` pada setiap kontrol yang difokuskan, termasuk panel admin |
| Admin | `Skip to content` → wordmark → dua tombol header → Periksa → Pemeriksaan → Umpan Balik → tombol → Versi Model → Data Kurasi (semua ber-outline 3px) |
| Tombol menu mobile | 44px, `aria-expanded` berubah (diuji T2.12, tidak berubah sejak) |

## 3. Pembaca layar (struktur DOM)

| Halaman | Temuan |
| --- | --- |
| `home`, `hasil`, `statistik` | `img` tanpa `alt` = 0; tombol tanpa nama aksesibel = 0; 1 `h1`; 4 landmark |
| Form beranda | 15 kontrol; satu-satunya tanpa `label[for]` adalah honeypot `website` (disembunyikan dari pembaca layar secara sengaja) |
| Form beranda | `_token` (CSRF) ada, `captcha_answer` ada, `enctype="multipart/form-data"` |

Batas: diuji lewat struktur aksesibilitas DOM, bukan NVDA/JAWS/VoiceOver.

## 4. Zoom 200%

Viewport 640 CSS px @2: `scrollWidth - clientWidth = 0` di beranda. Sama seperti T2.12;
tidak ada regresi dari tahap 4.

## 5. Reduced motion

`prefers-reduced-motion: reduce` → `--ds-motion-fast: 0s`, `--ds-motion-rise: 0px`.

## 6. Kontras WCAG AA (dihitung dari token, tidak berubah sejak T2.12)

| Pasangan | Rasio | Status |
| --- | --- | --- |
| `--ds-text-muted` / `--ds-bg-subtle` | 4.59:1 | PASS |
| `--ds-text-muted` / `--ds-bg-canvas` | 4.78:1 | PASS |
| `--ds-text-muted` / `--ds-bg-surface` | 5.17:1 | PASS |
| `--ds-text-body` / `--ds-bg-subtle` | 8.13:1 | PASS |
| `--ds-text-primary` / `--ds-bg-canvas` | 13.52:1 | PASS |
| `--ds-link` / `--ds-bg-canvas` | 7.14:1 | PASS |
| `--ds-text-inverse` / `--ds-action-primary` | 7.73:1 | PASS |
| `--ds-danger-fg` / `--ds-danger-bg` | 5.73:1 | PASS |
| `--ds-warning-fg` / `--ds-warning-bg` | 6.02:1 | PASS |
| `--ds-success-fg` / `--ds-success-bg` | 6.48:1 | PASS |
| `--ds-info-fg` / `--ds-info-bg` | 6.34:1 | PASS |

## 7. Target sentuh ≥ 44px

Diukur di 375px untuk kontrol yang bukan tautan inline di dalam paragraf:

| Halaman | Kontrol < 44px | Catatan |
| --- | --- | --- |
| Beranda | 3 | wordmark (26px & 20px) dan satu tautan teks "Baca Kebijakan Privasi" (20px) |
| Hasil | 6 | wordmark + empat pemicu istilah (`hl-term__trigger`, 24–29px) |
| Statistik | 3 | wordmark + satu pemicu istilah |

Semua temuan adalah **tautan teks dan pemicu istilah inline**, bukan tombol aksi. Ini sama
dengan keadaan Tahap 2/3: `hl-term__trigger` sengaja inline agar tidak menggeser teks
(aturan komponen T1.1), dan wordmark adalah tautan identitas di header. Tombol aksi
(`hl-button`, tombol Filament) memakai `min-block-size: 2.75rem` = 44px.

## 8. Konsol & jaringan

Tidak ada error konsol, `pageerror`, atau request gagal pada 11 halaman yang dimuat
(7 publik, riwayat, dashboard admin, Data Kurasi, Versi Model).

## 9. Batas

- **Hanya Chromium** tersedia di host (`/usr/bin/chromium` + Chromium headless dari
  Playwright). Firefox/WebKit tidak terpasang dan tidak dapat diunduh pada pemeriksaan
  ini, jadi uji browser kedua **tidak dilakukan** — bukan dinyatakan lulus.
- Halaman hasil untuk pemeriksaan gagal (#9) hanya dapat dibuka pemiliknya; screenshot
  diambil setelah login sebagai pemilik submission tersebut.
- Admin diuji dengan akun `admin@hoaxlin.id` dari `UserSeeder` (fixture, bukan data
  pengguna nyata).
- Angka kontras dihitung dari nilai token, bukan sampling piksel render.
