# Laporan & Artefak — Revisi Client

Direktori ini menyimpan baseline, hasil verifikasi asumsi, laporan per tahap, dan
artefak evaluasi untuk pelaksanaan
[`PLAN-revisi-client.md`](../../PLAN-revisi-client.md).

Rencana tersebut mencakup tiga permintaan client: statistik per kategori berita,
relevansi referensi RAG, dan tanggal rilis model BERT. Aturan proyek
([`AGENTS.md`](../../AGENTS.md)) tetap berlaku dan mengalahkan rencana bila
bertentangan.

## Daftar isi

- [Baseline (`baseline.md`)](baseline.md) — hasil eksekusi seluruh pemeriksaan
  `AGENTS.md` §6 / plan §0.3 sebelum perubahan, termasuk lulus/gagal/skip/warning
  dan blocker lingkungan.
- [Verifikasi asumsi (`verifikasi.md`)](verifikasi.md) — status setiap item
  **⚠ VERIFIKASI** di plan: terkonfirmasi, berbeda, atau tidak bisa dipastikan.
- [Blocker (`BLOCKERS.md`)](BLOCKERS.md) — catatan blocker dan keputusan pemilik
  yang belum ada.
- Data evaluasi: [`datasets/category-eval-v1/`](../../datasets/category-eval-v1/) — label disetujui pemilik (E-4, 2026-12-06).
- Laporan per tahap:
  - `stage-a.md` — Tahap A, tanggal rilis model BERT.
  - `stage-b.md` — Tahap B, kategori berita dan statistik.
  - `rag/` — Tahap D, evaluasi relevansi RAG. `rd1.md` (set v2), `baseline/`
    (RD.2), `threshold-decision.md` (RD.3), `rd4.md` (filter kategori, tidak
    diaktifkan), `rd6.md` (tampilan tidak ditemukan vs layanan gagal),
    `summary.md` (RD.7 ringkasan tahap).
  - `category-eval/` — RB.2e, set 132 klaim + baseline/sweep; label disetujui pemilik (E-4, 2026-12-06).
  - `re2.md`, `re3.md`, `re4.md` — RE.2 tumpukan nyata, RE.3 MySQL 8, RE.4 QA visual.
  - `final.md` — RE.1, regresi penuh akhir.
  - `summary.md` — ringkasan akhir seluruh tahap, keputusan pemilik, dan batasan.
  - `after/` — RE.4, tangkapan layar QA visual.
  - `deploy-runbook.md` — RE.5, runbook rilis untuk pemilik.

Direktori laporan lain di `reports/` bersifat bukti historis dan tidak ditimpa.
