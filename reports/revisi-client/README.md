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
- Laporan per tahap:
  - `stage-a.md` — Tahap A, tanggal rilis model BERT.
  - `stage-b.md` — Tahap B, kategori berita dan statistik.
  - `rag/` — Tahap D, evaluasi relevansi RAG (`baseline/`,
    `threshold-decision.md`, `summary.md`).
  - `category-eval/` — RB.2e, evaluasi klasifikasi kategori.
  - `final.md` — RE.1, regresi penuh akhir.
  - `after/` — RE.4, tangkapan layar QA visual.
  - `deploy-runbook.md` — RE.5, runbook rilis untuk pemilik.

Direktori laporan lain di `reports/` bersifat bukti historis dan tidak ditimpa.
