# Automated source verification - knowledge-base-v1.2.0-candidates

**Status: AUTOMATED_CHECKS_ONLY.** Tidak ada klaim human review atau owner approval. Pemeriksaan ini deterministik dan berbasis metadata halaman, domain sumber, title, angka, entitas, topik, dan cakupan istilah. Pemeriksaan otomatis bukan bukti kebenaran dan bukan pengganti penilaian entailment manusia.

- Candidate snapshot: kandidat v1.2.0 (31 dokumen; tanpa dokumen legacy).
- Kandidat baru yang diperiksa: 31.
- 24 `APPROVED_BY_AUTOMATED_CHECKS`; 6 `EXCLUDED_BY_AUTOMATED_CHECKS`; 1 `REVIEW_REQUIRED`.
- Final snapshot menyertakan 0 dokumen legacy (berkas kandidat tidak memuat snapshot v1.1.1) dan 24 tambahan yang lolos semua gate otomatis.
- Ringkasan kandidat baru <30 kata sebelum filtering: 0; di final snapshot: 0. Perbaikan ringkasan otomatis: 0.
- Snapshot v1.0.0, v1.1.0, dan v1.1.1 tidak berubah; tidak ada snapshot v1.2.0 yang dibuat.
- Isi halaman sumber hanya diproses sementara saat audit; HTML mentah tidak disimpan di repository.

## Distribusi sumber (final snapshot)

| Source | Dokumen |
| --- | ---: |
| MAFINDO / TurnBackHoax.ID | 24 |

## Distribusi topic (final snapshot)

| Topic | Dokumen |
| --- | ---: |
| pemerintahan | 24 |

## Source verification summary

| Status | Count |
| --- | ---: |
| SOURCE_VERIFIED | 31 |
| SOURCE_UNREACHABLE | 0 |
| SOURCE_CONTENT_UNAVAILABLE | 0 |
| SOURCE_MISMATCH | 0 |

## Content verification summary

| Status | Count |
| --- | ---: |
| CONTENT_SUPPORTED | 24 |
| CONTENT_PARTIALLY_SUPPORTED | 7 |
| CONTENT_UNSUPPORTED | 0 |

## Per-document automated assessment

