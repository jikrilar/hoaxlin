# Automated source verification - knowledge-base-v1.2.0

**Status: AUTOMATED_CHECKS_ONLY.** Tidak ada klaim human review atau owner approval di luar yang tercatat di `datasets/rag/knowledge-base-v1.2.0-candidates/human-review-sample.md` (persetujuan pemilik 2026-12-05 atas sampel kandidat). Pemeriksaan ini deterministik dan berbasis metadata halaman, domain sumber, title, angka, entitas, topik, dan cakupan istilah. Pemeriksaan otomatis bukan bukti kebenaran.

- Snapshot ini berisi 227 dokumen: 61 dokumen v1.1.1 dipertahankan identik, 166 tambahan dari kandidat v1.2.0.
- Tambahan diambil dari `datasets/rag/knowledge-base-v1.2.0-candidates/`: seluruh dokumen `APPROVED_BY_AUTOMATED_CHECKS` (137) ditambah 29 dokumen yang masuk sampel tinjauan pemilik.
- Snapshot v1.0.0, v1.1.0, dan v1.1.1 tidak diubah. Tidak ada laporan evaluasi historis yang ditimpa.
- Isi halaman sumber hanya diproses sementara saat audit; HTML mentah tidak disimpan.

## Distribusi sumber

| Source | Dokumen |
| --- | ---: |
| BMKG | 14 |
| Bank Indonesia | 4 |
| Kementerian Energi dan Sumber Daya Mineral (ESDM) | 1 |
| Kementerian Kesehatan RI | 4 |
| Kementerian Komunikasi dan Digital (Komdigi) | 6 |
| Kementerian Pendidikan Dasar dan Menengah | 2 |
| MAFINDO / TurnBackHoax.ID | 195 |
| Stasiun Pemantau Atmosfer Global Lore Lindu Bariri, BMKG | 1 |

## Distribusi topic

| Topic | Dokumen |
| --- | ---: |
| agama | 5 |
| bantuan-publik | 17 |
| bencana-cuaca | 44 |
| ekonomi-keuangan | 25 |
| energi | 17 |
| keamanan-digital | 1 |
| kesehatan | 41 |
| keuangan-digital | 6 |
| layanan-publik | 5 |
| lingkungan | 9 |
| olahraga | 6 |
| pemerintahan | 25 |
| pendidikan | 16 |
| penipuan | 5 |
| sosial-budaya | 5 |

## Catatan

- Gate otomatis pada `scripts/verify_rag_knowledge_base.py` bersifat konservatif; label `TOO_SHORT` pada laporan kandidat merujuk pada gate `sufficient_content` (cakupan istilah/entitas), bukan panjang ringkasan.
- 29 dokumen pada snapshot ini berasal dari sampel tinjauan pemilik yang belum lolos gate otomatis; persetujuan pemilik mencakup sampel tersebut, bukan seluruh kandidat.
- Snapshot ini tidak mengubah label atau confidence classifier, tidak mengubah threshold, dan tidak menjalankan training.
