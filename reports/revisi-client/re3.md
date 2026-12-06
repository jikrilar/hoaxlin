# RE.3 — Verifikasi MySQL 8

Tanggal: 2026-12-06. Branch: `chore/revisi-e-verification`.

## Lingkungan

MySQL **8.0.44** pada stack terisolasi (`-p hoaxlin-re2`), bukan SQLite.
Database `hoax_detector`, image aplikasi `hoaxlin-app:re2` (kode Tahap A–D).

## Migrasi

| Langkah | Hasil |
|---|---|
| `migrate --force` pada MySQL | `released_at` + `category` **DONE** |
| `Schema::hasColumn` | `released_at: true`, `category: true` |
| `migrate:rollback --step=1` | `add_category_to_detection_results_table` **DONE**, kolom hilang |
| `migrate --force` ulang | kolom kembali |

Migrasi additive dan reversible pada MySQL nyata. Tidak ada `drop table`/data
hilang; rollback hanya menghapus kolom yang ditambahkan.

## Indeks yang terpasang

```
detection_results_category_index: category
detection_results_label_created_at_index: created_at
submissions_created_at_status_index: created_at, status
submissions_status_created_at_index: status, created_at
```

Indeks `category` ada sesuai migrasi RB.4.

## EXPLAIN — tabel uji 50.000 baris

Karena tabel produksi hanya 16 baris (MySQL selalu memilih full scan pada tabel
kecil, sehingga `EXPLAIN` tidak informatif), dibuat tabel probe `dr_index_probe`
dengan struktur identik dan **50.000 baris**. Probe dihapus setelah pengukuran.

### 1. Agregat statistik publik

```sql
SELECT category, label, COUNT(*) FROM detection_results
WHERE category IS NOT NULL GROUP BY category, label
```

| type | key | rows | Extra |
|---|---|---|---|
| `ALL` | `NULL` | 49.792 | `Using where; Using temporary` |

Indeks `category` **tidak dipakai**. MySQL memilih full scan karena filter
`category IS NOT NULL` mencakup 10/11 baris — selectivity-nya rendah.

Bila query disederhanakan menjadi `GROUP BY category` (tanpa `label`), MySQL
memakai indeks dan menjadi **index-only scan**:

| type | key | rows | Extra |
|---|---|---|---|
| `range` | `detection_results_category_index` | 24.896 | `Using where; Using index` |

### 2. Dashboard admin (kategori)

```sql
SELECT detection_results.category, COUNT(*) FROM detection_results
JOIN submissions ON submissions.id = detection_results.submission_id
WHERE submissions.created_at BETWEEN ? AND ?
GROUP BY detection_results.category
```

| tabel | type | key | rows | Extra |
|---|---|---|---|---|
| `detection_results` | `ALL` | `NULL` | 49.792 | `Using temporary` |
| `submissions` | `eq_ref` | `PRIMARY` | 1 | `Using where` |

**`whereBetween` pada `submissions.created_at` berfungsi** — join memakai
`eq_ref` pada primary key dan filter waktu diterapkan di sisi `submissions`.
Namun agregat tetap memicu temporary table karena grouping di tabel hasil.

### 3. Query label + rentang waktu

```sql
SELECT COUNT(*) FROM detection_results
WHERE created_at BETWEEN ? AND ? AND label = 'hoax'
```

| type | key | rows | Extra |
|---|---|---|---|
| `range` | `detection_results_label_created_at_index` | 22.822 | `Using where; Using index` |

Indeks komposit `label, created_at` **dipakai** dan index-only.

## Kesimpulan

1. **`whereBetween` terkonfirmasi dipakai** pada dashboard, sesuai RB.7. Indeks
   `submissions.created_at` efektif untuk filter rentang.
2. **Indeks `category` terpasang tetapi tidak dipakai** oleh agregat statistik
   publik, karena `GROUP BY category, label` memaksa temporary table dan filter
   `IS NOT NULL` tidak cukup selektif. Ini **bukan bug**: pada 50.000 baris
   dengan 11 kategori, full scan lebih murah daripada index scan + lookup.
3. **Risiko yang perlu dicatat:** bila tabel tumbuh ke jutaan baris, agregat
   `GROUP BY category, label` tanpa filter waktu akan memindai seluruh tabel.
   Halaman `/statistik` saat ini menghitung **semua** hasil sepanjang waktu,
   bukan rentang. Belum ada masalah pada skala 50.000, tetapi perlu dipantau.
4. Tidak ada perubahan kode yang diperlukan untuk RE.3. Temuan dicatat sebagai
   risiko operasional, bukan blocker.

## Yang tidak diklaim

- Probe 50.000 baris adalah data sintetis, bukan beban produksi nyata.
- `EXPLAIN` tidak mengukur latensi; hanya rencana akses.
- Distribusi kategori pada probe seragam (1/11), sedangkan data nyata timpang;
  selectivity di produksi bisa berbeda.

## Kebersihan

- Tabel `dr_index_probe` dihapus.
- Container stack uji dihentikan dan dihapus; volume `hoaxlin-re2_*` tetap ada
  dan dapat dihapus kapan saja.
- Stack pemilik (`hoaxlin`) tidak disentuh: 6 service healthy.
