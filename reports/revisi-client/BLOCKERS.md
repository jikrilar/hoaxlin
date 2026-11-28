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
