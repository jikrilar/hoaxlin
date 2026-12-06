# RE.2 — Uji tumpukan nyata

Tanggal: 2026-12-06. Branch: `chore/revisi-e-verification`.

## Lingkungan

Stack **terpisah** (`docker compose -p hoaxlin-re2`, port 8100) dengan volume
sendiri, agar database dan data pemilik tidak tersentuh:

| Komponen | Status |
|---|---|
| MySQL 8.0.44 | healthy |
| Redis 7.4 | healthy |
| BERT `hoaxlin-bert:v1.0.0` | healthy, model `v1.0.0`, threshold 0,99 |
| RAG `hoaxlin-rag:v1.2.0` | ready, `/version` = `1.2.0`, **227 dokumen**, 228 vektor |
| App | image `hoaxlin-app:re2` (kode Tahap A–D) |

`php artisan hoaxlin:doctor`: 10 PASS, 2 WARN opsional (`ffprobe`, `clamdscan`
tidak tersedia di image test). Tidak ada FAIL.

## Migrasi dan keputusan pemilik

```
2026_11_28_000001_add_released_at_to_model_versions_table ..... DONE
2026_12_05_000001_add_category_to_detection_results_table ..... DONE
```

- `model_versions.released_at` untuk `v1.0.0` = **2026-08-21** (E-1), diisi
  seeder dari `BERT_BASELINE_RELEASED_AT`.
- `config('services.rag.min_score')` = **0.60** (E-6), `top_k` = 3.

## 16 pemeriksaan tulis-sendiri

16 teks dibuat sendiri (bukan data pengguna), lintas 10 kategori Lampiran A plus
3 di luar KB:

| # | Klaim | Kategori tersimpan | Referensi |
|---|---|---|---|
| 2 | Vaksin PCV pneumonia | `kesehatan` | 2 |
| 3 | Daun kelor paru-paru | `kesehatan` | 3 |
| 4 | BMKG megathrust 8,7 SR | `bencana-cuaca` | 3 |
| 5 | Kanal Telegram InaEEWS | `penipuan-keamanan-digital` | 1 |
| 6 | Prabowo bekukan DPR | `penipuan-keamanan-digital` | 0 |
| 7 | MK diskualifikasi Wapres | `pendidikan` | 0 |
| 8 | Fatwa stop bayar pajak | `ekonomi-keuangan` | 1 |
| 9 | Pajak transaksi digital | `bantuan-layanan-publik` | 1 |
| 10 | Undian Seabank | `penipuan-keamanan-digital` | 0 |
| 11 | BPJS batas Rp1 juta | `kesehatan` | 1 |
| 12 | Guru non-ASN 2027 | `pendidikan` | 3 |
| 13 | Orang utan punah | `lingkungan-energi` | 0 |
| 14 | AFC Piala Asia 2027 | `hiburan-olahraga-gaya-hidup` | 2 |
| 15 | Kemenag salib di makam | `agama-sosial-budaya` | 1 |
| 16 | Gempa Chile + tsunami Hawaii (**di luar KB**) | `bencana-cuaca` | 3 |
| 17 | Brasil larang ekspor kopi (**di luar KB**) | `agama-sosial-budaya` | 0 |

Hasil agregat pipeline nyata:

| Item | Nilai |
|---|---|
| Submission dibuat | 16 |
| Klasifikasi berjalan | **16/16** (`hoax` 15, `meragukan` 1) |
| Kategori terisi | **16/16** |
| Baris `evidence_references` | 21 |
| Query dengan ≥1 referensi | 10/16 |
| Query tanpa referensi | 6/16 |

## Tampilan terverifikasi di stack nyata

| Permukaan | Hasil |
|---|---|
| Beranda | "dirilis **21 Agustus 2026**" tampil |
| `/statistik` → Tentang model | "Dirilis: 21 Agustus 2026" |
| `/statistik` → Berita menurut kategori | "**16 hasil**", breakdown per kategori (Kesehatan 3, Penipuan 3, dst.) |
| `/hasil/2` | versi + tanggal rilis, "Kategori: Kesehatan", 2 baris "Kemiripan dengan teks Anda" |
| `/hasil/16` | 3 referensi, kategori Bencana & Cuaca, tanggal rilis |
| `/hasil/17` | "**Tidak ditemukan referensi yang cukup relevan pada basis pengetahuan saat ini.**" |

## Temuan penting (bukan kegagalan kode)

**OpenAI mengembalikan HTTP 401** pada seluruh 16 percobaan tahap explanation
(`PROVIDER_REQUEST_REJECTED`, error permanen). Karena explanation adalah tahap
wajib, submission berakhir `failed` dan halaman hasil final tidak tampil.

- Klasifikasi, kategori, dan retrieval **tetap berjalan dan tersimpan** sebelum
  kegagalan itu — 16 label, 16 kategori, 21 referensi tercatat.
- Ini masalah kredensial pada stack uji, bukan regresi kode. Kunci OpenAI yang
  diwarisi `.env` tidak valid untuk panggilan nyata.
- Untuk memverifikasi tampilan hasil, tiga submission diubah ke `completed`
  dengan explanation placeholder **di database uji terpisah**. Tidak ada data
  pemilik yang disentuh.

## Catatan akurasi kategori

Dari 13 klaim yang kategorinya dapat dibandingkan, **6 salah kategori**
(`penipuan-keamanan-digital` untuk berita DPR/MK, `pendidikan` untuk MK,
`bantuan-layanan-publik` untuk pajak, `kesehatan` untuk BPJS,
`agama-sosial-budaya` untuk berita Brasil). Ini konsisten dengan evaluasi RD.1:
kesesuaian kategori otomatis vs emas hanya 40,5%. Bukan regresi baru.

## Kebersihan

- Stack terisolasi dihentikan dan container dihapus. Volume `hoaxlin-re2_*`
  masih ada (data uji, bukan data pemilik) dan dapat dihapus kapan saja.
- Tag `hoaxlin-app:local` dipulihkan ke image lama; image baru disimpan sebagai
  `hoaxlin-app:re2`.
- Stack pemilik (`hoaxlin`) tetap berjalan, 6 service healthy, tidak di-recreate.

## Yang tidak diklaim

- Uji ini tidak membuktikan kualitas explanation, karena OpenAI gagal.
- Tidak ada uji video/gambar/URL; hanya `input_type=text`.
- Tidak ada pengukuran latensi end-to-end yang bermakna karena tahap akhir gagal.
