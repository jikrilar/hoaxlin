# RD.3 — Sweep ambang `min_score`

Tanggal: 2026-12-06. Branch: `feat/revisi-d-rag-relevance`.

## Konfigurasi

| Item | Nilai |
|---|---|
| Dataset | `evaluation-v2`, 121 query (77 positif, 44 negatif) |
| Korpus | `knowledge-base-v1.2.0`, 227 dokumen |
| Embedding | `paraphrase-multilingual-MiniLM-L12-v2`, revisi `e8f8c211226b894fcb81acc59f3b34ba3efd5f42` |
| `top_k` | 3 |
| Kandidat `min_score` | 0,200–0,700, langkah 0,025 (21 nilai) |

## Hasil sweep

| `min_score` | Coverage | Recall@3 | Precision@3 | nDCG@3 | MRR | Query negatif yang mengembalikan dokumen |
|---|---|---|---|---|---|---|
| 0.200 | 1.000 | 0.8593 | 0.2424 | 0.9079 | 0.9610 | 1.0000 |
| 0.225 | 1.000 | 0.8593 | 0.2424 | 0.9079 | 0.9610 | 1.0000 |
| 0.250 | 1.000 | 0.8593 | 0.2424 | 0.9079 | 0.9610 | 1.0000 |
| 0.275 | 0.983 | 0.8593 | 0.2424 | 0.9079 | 0.9610 | 0.9545 |
| 0.300 | 0.983 | 0.8593 | 0.2424 | 0.9079 | 0.9610 | 0.9545 |
| 0.325 | 0.967 | 0.8593 | 0.2424 | 0.9079 | 0.9610 | 0.9091 |
| 0.350 | 0.950 | 0.8528 | 0.2397 | 0.9015 | 0.9545 | 0.8636 |
| 0.375 | 0.901 | 0.8528 | 0.2397 | 0.9015 | 0.9545 | 0.7727 |
| 0.400 | 0.868 | 0.8528 | 0.2397 | 0.9015 | 0.9545 | 0.6818 |
| 0.425 | 0.826 | 0.8463 | 0.2369 | 0.8993 | 0.9545 | 0.5682 |
| 0.450 | 0.802 | 0.8463 | 0.2369 | 0.8993 | 0.9545 | 0.5000 |
| 0.475 | 0.744 | 0.8463 | 0.2369 | 0.8993 | 0.9545 | 0.3409 |
| 0.500 | 0.711 | 0.8398 | 0.2342 | 0.8971 | 0.9545 | 0.2500 |
| 0.525 | 0.686 | 0.8398 | 0.2342 | 0.8971 | 0.9545 | 0.1818 |
| 0.550 | 0.661 | 0.8139 | 0.2259 | 0.8749 | 0.9416 | 0.1364 |
| 0.575 | 0.653 | 0.7944 | 0.2204 | 0.8639 | 0.9351 | 0.1364 |
| 0.600 | 0.595 | 0.7706 | 0.2121 | 0.8320 | 0.8961 | 0.0682 |
| 0.625 | 0.562 | 0.7381 | 0.2011 | 0.8032 | 0.8701 | 0.0227 |
| 0.650 | 0.521 | 0.6797 | 0.1846 | 0.7469 | 0.8052 | 0.0227 |
| 0.675 | 0.446 | 0.6017 | 0.1625 | 0.6540 | 0.7013 | 0.0000 |
| 0.700 | 0.397 | 0.5368 | 0.1460 | 0.5817 | 0.6234 | 0.0000 |

`coverage` = persentase query yang masih mengembalikan minimal satu dokumen.

![Kurva sweep ambang: recall@3 dan persentase query negatif yang mengembalikan dokumen terhadap min_score](threshold-sweep.svg)

## Kriteria pemilihan (ditetapkan sebelum melihat hasil)

Plan RD.3 menyarankan, sebagai titik diskusi:

1. **≥90% query negatif** menghasilkan nol dokumen;
2. **kehilangan recall query positif ≤15%** dibanding baseline.

Keduanya dihitung dari baseline `recall@3 = 0,8593`.

