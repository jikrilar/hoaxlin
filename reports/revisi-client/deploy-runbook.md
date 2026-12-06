# Runbook rilis — Revisi Client

Untuk **pemilik**. Agent tidak menjalankan langkah apa pun di dokumen ini.

Rilis ini memuat Tahap A–D: tanggal rilis model, kategori berita + statistik,
KB v1.2.0 (227 dokumen), ambang RAG `0.60`, dan tampilan "tidak ditemukan" yang
dibedakan dari layanan gagal.

**Waktu perkiraan:** 20–30 menit, ditambah ±2 menit untuk RAG siap.

---

## 0. Sebelum mulai

```sh
cd /path/ke/hoaxlin
docker compose ps          # semua service harus healthy
git status                 # harus bersih; simpan perubahan lokal bila ada
git log --oneline -1       # catat commit sebelum rilis
```

Siapkan di luar repository:

- direktori backup, mis. `~/backup-hoaxlin/`
- catatan versi image saat ini

---

## 1. Backup MySQL

```sh
mkdir -p ~/backup-hoaxlin
STAMP=$(date +%Y%m%d-%H%M%S)

docker compose exec -T mysql sh -c \
  'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" \
   --single-transaction --routines --triggers --events hoax_detector' \
  > ~/backup-hoaxlin/hoax_detector-$STAMP.sql

sha256sum ~/backup-hoaxlin/hoax_detector-$STAMP.sql \
  | tee ~/backup-hoaxlin/hoax_detector-$STAMP.sql.sha256
```

Periksa:

```sh
grep -c 'CREATE TABLE' ~/backup-hoaxlin/hoax_detector-$STAMP.sql   # harus > 0
tail -3 ~/backup-hoaxlin/hoax_detector-$STAMP.sql                  # "Dump completed"
```

**Jangan commit berkas backup.** Simpan di luar repository.

---

## 2. Ambil kode dan set tanggal rilis

```sh
git pull
```

Tambahkan/ubah di `.env`:

```dotenv
BERT_BASELINE_RELEASED_AT=2026-08-21
RAG_MIN_SCORE=0.60
```

`BERT_BASELINE_RELEASED_AT` adalah keputusan pemilik **E-1** (2026-08-21).
`RAG_MIN_SCORE` adalah keputusan **E-6** (0,60). Keduanya punya default di
`docker-compose.yml`; menulis eksplisit membuat niat rilis terlihat.

Verifikasi compose membaca nilainya:

```sh
docker compose config | grep -E 'BERT_BASELINE_RELEASED_AT|RAG_MIN_SCORE'
```

---

## 3. Build dan recreate

```sh
docker compose build app rag
docker compose up -d --force-recreate app queue scheduler rag
```

RAG memuat 227 dokumen dan model embedding saat start; **tunggu ±2 menit**.

```sh
docker compose ps                      # tunggu sampai rag (healthy)
curl -s http://127.0.0.1:8000/         # halaman publik merespons
```

Cek RAG dari dalam jaringan Docker:

```sh
docker compose exec -T rag python -c \
  "import urllib.request,json;print(urllib.request.urlopen('http://127.0.0.1:8002/version').read().decode())"
```

Harapan: `"knowledge_base_version":"1.2.0"`, `"document_count":227`.

---

## 4. Migrasi

```sh
docker compose exec app php artisan migrate --force
```

Yang diharapkan muncul:

```
2026_11_28_000001_add_released_at_to_model_versions_table ..... DONE
2026_12_05_000001_add_category_to_detection_results_table ..... DONE
```

Bila keduanya sudah `DONE` sebelumnya, `migrate` akan menjawab
"Nothing to migrate" — itu normal.

---

## 5. Tanggal rilis baseline

Pilih salah satu.

**A. Seeder (idempoten, disarankan):**

```sh
docker compose exec app php artisan db:seed --class=ModelVersionSeeder --force
```

**B. Command eksplisit (butuh akun admin untuk audit log):**

```sh
docker compose exec app php artisan model-versions:set-release-date \
  v1.0.0 2026-08-21 --admin=<id-atau-email-admin>
```

Keduanya **write-once**: tanggal tidak berubah saat model diaktifkan ulang.
Tanpa `--force`, command B menolak menimpa tanggal yang sudah ada.

Verifikasi:

```sh
docker compose exec -T app php artisan tinker --execute='
$v = App\Models\ModelVersion::where("version_name","v1.0.0")->first();
echo $v?->released_at?->format("Y-m-d") ?? "null";'
```

Harapan: `2026-08-21`.

---

## 6. Backfill kategori

```sh
docker compose exec app php artisan categories:backfill --dry-run
```

Periksa ringkasan `Diproses / Dilewati / Gagal`. Dry-run **tidak menulis**.
Bila angka masuk akal:

```sh
docker compose exec app php artisan categories:backfill
```

Aman diulang: hanya baris `category IS NULL` yang diproses. Tidak ada teks
pengguna yang dicetak atau di-log.

---

## 7. Pemeriksaan akhir

```sh
docker compose exec app php artisan hoaxlin:doctor
```

Harapan: semua PASS, kecuali WARN opsional `ffprobe`/`clamdscan`.

Cek manual:

1. **Beranda** — ada "dirilis 21 Agustus 2026".
2. **`/statistik`** — bagian "Berita menurut kategori" tampil; "Tentang model"
   menampilkan "Dirilis: 21 Agustus 2026".
