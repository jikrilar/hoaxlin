# Tahap D — Ringkasan evaluasi relevansi RAG

Tanggal: 2026-12-06. Branch: `feat/revisi-d-rag-relevance` (dari `main` `3715862`).

## Hasil akhir

| Keputusan | Nilai | Dokumen |
|---|---|---|
| `RAG_MIN_SCORE` | **0,60** (E-6, 2026-12-06) | `threshold-decision.md` |
| Judgment `evaluation-v2` | **disetujui** (E-5) | `datasets/rag/evaluation-v2/relevance-review.md` |
| Filter kategori | **tidak diaktifkan** | `rd4.md` |
| Tampilan "tidak ditemukan" | dibedakan dari layanan gagal | `rd6.md` |

## Baseline vs ambang produksi

| Metrik @3 | Baseline (`min_score=0`) | Produksi (`min_score=0,60`) |
|---|---|---|
| MRR | 0,9610 | 0,8961 |
| `answerable_hit` | 0,9740 | 0,8961 |
| `answerable_recall` | 0,8593 | 0,7706 |
| nDCG | 0,9079 | 0,8320 |
| `fixed_precision` | 0,2424 | 0,2121 |
| Query negatif yang mengembalikan dokumen | **1,0000** | **0,0682** |
| `answerable_empty_rate` | 0,0000 | 0,1039 |

Sumber: `baseline/rd2-top3.json`, `sweep-rd3.json`.

## Batasan yang harus dibaca bersama angka

1. **Ukuran set kecil.** 121 query, 12 per kategori Lampiran A. Satu salah
   klasifikasi menggeser akurasi kategori ~8 poin; satu query menggeser recall
   ~1,3 poin.
2. **Sumber query tunggal.** Semua 121 klaim ditulis ulang dari artikel MAFINDO.
   Kosakata lebih sempit daripada input pengguna nyata, dan tidak ada query
   berbahasa daerah atau campuran.
3. **KB hanya v1.2.0 (227 dokumen).** Precision 0,21–0,24 sebagian karena korpus
   kecil: dokumen relevan yang belum ada tidak bisa ditemukan. Angka ini tidak
   mengukur kualitas model embedding secara umum.
4. **Tidak ada jaminan untuk topik di luar KB.** 44 query negatif membuktikan
   sistem awalnya selalu mengembalikan dokumen untuk topik apa pun. Ambang 0,60
   memperbaiki ini menjadi 6,8%, tetapi 6,8% sisanya masih menampilkan referensi
   untuk topik yang tidak ada di KB.
5. **Judgment satu penulis.** Disetujui pemilik, tetapi disusun agent; tidak ada
   penilai independen kedua.
6. **Angka presisi tidak boleh dibaca sebagai akurasi.** Similarity retrieval
   bukan confidence classifier; referensi terkait tidak otomatis mendukung
   kesimpulan.

## Failure analysis (ambang 0,60)

Dari 77 query positif, **69 tetap menemukan dokumen relevan**, **6 kehilangan**
seluruh hasil, dan **2 sudah gagal di baseline** (tidak pernah menemukan dokumen
relevan, bahkan tanpa ambang).

Enam kegagalan:

| Query | Topik dokumen emas |
|---|---|
| `ev2-025` MK diskualifikasi Wapres | `pemerintahan` |
| `ev2-045` undian Seabank | `penipuan`, `keamanan-digital` |
| `ev2-060` BPJS guru ASN | `layanan-publik` |
| `ev2-062` pemutihan pajak kendaraan | `layanan-publik` |
| `ev2-071` beasiswa unggulan | `pendidikan` |
| `ev2-082` orang utan Kalimantan | `lingkungan` |

Pola: semua berasal dari topik dengan **pasokan dokumen tipis** atau parafrase
yang jauh dari judul dokumen. Tabel supply vs demand:

| Topik | Dokumen | Dibutuhkan query |
|---|---|---|
| `bencana-cuaca` | 44 | 14 |
| `kesehatan` | 41 | 15 |
| `ekonomi-keuangan` | 25 | 8 |
| `pemerintahan` | 25 | 13 |
| `energi` | 17 | 6 |
| `bantuan-publik` | 17 | 11 |
| `pendidikan` | 16 | 11 |
| `lingkungan` | 9 | 3 |
| `keuangan-digital` | 6 | 2 |
| `olahraga` | 6 | 8 |
| `sosial-budaya` | 5 | 2 |
| `layanan-publik` | 5 | 4 |
| `agama` | 5 | 5 |
| `penipuan` | 5 | 5 |
| `keamanan-digital` | 1 | 2 |

Tiga topik dengan dokumen paling sedikit (`keamanan-digital` 1, `agama` 5,
`penipuan` 5) menampung 9 kebutuhan query. Dua dari enam kegagalan berada di
`layanan-publik` (5 dokumen) — topik dengan rasio kebutuhan/dokumen tertinggi.

## Saran perluasan KB berikutnya

Berdasarkan failure analysis, prioritas berikutnya **bukan** menambah dokumen
`bencana-cuaca` atau `kesehatan` (sudah 44 dan 41), melainkan:

1. **`layanan-publik` dan `bantuan-publik`** — 22 dokumen untuk 15 kebutuhan;
   dua kegagalan ambang berasal dari sini, dan ini topik yang paling sering
   muncul di pesan berantai nyata (BPJS, PKH, bansos).
2. **`penipuan` dan `keamanan-digital`** — hanya 6 dokumen untuk 7 kebutuhan,
   padahal kategori ini paling relevan dengan pengalaman pengguna.
3. **`olahraga`** — 6 dokumen untuk 8 kebutuhan; Piala Dunia/SEA Games adalah
   klaim yang sering beredar.
4. **`pendidikan`** — 16 dokumen untuk 11 kebutuhan, tetapi satu kegagalan
   (`ev2-071`) menunjukkan dokumen beasiswa belum mencakup tautan penipuan.

Perluasan harus mengikuti prosedur yang sama: kandidat di
`knowledge-base-v1.2.0-candidates/`, gate otomatis, sampel tinjauan pemilik,
lalu snapshot baru — bukan menambah langsung ke v1.2.0.

## Yang tidak diklaim

- Tidak ada peningkatan akurasi classifier. RAG tidak mengubah label/confidence.
- Tidak ada klaim bahwa 0,60 optimal; itu pilihan konservatif yang lolos
  kriteria, dan datasetnya kecil.
- Tidak ada klaim bahwa filter kategori tidak akan pernah berguna; filter hanya
  tidak layak pada akurasi kategori 40,5% saat ini.

## Berkas tahap D

| Berkas | Isi |
|---|---|
| `rd1.md` | set evaluasi v2 (DRAFT → disetujui) |
| `rd2.md`, `baseline/rd2-top3.json` | baseline |
| `threshold-decision.md`, `sweep-rd3.json`, `threshold-sweep.svg` | sweep dan keputusan |
| `rd4.md`, `rd4-experiment.json` | filter kategori (negatif) |
| `rd6.md`, `after/rd6/` | tampilan dua state + bukti visual |
| `failure-analysis.json` | 6 query yang kehilangan hasil |
| `summary.md` | dokumen ini |