| `min_score` | Query negatif nol | Recall@3 | Kehilangan recall | Lolos kriteria |
|---|---|---|---|---|
| 0,550 | 86,4% | 0,8139 | 5,3% | tidak (negatif <90%) |
| 0,575 | 86,4% | 0,7944 | 7,6% | tidak (negatif <90%) |
| **0,600** | **93,2%** | **0,7706** | **10,3%** | **ya** |
| 0,625 | 97,7% | 0,7381 | 14,1% | ya (margin tipis) |
| 0,650 | 97,7% | 0,6797 | 20,9% | tidak (recall loss >15%) |

Hanya **0,600** dan **0,625** yang memenuhi kedua kriteria.

## Keputusan: `min_score = 0,600` (E-6, 2026-12-06)

Pemilik memilih 0,600 pada 2026-12-06 (E-6). Alasan memilih 0,600, bukan 0,625:

- 0,625 melewati batas kehilangan recall 14,1% — hanya 0,9 poin di bawah ambang
  15%, sehingga perubahan kecil pada dataset bisa langsung melanggarnya.
- 0,600 mempertahankan recall 0,7706 (kehilangan 10,3%), memberi margin 4,7 poin.
- 0,600 sudah menurunkan false reference dari 1,000 ke 0,068: 41 dari 44 query
  negatif tidak lagi menampilkan dokumen.
- Presisi tidak berubah banyak di kedua titik (0,212 vs 0,201); tidak ada alasan
  memilih yang lebih agresif.

### Efek pada perilaku produk

| | Tanpa ambang | `min_score = 0,600` |
|---|---|---|
| Query negatif yang menampilkan rujukan | 100% | **6,8%** |
| Query positif yang kehilangan rujukan | 0% | 22,9% |
| Recall@3 | 0,8593 | 0,7706 |
| nDCG@3 | 0,9079 | 0,8320 |
| MRR | 0,9610 | 0,8961 |

Trade-off eksplisit: sekitar 1 dari 5 query positif akan menampilkan "tidak
ditemukan referensi" meski ada dokumen relevan, ditukar dengan 93% query di luar
topik KB yang kini benar-benar kosong. Untuk kasus pemakaian Hoaxlin — di mana
referensi yang salah lebih membahayakan daripada referensi yang kosong — arah
ini sesuai, tetapi keputusannya milik pemilik (E-6).

## Uji stabilitas (leave-one-out)

Setiap query dihapus satu per satu lalu metrik dihitung ulang pada 120 query
sisanya, untuk melihat apakah pilihan 0,600 bergantung pada satu query.

| `min_score` | Recall@3 rata-rata | sd | Recall minimum | falseRef rata-rata | sd | falseRef maksimum |
|---|---|---|---|---|---|---|
| 0,600 | 0,7706 | 0,0036 | 0,7675 | 0,0682 | 0,0035 | 0,0698 |

Variasi antar lipatan sangat kecil (<0,4 poin). Tidak ada satu query pun yang
menggeser kesimpulan, sehingga 0,600 bukan artefak satu contoh.

Uji leave-one-out untuk 0,625 tidak diselesaikan: perhitungannya berjalan 264
kali evaluasi ulang dan dihentikan setelah lipatan 0,600 selesai. Angka
full-sample 0,625 tetap tersedia di tabel sweep, tetapi klaim stabilitasnya
belum diukur.

## Yang TIDAK dilakukan

- Tidak ada ambang yang diterapkan ke runtime pada tahap ini.
  `RAG_MIN_SCORE` tetap kosong; `RagRetriever` tetap meminta `top_k=3` tanpa
  ambang.
- Tidak ada perubahan `config/services.php`, `docker-compose.yml`, atau
  `.env.example`.
- Angka ini berasal dari judgment **DRAFT** (E-5). Persetujuan judgment harus
  mendahului keputusan ambang.

## Keputusan pemilik (E-6)

Pemilik memilih **0,600** pada 2026-12-06. Pilihan alternatif yang dipertimbangkan:

- **(a) Terima 0,600** — recall turun 10,3%, query negatif bersih 93,2%.
- **(b) Terima 0,625** — query negatif bersih 97,7%, recall turun 14,1% (margin tipis).
- **(c) Tolak keduanya** — pertahankan tanpa ambang, atau minta evaluasi dengan
  set yang lebih besar dulu.

Setelah E-6 diputuskan, RD.5 menerapkan nilai itu ke `config/services.php`,
`docker-compose.yml`, `.env.example`, `.env.docker.example`, dan dokumentasi.