| ID | Source status | Content status | Decision | Checks/reason | HTTP | Final URL | Page title | Publisher metadata | Record date | Source date | Date check | Words | Title coverage | Content term coverage |
| --- | --- | --- | --- | --- | ---: | --- | --- | --- | --- | --- | --- | ---: | ---: | ---: |
| mafindo-20260929-bekukan-dpr | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/36975-salah-prabowo-resmi-bekukan-dpr-ri | [SALAH] Prabowo Resmi Bekukan DPR RI | null | 2026-09-29 | 2026-09-29 | MATCH | 67 | 1.0 | 0.658 |
| mafindo-20260929-pn-surakarta-ijazah | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/36974-salah-pengadilan-negeri-surakarta-menyatakan-ijazah-jokowi-palsu | [SALAH] Pengadilan Negeri Surakarta Menyatakan Ijazah Jokowi Palsu | null | 2026-09-29 | 2026-09-29 | MATCH | 63 | 1.0 | 0.778 |
| mafindo-20261006-purbaya-bank-dunia | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37048-salah-usai-dipecat-purbaya-jadi-pejabat-bank-dunia-pertama-dari-indonesia | [SALAH] Usai Dipecat, Purbaya Jadi Pejabat Bank Dunia Pertama dari Indonesia | null | 2026-10-06 | 2026-10-06 | MATCH | 72 | 1.0 | 0.684 |
| mafindo-20261006-purbaya-ketua-kpk | SOURCE_VERIFIED | CONTENT_PARTIALLY_SUPPORTED | EXCLUDED_BY_AUTOMATED_CHECKS | TOO_SHORT; no safe automatic paraphrase was available | 200 | https://turnbackhoax.id/articles/37046-salah-purbaya-digadang-jadi-ketua-kpk | [SALAH] Purbaya Digadang Jadi Ketua KPK | null | 2026-10-06 | 2026-10-06 | MATCH | 66 | 1.0 | 0.643 |
| mafindo-20261007-lantik-purbaya | SOURCE_VERIFIED | CONTENT_PARTIALLY_SUPPORTED | REVIEW_REQUIRED | CONTENT_PARTIALLY_SUPPORTED; summary term coverage below conservative gate | 200 | https://turnbackhoax.id/articles/37077-salah-prabowo-kembali-lantik-purbaya | [SALAH] Prabowo Kembali Lantik Purbaya | null | 2026-10-07 | 2026-10-07 | MATCH | 64 | 1.0 | 0.513 |
| mafindo-20261008-kaesang-bgn | SOURCE_VERIFIED | CONTENT_PARTIALLY_SUPPORTED | EXCLUDED_BY_AUTOMATED_CHECKS | TOO_SHORT; no safe automatic paraphrase was available | 200 | https://turnbackhoax.id/articles/37105-salah-gibran-minta-kaesang-jabat-ketua-bgn | [SALAH] Gibran Minta Kaesang Jabat Ketua BGN | null | 2026-10-08 | 2026-10-08 | MATCH | 63 | 1.0 | 0.647 |
| mafindo-20261010-solo-provinsi | SOURCE_VERIFIED | CONTENT_PARTIALLY_SUPPORTED | EXCLUDED_BY_AUTOMATED_CHECKS | TOO_SHORT; no safe automatic paraphrase was available | 200 | https://turnbackhoax.id/articles/37114-salah-solo-bakal-jadi-provinsi-di-tahun-2027 | [SALAH] Solo Bakal Jadi Provinsi di Tahun 2027 | null | 2026-10-10 | 2026-10-10 | MATCH | 67 | 1.0 | 0.758 |
| mafindo-20261012-hadiah-timnas | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37128-salah-prabowo-beri-hadiah-mobil-dan-uang-triliunan-rupiah-ke-pemain-timnas | [SALAH] Prabowo Beri Hadiah Mobil dan Uang Triliunan Rupiah ke Pemain Timnas | null | 2026-10-12 | 2026-10-12 | MATCH | 74 | 1.0 | 0.676 |
| mafindo-20261012-mahfud-jaksa-agung | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37129-salah-mahfud-md-dilantik-jadi-jaksa-agung | [SALAH] Mahfud MD Dilantik Jadi Jaksa Agung | null | 2026-10-12 | 2026-10-12 | MATCH | 63 | 1.0 | 0.6 |
| mafindo-20261012-mk-ijazah-sah | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37127-salah-mk-putuskan-ijazah-gibran-sah | [SALAH] MK Putuskan Ijazah Gibran Sah | null | 2026-10-12 | 2026-10-12 | MATCH | 68 | 1.0 | 0.73 |
| mafindo-20261013-mk-foto-gibran | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37148-salah-mk-melarang-pemasangan-foto-gibran-di-sekolah | [SALAH] MK Melarang Pemasangan Foto Gibran di Sekolah | null | 2026-10-13 | 2026-10-13 | MATCH | 68 | 1.0 | 0.781 |
| mafindo-20261015-mk-diskualifikasi | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37220-salah-mk-kabulkan-permohonan-diskualifikasi-wapres-gibran | [SALAH] MK Kabulkan Permohonan Diskualifikasi Wapres Gibran | null | 2026-10-15 | 2026-10-15 | MATCH | 69 | 1.0 | 0.615 |
| mafindo-20261016-ombudsman | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37227-salah-ketua-ombudsman-diganti-usai-sidak-lapas-cibinong | [SALAH] Ketua Ombudsman Diganti Usai Sidak Lapas Cibinong | null | 2026-10-16 | 2026-10-16 | MATCH | 72 | 1.0 | 0.657 |
| mafindo-20261019-iringan-pejabat | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37250-salah-aturan-baru-iringan-pejabat-jadi-urutan-prioritas-pertama | [SALAH] Aturan Baru: Iringan Pejabat Jadi Urutan Prioritas Pertama | null | 2026-10-19 | 2026-10-19 | MATCH | 72 | 1.0 | 0.857 |
| mafindo-20261021-cluster-rusun | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37263-salah-kementerian-pu-larang-developer-bangun-cluster-wajib-rusun | [SALAH] Kementerian PU Larang Developer Bangun Cluster, Wajib Rusun | null | 2026-10-21 | 2026-10-21 | MATCH | 66 | 1.0 | 0.875 |
| mafindo-20261021-usia-capres | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37264-salah-mk-ubah-batas-usia-minimal-capres-dan-cawapres-jadi-33-tahun | [SALAH] MK Ubah Batas Usia Minimal Capres dan Cawapres Jadi 33 Tahun | null | 2026-10-21 | 2026-10-21 | MATCH | 70 | 1.0 | 0.706 |
| mafindo-20261022-mbg-karhutla | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37272-salah-mbg-berhenti-sementara-anggaran-dialihkan-pemadaman-karhutla | [SALAH] MBG Berhenti Sementara, Anggaran Dialihkan Pemadaman Karhutla | null | 2026-10-22 | 2026-10-22 | MATCH | 71 | 1.0 | 0.778 |
| mafindo-20261028-truk-tol | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37308-salah-aturan-baru-semua-jenis-truk-dilarang-pakai-jalan-tol | [SALAH] Aturan Baru: Semua Jenis Truk Dilarang Pakai Jalan Tol | null | 2026-10-28 | 2026-10-28 | MATCH | 73 | 1.0 | 0.816 |
| mafindo-20261029-dprd-unjuk-rasa | SOURCE_VERIFIED | CONTENT_PARTIALLY_SUPPORTED | EXCLUDED_BY_AUTOMATED_CHECKS | TOO_SHORT; no safe automatic paraphrase was available | 200 | https://turnbackhoax.id/articles/37322-salah-kantor-dprd-tidak-boleh-jadi-lokasi-unjuk-rasa | [SALAH] Kantor DPRD Tidak Boleh Jadi Lokasi Unjuk Rasa | null | 2026-10-29 | 2026-10-29 | MATCH | 75 | 1.0 | 0.723 |
| mafindo-20261030-denda-karhutla | SOURCE_VERIFIED | CONTENT_PARTIALLY_SUPPORTED | EXCLUDED_BY_AUTOMATED_CHECKS | TOO_SHORT; no safe automatic paraphrase was available | 200 | https://turnbackhoax.id/articles/37333-salah-malaysia-dan-brunei-layangkan-denda-ke-indonesia-atas-kerugian-asap-karhutla | [SALAH] Malaysia dan Brunei Layangkan Denda ke Indonesia atas Kerugian Asap Karhutla | null | 2026-10-30 | 2026-10-30 | MATCH | 67 | 1.0 | 0.59 |
| mafindo-20261105-boikot-medsos | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37375-salah-prabowo-minta-rakyat-indonesia-serukan-boikot-medsos | [SALAH] Prabowo Minta Rakyat Indonesia Serukan Boikot Medsos | null | 2026-11-05 | 2026-11-05 | MATCH | 67 | 1.0 | 0.568 |
| mafindo-20261105-dapur-mbg-who | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37369-salah-dapur-mbg-dipantau-langsung-oleh-who | [SALAH] Dapur MBG Dipantau Langsung oleh WHO | null | 2026-11-05 | 2026-11-05 | MATCH | 70 | 1.0 | 0.973 |
| mafindo-20261105-wisma-mpr | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37365-salah-jkt-membara-rumah-din4s-mpr-di-bakar-hingg4-h4bis | [SALAH] &quot;JKT MEMBARA !! RUMAH DIN4S MPR DI BAKAR HINGG4 H4BIS&quot; | null | 2026-11-05 | 2026-11-05 | MATCH | 61 | 1.0 | 0.697 |
| mafindo-20261109-kedubes-singapura | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37399-salah-kantor-kedubes-singapura-di-indonesia-resmi-ditutup-paksa-pemerintah | [SALAH] Kantor Kedubes Singapura di Indonesia Resmi Ditutup Paksa Pemerintah | null | 2026-11-09 | 2026-11-09 | MATCH | 71 | 1.0 | 0.8 |
| mafindo-20261109-tni-pasien-jiwa | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37403-salah-tni-bakal-berikan-pasien-gangguan-jiwa-pelatihan-militer | [SALAH] TNI Bakal Berikan Pasien Gangguan Jiwa Pelatihan MIliter | null | 2026-11-09 | 2026-11-09 | MATCH | 75 | 1.0 | 0.889 |
| mafindo-20261118-putus-diplomatik | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37482-salah-indonesia-resmi-putus-hubungan-diplomatik-dan-larang-ekspor-sda-ke-singapura | [SALAH] Indonesia Resmi Putus Hubungan Diplomatik dan Larang Ekspor SDA ke Singapura | null | 2026-11-18 | 2026-11-18 | MATCH | 63 | 1.0 | 0.767 |
| mafindo-20261121-demo-tni-polri | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37499-salah-prabowo-meminta-tni-dan-polri-menindaklanjuti-aksi-demonstrasi-belakangan-ini | [SALAH] Prabowo Meminta TNI dan Polri Menindaklanjuti Aksi Demonstrasi Belakangan Ini | null | 2026-11-21 | 2026-11-21 | MATCH | 67 | 1.0 | 0.769 |
| mafindo-20261123-mantan-kapolri | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37504-salah-prabowo-kumpulkan-10-mantan-kapolri-untuk-bahas-pembubaran-polri-dan-pengalihan-tugasnya-ke | [SALAH] Prabowo Kumpulkan 10 Mantan Kapolri untuk Bahas Pembubaran Polri dan Pengalihan Tugasnya ke TNI | null | 2026-11-23 | 2026-11-23 | MATCH | 63 | 1.0 | 0.636 |
| mafindo-20261124-sim-seumur-hidup | SOURCE_VERIFIED | CONTENT_PARTIALLY_SUPPORTED | EXCLUDED_BY_AUTOMATED_CHECKS | TOO_SHORT; no safe automatic paraphrase was available | 200 | https://turnbackhoax.id/articles/37522-salah-kapolri-suyudi-umumkan-kebijakan-sim-seumur-hidup | [SALAH] Kapolri Suyudi Umumkan Kebijakan SIM Seumur Hidup | null | 2026-11-24 | 2026-11-24 | MATCH | 67 | 1.0 | 0.806 |
| mafindo-20261204-sugiono-wapres | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37621-salah-sugiono-resmi-terpilih-jadi-wapres | [SALAH] Sugiono Resmi Terpilih Jadi Wapres | null | 2026-12-04 | 2026-12-04 | MATCH | 74 | 1.0 | 0.591 |
| mafindo-20261205-prabowo-mbg | SOURCE_VERIFIED | CONTENT_SUPPORTED | APPROVED_BY_AUTOMATED_CHECKS | all deterministic gates passed | 200 | https://turnbackhoax.id/articles/37631-salah-prabowo-ancam-tidak-mau-jadi-presiden-lagi-jika-rakyat-tolak-mbg | [SALAH] Prabowo Ancam Tidak Mau Jadi Presiden Lagi jika Rakyat Tolak MBG | null | 2026-12-05 | 2026-12-05 | MATCH | 74 | 1.0 | 0.625 |

