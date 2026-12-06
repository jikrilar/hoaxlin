# Set evaluasi kategori berita v1

Status: **disetujui pemilik (E-4, 2026-12-06)**.

Set ini mengukur endpoint `POST /categorize` pada layanan RAG: 132 klaim, 12 per
kategori Lampiran A termasuk `lainnya`. Setiap klaim adalah parafrase yang
ditulis ulang dari satu artikel cek fakta publik MAFINDO / TurnBackHoax; URL
artikel aslinya ada di field `source_url`, beserta judul dan tanggal terbit.

Bukan bagian dari set ini: teks submission pengguna, `datasets/challenge/`, dan
isi dokumen knowledge base.

## Berkas

| Berkas | Isi |
|---|---|
| `queries.jsonl` | 132 baris; `id`, `category`, `query`, `source_url`, `source_title`, `source_published_at` |
| `manifest.json` | versi, jumlah, checksum SHA-256 `queries.jsonl`, sebaran kategori/sumber, status label |
| `review.md` | penjelasan asal-usul, aturan pelabelan, pertanyaan tinjauan pemilik, dan tabel 132 baris |

## Menjalankan evaluasi

Evaluator berjalan di dalam image RAG karena memakai model embedding yang sama
dengan runtime. Tidak ada unduhan model dan tidak ada panggilan jaringan.

```sh
docker run --rm --user "$(id -u):$(id -g)" --entrypoint sh \
  -v "$PWD/datasets/category-eval-v1:/app/datasets/category-eval-v1:ro" \
  -v "$PWD/reports:/app/reports" \
  -v "$PWD/scripts/evaluate_news_categories.py:/app/scripts/evaluate_news_categories.py:ro" \
  hoaxlin-rag:v1.2.0 -c 'cd /app/rag-service && PYTHONPATH=. \
  python /app/scripts/evaluate_news_categories.py \
  --dataset-directory /app/datasets/category-eval-v1 \
  --output-directory /app/reports/revisi-client/category-eval'
```

Hasil baseline dan sweep ambang ada di
[`reports/revisi-client/category-eval/report.md`](../../reports/revisi-client/category-eval/report.md).
Ambang yang dipakai: `CATEGORY_MIN_SCORE=0.0` dan `CATEGORY_MIN_MARGIN=0.02`
(dari sweep pada laporan evaluasi).

## Memperbarui set

Menambah atau mengubah baris wajib memperbarui `manifest.json`
(`query_count`, `queries.sha256`, sebaran) dan menjalankan
`python -m unittest tests.rag.test_category_eval_dataset`. Perubahan label setelah
persetujuan pemilik memerlukan persetujuan ulang (E-4).