3. **Satu pemeriksaan uji** — kirim teks baru, tunggu selesai, pastikan:
   - versi + tanggal rilis muncul,
   - lencana kategori muncul,
   - referensi tampil, atau pesan "Tidak ditemukan referensi…" bila memang
     di luar KB.
4. **Admin** — `/admin` dashboard punya tab Kategori; `/admin/model-versions`
   menampilkan kolom **Dirilis**.
5. **Log:**

```sh
docker compose logs --tail=80 app queue scheduler rag
```

Tidak boleh ada `ERROR` berulang, `SQLSTATE`, atau `traceback`.

---

## 8. Rencana mundur

Bila ada masalah serius:

```sh
# 1. Hentikan penulisan baru
docker compose stop queue scheduler

# 2. Kembalikan kode
git checkout <commit-sebelum-rilis>

# 3. Kembalikan image lama bila disimpan
docker tag hoaxlin-app:local-backup hoaxlin-app:local
docker tag hoaxlin-rag:local-backup hoaxlin-rag:local

# 4. Recreate
docker compose up -d --force-recreate app queue scheduler rag

# 5. Pulihkan database
docker compose exec -T mysql sh -c \
  'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" hoax_detector' \
  < ~/backup-hoaxlin/hoax_detector-$STAMP.sql

# 6. Nyalakan kembali
docker compose start queue scheduler
```

Simpan image lama **sebelum** build:

```sh
docker tag hoaxlin-app:local hoaxlin-app:local-backup-$(date +%Y%m%d)
docker tag hoaxlin-rag:local hoaxlin-rag:local-backup-$(date +%Y%m%d)
```

Migrasi bersifat additive dan reversible; `migrate:rollback --step=1` dapat
membatalkan dua migrasi baru, tetapi restore backup lebih aman karena juga
mengembalikan data kategori yang sudah di-backfill.

---

## Catatan penting

- **RAG tidak terautentikasi.** Jangan membuka port `8002` ke internet; akses
  hanya lewat jaringan Docker. `expose:` di compose sudah benar.
- **OpenAI.** Rilis ini tidak mengubah kredensial. Bila kunci tidak valid,
  tahap penjelasan akan gagal dan submission berakhir `failed` (temuan RE.2).
  `hoaxlin:doctor` hanya memeriksa **keberadaan** kunci, bukan validitasnya.
  Uji kunci secara nyata sebelum rilis dengan satu submission teks pendek;
  bila penjelasan gagal, submission berakhir `failed`. Jangan menganggap
  "PASS" pada doctor sebagai bukti kunci valid.

- **`RAG_MIN_SCORE=0.60` menurunkan recall.** Sekitar 1 dari 5 klaim yang
  sebenarnya ada di KB akan menampilkan "tidak ditemukan". Itu trade-off yang
  dipilih (E-6): 93% query di luar KB kini benar-benar kosong. Dasar angkanya
  ada di `reports/revisi-client/rag/threshold-decision.md`.
- **Kategori adalah perkiraan.** Akurasi 40,5% terhadap kategori emas; UI harus
  tetap menyebut "perkiraan otomatis". Jangan menaikkan klaim di materi publik.
- **KB v1.2.0** mempertahankan seluruh 61 dokumen v1.1.1 dan menambah 166.
  Jangan menghapus direktori v1.1.1.

---

## Verifikasi perintah (dijalankan pada stack uji terisolasi)

Setiap perintah di dokumen ini diuji pada stack terpisah (`-p hoaxlin-re2`),
bukan pada stack produksi pemilik:

| Langkah | Perintah | Hasil |
|---|---|---|
| 1 | `mysqldump --single-transaction --routines --triggers --events` | exit 0, 19 `CREATE TABLE`, "Dump completed" |
| 2 | `docker compose config` | `BERT_BASELINE_RELEASED_AT: "2026-08-21"`, `RAG_MIN_SCORE: "0.60"` |
| 3 | RAG `/version` dari dalam container | `1.2.0`, `document_count 227`, `vector_count 228` |
| 4 | `migrate --force` | kedua migrasi DONE; rollback `--step=1` reversible (RE.3) |
| 5 | `model-versions:set-release-date v1.0.0 2026-08-21 --dry-run` | menolak menimpa: "sudah punya tanggal rilis" |
| 5 | `db:seed --class=ModelVersionSeeder --force` | idempoten; `released_at` tetap `2026-08-21`, `is_active` tetap `true` |
| 6 | `categories:backfill --dry-run` lalu tanpa flag | 16 diproses, 1 dilewati, 0 gagal (RE.4) |

Yang **tidak** diuji: restore backup ke database kosong, dan langkah recreate
penuh `app queue scheduler rag` bersamaan. Keduanya hanya dijalankan pemilik
pada saat rilis.

## Checklist ringkas

```
[ ] 0. docker compose ps healthy, git bersih, commit dicatat
[ ] 1. mysqldump + sha256 tersimpan di luar repo
[ ] 2. git pull; BERT_BASELINE_RELEASED_AT=2026-08-21; RAG_MIN_SCORE=0.60
[ ] 3. build app rag; up -d --force-recreate; tunggu rag healthy
[ ] 4. migrate --force (dua migrasi DONE)
[ ] 5. seeder atau set-release-date; DB = 2026-08-21
[ ] 6. categories:backfill --dry-run, lalu jalankan
[ ] 7. hoaxlin:doctor PASS; cek /statistik, satu uji, log bersih
[ ] 8. image lama disimpan untuk rollback
```