## Excluded or unresolved candidates

Dokumen dengan `CONTENT_PARTIALLY_SUPPORTED` tetap `REVIEW_REQUIRED` dan tidak masuk final snapshot. Dokumen `TOO_SHORT` dikeluarkan bila tidak ada cara aman membentuk parafrasa baru dari materi sumber tanpa menyalin atau menambah fakta.

- `mafindo-20261006-purbaya-ketua-kpk`: `EXCLUDED_BY_AUTOMATED_CHECKS`; `TOO_SHORT; no safe automatic paraphrase was available`.
- `mafindo-20261007-lantik-purbaya`: `REVIEW_REQUIRED`; `CONTENT_PARTIALLY_SUPPORTED; summary term coverage below conservative gate`.
- `mafindo-20261008-kaesang-bgn`: `EXCLUDED_BY_AUTOMATED_CHECKS`; `TOO_SHORT; no safe automatic paraphrase was available`.
- `mafindo-20261010-solo-provinsi`: `EXCLUDED_BY_AUTOMATED_CHECKS`; `TOO_SHORT; no safe automatic paraphrase was available`.
- `mafindo-20261029-dprd-unjuk-rasa`: `EXCLUDED_BY_AUTOMATED_CHECKS`; `TOO_SHORT; no safe automatic paraphrase was available`.
- `mafindo-20261030-denda-karhutla`: `EXCLUDED_BY_AUTOMATED_CHECKS`; `TOO_SHORT; no safe automatic paraphrase was available`.
- `mafindo-20261124-sim-seumur-hidup`: `EXCLUDED_BY_AUTOMATED_CHECKS`; `TOO_SHORT; no safe automatic paraphrase was available`.

## Duplicates

- Exact duplicate pairs: none detected by normalized-content check.
- Same-source near-duplicate pairs (deterministic token Jaccard screen; candidates, not confirmed duplicates): none detected.
- Different-source articles are not removed solely for discussing the same claim.

## Inherited preliminary overlap flags

The v1.1.0 candidate report summary claimed 16 possible overlap flags. This audit found 0 explicit document-level overlap notes in its review table; the earlier summary count could not be confirmed from those rows. These notes are not confirmed duplicates. The stricter same-source token screen above did not detect a near-duplicate pair; different-source items remain independently sourced unless their normalized content is an exact duplicate.

- No prior overlap flags were present in the candidate report.

## Automatically corrected metadata

- None. No summary was rewritten automatically; a safe factual paraphrase could not be generated deterministically.

## Method limitations

The checker parses visible article/main text and structured metadata; it does not use an LLM or claim semantic entailment. Content is marked supported only when title coverage, topic cues, key-term coverage, verdict cues, entity checks, and explicit numeric mentions pass together. A false-positive semantic match is still possible; use this artifact as an automated screen, not as human approval or a truth label.
