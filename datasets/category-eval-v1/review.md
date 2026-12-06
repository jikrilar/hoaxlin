# Category evaluation set v1 — DRAFT
Status: **OWNER_APPROVED (E-4, 2026-12-06)**. The owner reviewed and approved all
132 category labels below. The agent did not change any label after approval.
The approved thresholds derived from this set are recorded in
`rag-service/app/config.py` and `reports/revisi-client/category-eval/report.md`.
Queries: 132 (`queries.jsonl`, SHA-256 `9fd1e6b53e9ca41b24bd1b91d2024c68b826e9557730a1ca6ca8918989a440ee`).
## What this set is
- 12 claims per Lampiran A category, 132 total, including a `lainnya` bucket.
- Each claim is an agent-written paraphrase of one public MAFINDO / TurnBackHoax
  fact-check article. `source_url` points at that article; `source_title` and
  `source_published_at` are copied from the page metadata.
- Claims are written in the style of a forwarded message or headline, not as
  the fact-check's own conclusion, so the classifier sees the phrasing a user
  would submit.
- Inputs deliberately excluded: user submission text, `datasets/challenge/`,
  and knowledge-base document bodies.
## How labels were assigned
One label per claim, chosen from `config/news_categories.php` following Lampiran A.
Ambiguous cases were resolved by the dominant subject of the claim, not by the
publisher's own section:
- `penipuan-keamanan-digital`: impersonation, fake links, fake job ads, fake
  prizes. A fake link promising a benefit stays here, not in
  `bantuan-layanan-publik`.
- `bantuan-layanan-publik`: the claim is about an actual public programme or
  service (BPJS, PKH, Kopdes, MBG delivery) rather than a scam link.
- `lingkungan-energi`: energy prices and supply (BBM, listrik) and environmental
  claims (karhutla, tambang, konservasi).
- `lainnya`: claims that do not fit any subject category, e.g. foreign conflict
  footage, product rumours, hoax resignation letters.
## Owner review record (E-4)
The owner approved the labels on 2026-12-06. The questions below are kept as the review record:
1. Is the label the category a reader would expect for this claim?
2. Is the claim a faithful paraphrase of the linked article (no invented fact)?
3. Are the `lainnya` records genuinely uncategorisable, or do they belong to a
   subject category?
## Known limitations
- All 132 sources come from one publisher (MAFINDO / TurnBackHoax). The
  vocabulary is therefore narrower than real user input.
- Claims were written by the agent; they are not sampled from live traffic.
- The set is small: 12 items per category gives a coarse accuracy estimate, and
  a single misclassification moves a category by ~8 points.
## Records
| id | category | claim | source |
|---|---|---|---|
| `cateval-001` | `kesehatan` | Vaksin PCV disebut justru menaikkan risiko pneumonia dan kematian pada anak, sehingga orang tua diimbau menolak imunisasi itu. | [source](https://turnbackhoax.id/articles/30195-salah-vaksin-pcv-tingkatkan-risiko-pneumonia-dan-kematian) |
| `cateval-002` | `kesehatan` | Vaksinasi HPV pada anak disebut sebagai uji coba berbahaya yang bisa merenggut nyawa, bukan upaya pencegahan kanker. | [source](https://turnbackhoax.id/articles/32624-salah-vaksinasi-hpv-bisa-membahayakan-nyawa-anak) |
| `cateval-003` | `kesehatan` | Vaksin tetanus diklaim dibuat dari daging busuk sehingga tidak layak disuntikkan ke manusia. | [source](https://turnbackhoax.id/articles/30130-salah-vaksin-tetanus-dibuat-dari-daging-busuk) |
| `cateval-004` | `kesehatan` | Rebusan tepung tapioka dicampur gula merah disebut bisa mengobati asam lambung dan mencegah kekambuhan maag. | [source](https://turnbackhoax.id/articles/23843-salah-tepung-tapioka-dan-gula-merah-bisa-obati-sakit-lambung) |
| `cateval-005` | `kesehatan` | Kebiasaan mandi setelah makan diklaim menjadi penyebab asam urat pada anak-anak. | [source](https://turnbackhoax.id/articles/29822-salah-mandi-setelah-makan-picu-asam-urat-pada-anak) |
| `cateval-006` | `kesehatan` | Air rebusan tanaman ciplukan disebut mampu menyembuhkan stroke pada penderita. | [source](https://turnbackhoax.id/articles/29949-salah-air-rebusan-ciplukan-bisa-mengatasi-stroke) |
| `cateval-007` | `kesehatan` | Antioksidan diklaim bisa mengatasi infeksi virus cacar monyet tanpa pengobatan medis. | [source](https://turnbackhoax.id/articles/23653-salah-virus-cacar-monyet-bisa-diatasi-pakai-antioksidan) |
| `cateval-008` | `kesehatan` | Vaksin Pfizer disebut dipakai untuk mengendalikan pikiran manusia, bukan untuk mencegah penyakit. | [source](https://turnbackhoax.id/articles/23659-salah-vaksin-pfizer-digunakan-untuk-mengendalikan-pikiran-manusia) |
| `cateval-009` | `kesehatan` | Minum air dingin saat cuaca panas diklaim bisa memicu stroke secara langsung. | [source](https://turnbackhoax.id/articles/23895-salah-minum-air-dingin-saat-cuaca-panas-bisa-sebabkan-stroke) |
| `cateval-010` | `kesehatan` | WHO disebut telah mengakui bahwa mpox adalah efek samping vaksin Covid-19. | [source](https://turnbackhoax.id/articles/24132-salah-who-akui-mpox-sebagai-efek-samping-vaksin-covid-19) |
| `cateval-011` | `kesehatan` | Pap smear, mammogram, dan biopsi diklaim justru menjadi penyebab kanker pada perempuan. | [source](https://turnbackhoax.id/articles/30432-salah-pap-smear-mammogram-biopsi-disebut-sebagai-penyebab-kanker-pada-perempuan) |
| `cateval-012` | `kesehatan` | Penerima vaksin Covid-19 disebut wajib menjalani tes penyumbatan darah D-dimer karena vaksin membekukan darah. | [source](https://turnbackhoax.id/articles/31232-salah-penerima-vaksin-covid-19-wajib-menjalani-tes-penyumbatan-darah-d-dimer) |
| `cateval-013` | `bencana-cuaca` | Gunung Ciremai dikabarkan akan meletus dalam 14 jam sehingga warga diminta mengungsi segera. | [source](https://turnbackhoax.id/articles/21494-salah-gunung-ciremai-akan-meletus-dalam-14-jam) |
| `cateval-014` | `bencana-cuaca` | Gempa disebut menghancurkan Bogor dan meruntuhkan ratusan rumah pada 5 Agustus 2024. | [source](https://turnbackhoax.id/articles/21716-salah-bogor-hancur-ratusan-rumah-berguncang-hebat-akibat-gempa-pada-5-agustus-2024) |
| `cateval-015` | `bencana-cuaca` | Gempa diklaim membelah sekampung di Karangasem, Bali, pada 7 Agustus 2024. | [source](https://turnbackhoax.id/articles/21810-salah-sekampung-mendadak-pecah-akibat-gempa-sapu-karangasem-bali-7-agustus-2024) |
| `cateval-016` | `bencana-cuaca` | Banjir di Indonesia digambarkan seperti tsunami yang menyapu kota pada 7 Agustus 2024. | [source](https://turnbackhoax.id/articles/21781-salah-indonesia-banjir-seperti-tsunami-7-agustus-2024) |
| `cateval-017` | `bencana-cuaca` | Lampung dikabarkan hancur berkeping-keping akibat gempa beruntun pada 6 Agustus 2024. | [source](https://turnbackhoax.id/articles/21844-salah-lampung-hancur-berkeping-keping-akibat-gempa-beruntun-pada-6-agustus-2024) |
| `cateval-018` | `bencana-cuaca` | Kalimantan disebut hancur lebur akibat gempa besar yang tidak tercatat di BMKG. | [source](https://turnbackhoax.id/articles/21882-salah-kalimantan-hancur-lebur-akibat-gempa) |
| `cateval-019` | `bencana-cuaca` | Banjir diklaim mengamblaskan dua ribu rumah di Indonesia dalam satu peristiwa. | [source](https://turnbackhoax.id/articles/21888-salah-indonesia-berduka-dua-ribu-rumah-amblas-akibat-banjir) |
| `cateval-020` | `bencana-cuaca` | IKN dikabarkan dilanda banjir dan longsor menjelang upacara kemerdekaan. | [source](https://turnbackhoax.id/articles/21999-salah-ikn-mengalami-banjir-dan-longsor-menjelang-hari-upacara-kemerdekaan) |
| `cateval-021` | `bencana-cuaca` | Bali dan Banyuwangi disebut hancur lebur diterjang gempa besar. | [source](https://turnbackhoax.id/articles/21932-salah-bali-dan-banyuwangi-hancur-lebur-diterjang-gempa) |
| `cateval-022` | `bencana-cuaca` | Banten dikabarkan hancur dan sekampung ambrol akibat gempa. | [source](https://turnbackhoax.id/articles/21947-salah-banten-hancur-lebur-sekampung-ambrol-diterjang-gempa) |
| `cateval-023` | `bencana-cuaca` | Badai matahari 2025 disebut akan mematikan seluruh jaringan internet di dunia. | [source](https://turnbackhoax.id/articles/21986-salah-internet-akan-mati-saat-badai-matahari-2025) |
| `cateval-024` | `bencana-cuaca` | BMKG disebut memprediksi tsunami di Batam sehingga sekolah diliburkan mulai 18 September 2024. | [source](https://turnbackhoax.id/articles/22880-salah-bmkg-prediksi-tsunami-di-batam-sekolah-diliburkan-dari-18-september-2024) |
| `cateval-025` | `politik-pemerintahan` | Prabowo diklaim mengancam tidak mau menjadi presiden lagi jika rakyat menolak program MBG. | [source](https://turnbackhoax.id/articles/37631-salah-prabowo-ancam-tidak-mau-jadi-presiden-lagi-jika-rakyat-tolak-mbg) |
| `cateval-026` | `politik-pemerintahan` | MPR disebut menetapkan Puan Maharani sebagai wakil presiden pengganti Gibran. | [source](https://turnbackhoax.id/articles/37615-salah-mpr-tetapkan-puan-maharani-sebagai-wakil-presiden-pengganti-gibran) |
| `cateval-027` | `politik-pemerintahan` | Sugiono dikabarkan resmi terpilih menjadi wakil presiden menggantikan Gibran. | [source](https://turnbackhoax.id/articles/37621-salah-sugiono-resmi-terpilih-jadi-wapres) |
| `cateval-028` | `politik-pemerintahan` | Kapolri Jenderal Suyudi disebut meminta uji forensik ulang ijazah Jokowi. | [source](https://turnbackhoax.id/articles/37617-salah-kapolri-jenderal-suyudi-meminta-uji-forensik-ulang-ijazah-jokowi) |
| `cateval-029` | `politik-pemerintahan` | Megawati dikabarkan mengajak Gibran kembali masuk ke PDIP setelah konflik internal. | [source](https://turnbackhoax.id/articles/37587-salah-megawati-mengajak-gibran-kembali-ke-pdip) |
| `cateval-030` | `politik-pemerintahan` | Gibran Rakabuming Raka disebut telah ditangkap KPK terkait kasus korupsi. | [source](https://turnbackhoax.id/articles/37579-salah-gibran-rakabuming-raka-ditangkap-kpk) |
| `cateval-031` | `politik-pemerintahan` | Listyo Sigit dikabarkan mengalami gangguan mental dan kehilangan ingatan. | [source](https://turnbackhoax.id/articles/37565-salah-listyo-sigit-alami-gangguan-mental-dan-hilang-ingatan) |
| `cateval-032` | `politik-pemerintahan` | Foto Listyo Sigit memakai baju tahanan beredar sebagai bukti ia sudah ditahan. | [source](https://turnbackhoax.id/articles/37537-salah-foto-listyo-sigit-pakai-baju-tahanan) |
| `cateval-033` | `politik-pemerintahan` | Kapolri Suyudi disebut mengumumkan kebijakan SIM seumur hidup tanpa perpanjangan. | [source](https://turnbackhoax.id/articles/37522-salah-kapolri-suyudi-umumkan-kebijakan-sim-seumur-hidup) |
| `cateval-034` | `politik-pemerintahan` | Prabowo dikabarkan mengumpulkan 10 mantan Kapolri untuk membahas pembubaran Polri. | [source](https://turnbackhoax.id/articles/37504-salah-prabowo-kumpulkan-10-mantan-kapolri-untuk-bahas-pembubaran-polri-dan-pengalihan-tugasnya-ke-tni) |
| `cateval-035` | `politik-pemerintahan` | Rumah Puan Maharani dikabarkan dirusak massa dalam aksi demonstrasi. | [source](https://turnbackhoax.id/articles/37509-salah-rumah-puan-maharani-dirusak-massa) |
| `cateval-036` | `politik-pemerintahan` | Foto Jokowi ditangkap pasukan Brimob beredar luas di media sosial. | [source](https://turnbackhoax.id/articles/37489-salah-foto-jokowi-ditangkap-pasukan-brimob) |
| `cateval-037` | `ekonomi-keuangan` | Perusahaan diwajibkan menyetor dana pesangon karyawan ke Danantara mulai tahun ini. | [source](https://turnbackhoax.id/articles/37535-salah-perusahaan-diwajibkan-setor-dana-pesangon-ke-danantara) |
| `cateval-038` | `ekonomi-keuangan` | Transaksi digital dikabarkan wajib dipungut pajak baru mulai 9 November 2026. | [source](https://turnbackhoax.id/articles/37424-salah-transaksi-digital-wajib-dipungut-pajak-mulai-9-november-2026) |
| `cateval-039` | `ekonomi-keuangan` | Bahlil disebut mengumumkan harga Pertalite naik menjadi Rp13.000 per liter. | [source](https://turnbackhoax.id/articles/37366-salah-bahlil-umumkan-pertalite-naik-jadi-rp13-000) |
| `cateval-040` | `ekonomi-keuangan` | Pembelian Pertalite diklaim dibatasi maksimal Rp50.000 per transaksi. | [source](https://turnbackhoax.id/articles/35262-salah-pembelian-pertalite-dibatasi-rp50-000-per-transaksi) |
| `cateval-041` | `ekonomi-keuangan` | Tarif listrik dikabarkan naik dua kali lipat mulai bulan depan. | [source](https://turnbackhoax.id/articles/35073-salah-tarif-listrik-naik-dua-kali-lipat) |
| `cateval-042` | `ekonomi-keuangan` | Honda disebut akan menutup pabriknya di Indonesia tahun depan. | [source](https://turnbackhoax.id/articles/22992-salah-honda-tutup-pabrik-di-indonesia-tahun-depan) |
| `cateval-043` | `ekonomi-keuangan` | Muhammadiyah dikabarkan akhirnya mendirikan bank sendiri. | [source](https://turnbackhoax.id/articles/21765-salah-muhammadiyah-akhirnya-membuat-bank-sendiri) |
| `cateval-044` | `ekonomi-keuangan` | Bank BRI diklaim mengubah tarif transaksi nasabah secara sepihak. | [source](https://turnbackhoax.id/articles/21313-salah-perubahan-tarif-transaksi-bri) |
| `cateval-045` | `ekonomi-keuangan` | Bank BCA disebut memberlakukan biaya transaksi baru yang dibebankan ke nasabah. | [source](https://turnbackhoax.id/articles/21054-penipuan-perubahan-biaya-transaksi-bank-bca) |
| `cateval-046` | `ekonomi-keuangan` | Bank BSI dikabarkan menetapkan biaya transaksi antar bank Rp150.000 per bulan. | [source](https://turnbackhoax.id/articles/20835-salah-biaya-transaksi-antar-bank-dari-bank-bsi-menjadi-rp150-000-per-bulan) |
| `cateval-047` | `ekonomi-keuangan` | Sejumlah bank nasional disebut akan ditutup, termasuk Bukopin, Panin, BTN, Danamon, dan CIMB Niaga. | [source](https://turnbackhoax.id/articles/23467-salah-bank-bukopin-panin-btn-danamon-hingga-cimb-niaga-bakal-ditutup) |
| `cateval-048` | `ekonomi-keuangan` | Shell dikabarkan menutup seluruh SPBU-nya dan hengkang dari Indonesia pada 2026. | [source](https://turnbackhoax.id/articles/29315-salah-pom-bensin-shell-resmi-tutup-dan-hengkang-dari-indonesia-pada-2026) |
| `cateval-049` | `penipuan-keamanan-digital` | Akun mengatasnamakan Hotman Paris menawarkan pembelian uang koin kuno dengan harga tinggi. | [source](https://turnbackhoax.id/articles/37614-penipuan-pembelian-uang-koin-kuno-oleh-hotman-paris) |
| `cateval-050` | `penipuan-keamanan-digital` | Tautan pendaftaran BPJS di Klinik Kopdes beredar dan meminta data peserta. | [source](https://turnbackhoax.id/articles/37425-penipuan-tautan-pendaftaran-bpjs-di-klinik-kopdes) |
| `cateval-051` | `penipuan-keamanan-digital` | Tautan bansos pelajar dari Kemensos meminta korban mengisi data pribadi. | [source](https://turnbackhoax.id/articles/37350-penipuan-tautan-bansos-pelajar-dari-kemensos) |
| `cateval-052` | `penipuan-keamanan-digital` | Tautan pendaftaran cek kesehatan gratis meminta korban membuka rekening baru. | [source](https://turnbackhoax.id/articles/36731-penipuan-tautan-pendaftaran-cek-kesehatan-gratis) |
| `cateval-053` | `penipuan-keamanan-digital` | Pendaftaran UMKM di IKN dibuka melalui tautan yang meminta biaya administrasi. | [source](https://turnbackhoax.id/articles/36284-penipuan-tautan-pendaftaran-umkm-di-ikn) |
| `cateval-054` | `penipuan-keamanan-digital` | Aplikasi investasi emas yang mengaku diawasi Bank Indonesia menawarkan keuntungan tetap. | [source](https://turnbackhoax.id/articles/36062-penipuan-aplikasi-investasi-emas-diawasi-bank-indonesia) |
| `cateval-055` | `penipuan-keamanan-digital` | Tautan pendaftaran PayLater DANA beredar dan meminta kode sekali pakai. | [source](https://turnbackhoax.id/articles/35746-penipuan-tautan-pendaftaran-paylater-dana) |
| `cateval-056` | `penipuan-keamanan-digital` | Pendaftaran pinjaman Koperasi Merah Putih dibuka lewat tautan tidak resmi. | [source](https://turnbackhoax.id/articles/35653-penipuan-pendaftaran-pinjaman-koperasi-merah-putih) |
| `cateval-057` | `penipuan-keamanan-digital` | Nomor kontak untuk pembelian SIM Card Starlink beredar di media sosial. | [source](https://turnbackhoax.id/articles/35048-penipuan-nomor-kontak-untuk-pembelian-sim-card-starlink) |
| `cateval-058` | `penipuan-keamanan-digital` | Program motor murah atas nama KDM ditawarkan melalui pesan berantai. | [source](https://turnbackhoax.id/articles/34431-penipuan-kdm-bikin-program-motor-murah) |
| `cateval-059` | `penipuan-keamanan-digital` | Tautan pendaftaran kartu debit Seabank meminta data kartu dan PIN. | [source](https://turnbackhoax.id/articles/34240-penipuan-tautan-pendaftaran-kartu-debit-seabank) |
| `cateval-060` | `penipuan-keamanan-digital` | Pengajuan pinjaman Koperasi Merah Putih dilakukan melalui nomor WhatsApp pribadi. | [source](https://turnbackhoax.id/articles/33745-penipuan-pengajuan-pinjaman-koperasi-merah-putih-lewat-whatsapp) |
| `cateval-061` | `bantuan-layanan-publik` | Anggota DPR Eva Stevany Rataba dikabarkan terdaftar sebagai penerima PKH. | [source](https://turnbackhoax.id/articles/37479-salah-anggota-dpr-eva-stevany-rataba-terdaftar-sebagai-penerima-pkh) |
| `cateval-062` | `bantuan-layanan-publik` | BPJS Kesehatan dikabarkan akan dihapus dan diganti Klinik Kopdes. | [source](https://turnbackhoax.id/articles/37338-salah-bpjs-bakal-dihapus-diganti-klinik-kopdes) |
| `cateval-063` | `bantuan-layanan-publik` | BPJS disebut akan diganti sepenuhnya dengan layanan Klinik Kopdes. | [source](https://turnbackhoax.id/articles/37483-salah-bpjs-akan-diganti-dengan-klinik-kopdes) |
| `cateval-064` | `bantuan-layanan-publik` | BPJS Kini hanya menanggung warga berpenghasilan di bawah Rp1 juta per bulan. | [source](https://turnbackhoax.id/articles/37233-salah-bpjs-kini-hanya-tanggung-warga-berpenghasilan-di-bawah-rp1-juta-bulan) |
| `cateval-065` | `bantuan-layanan-publik` | BPJS Kesehatan dikabarkan mengajukan kenaikan tarif iuran sebesar 50 persen. | [source](https://turnbackhoax.id/articles/30423-salah-bpjs-kesehatan-ingin-ajukan-kenaikan-tarif-50) |
| `cateval-066` | `bantuan-layanan-publik` | Video Cak Imin disebut membahas pemutihan utang BPJS bagi peserta. | [source](https://turnbackhoax.id/articles/30089-salah-video-cak-imin-membicarakan-tentang-pemutihan-utang-bpjs) |
| `cateval-067` | `bantuan-layanan-publik` | Kopdes Merah Putih dikabarkan tertimbun longsor berdasarkan foto yang beredar. | [source](https://turnbackhoax.id/articles/37518-salah-foto-dokumentasi-kopdes-merah-putih-tertimbun-longsor) |
| `cateval-068` | `bantuan-layanan-publik` | Kaesang disebut ditunjuk menggantikan Zulhas sebagai ketua Satgas Kopdes. | [source](https://turnbackhoax.id/articles/37588-salah-prabowo-tunjuk-kaesang-gantikan-zulhas-menjadi-ketua-satgas-kopdes-merah-putih) |
| `cateval-069` | `bantuan-layanan-publik` | Mendes PDT dikabarkan marah karena warga desa tidak berbelanja di Kopdes. | [source](https://turnbackhoax.id/articles/37359-salah-mendes-pdt-marah-karena-warga-tidak-belanja-di-kopdes) |
| `cateval-070` | `bantuan-layanan-publik` | Sri Sultan Hamengkubuwono X disebut menghentikan MBG di Jogja dan mengalihkan dananya. | [source](https://turnbackhoax.id/articles/37488-salah-sri-sultan-hamengkubuwono-x-hentikan-mbg-di-jogja-ubah-dana-untuk-pendidikan) |
| `cateval-071` | `bantuan-layanan-publik` | Titiek Soeharto dikabarkan setuju jika program MBG diuangkan ke siswa. | [source](https://turnbackhoax.id/articles/37436-salah-titiek-soeharto-setuju-jika-program-mbg-diuangkan) |
| `cateval-072` | `bantuan-layanan-publik` | Dapur MBG diklaim dipantau langsung oleh WHO sebagai standar internasional. | [source](https://turnbackhoax.id/articles/37369-salah-dapur-mbg-dipantau-langsung-oleh-who) |
| `cateval-073` | `pendidikan` | Gaji guru dikabarkan naik 60 persen mulai 2027 untuk seluruh tenaga pendidik. | [source](https://turnbackhoax.id/articles/37331-salah-gaji-guru-naik-60-mulai-2027) |
| `cateval-074` | `pendidikan` | Kemendikbud disebut menerapkan masa belajar SMA menjadi empat tahun. | [source](https://turnbackhoax.id/articles/37310-salah-kemendikbud-terapkan-masa-belajar-sma-4-tahun) |
| `cateval-075` | `pendidikan` | Guru non-ASN dikabarkan dilarang mengajar mulai Januari 2027. | [source](https://turnbackhoax.id/articles/37288-salah-guru-non-asn-dilarang-mengajar-mulai-januari-2027) |
| `cateval-076` | `pendidikan` | Sekolah negeri dikabarkan kembali membebankan SPP karena anggaran negara tidak ada. | [source](https://turnbackhoax.id/articles/37263-salah-kementerian-pu-larang-developer-bangun-cluster-wajib-rusun) |
| `cateval-077` | `pendidikan` | DPRD Bali disebut melarang study tour sekolah dari Jawa mulai Oktober 2026. | [source](https://turnbackhoax.id/articles/37234-salah-dprd-bali-larang-study-tour-sekolah-dari-jawa-mulai-oktober-2026) |
| `cateval-078` | `pendidikan` | MK dikabarkan melarang pemasangan foto Gibran di sekolah-sekolah. | [source](https://turnbackhoax.id/articles/37148-salah-mk-melarang-pemasangan-foto-gibran-di-sekolah) |
| `cateval-079` | `pendidikan` | Anggaran negara disebut tidak tersedia sehingga sekolah negeri memungut SPP kembali. | [source](https://turnbackhoax.id/articles/37118-salah-anggaran-negara-tidak-ada-sekolah-negeri-kembali-bebankan-spp) |
| `cateval-080` | `pendidikan` | Prabowo dikabarkan meminta universitas mengganti KKN dengan pelatihan militer tiga bulan. | [source](https://turnbackhoax.id/articles/37410-salah-prabowo-minta-universitas-ganti-program-kkn-dengan-pelatihan-militer-3-bulan) |
| `cateval-081` | `pendidikan` | Ketua BGN disebut mengumumkan kenaikan anggaran MBG menjadi Rp25.000 per porsi. | [source](https://turnbackhoax.id/articles/37562-salah-ketua-bgn-mengumumkan-kenaikan-anggaran-mbg-menjadi-rp25-000-per-porsi) |
| `cateval-082` | `pendidikan` | Sejumlah santri di Sidoarjo dikabarkan meninggal akibat mengonsumsi makanan MBG. | [source](https://turnbackhoax.id/articles/36573-salah-sejumlah-santri-di-sidoarjo-meninggal-akibat-mbg) |
| `cateval-083` | `pendidikan` | Program MBG disebut tetap beroperasi saat libur sekolah 2026. | [source](https://turnbackhoax.id/articles/36941-belum-terbukti-daun-awar-awar-mampu-hilangkan-kutil-hingga-tahi-lalat) |
| `cateval-084` | `pendidikan` | Program MBG dikabarkan dihentikan sementara dan anggarannya dialihkan untuk pemadaman karhutla. | [source](https://turnbackhoax.id/articles/37272-salah-mbg-berhenti-sementara-anggaran-dialihkan-pemadaman-karhutla) |
| `cateval-085` | `lingkungan-energi` | Prabowo dikabarkan akan mengirim perokok untuk menghisap asap karhutla. | [source](https://turnbackhoax.id/articles/37452-salah-prabowo-bakal-mengirim-perokok-untuk-menghisap-asap-karhutla) |
| `cateval-086` | `lingkungan-energi` | Foto kebakaran hutan di Gunung Lawu beredar sebagai bukti karhutla besar. | [source](https://turnbackhoax.id/articles/37367-salah-foto-karhutla-gunung-lawu) |
| `cateval-087` | `lingkungan-energi` | Foto asap karhutla Kalimantan diklaim menutupi langit Sydney, Australia. | [source](https://turnbackhoax.id/articles/37368-salah-foto-asap-karhutla-kalimantan-menutupi-sidney) |
| `cateval-088` | `lingkungan-energi` | Malaysia dan Brunei dikabarkan melayangkan denda ke Indonesia atas kerugian asap karhutla. | [source](https://turnbackhoax.id/articles/37333-salah-malaysia-dan-brunei-layangkan-denda-ke-indonesia-atas-kerugian-asap-karhutla) |
| `cateval-089` | `lingkungan-energi` | KLHK disebut menyatakan orang utan Kalimantan sudah punah total. | [source](https://turnbackhoax.id/articles/37312-salah-klhk-menyatakan-orang-utan-kalimantan-punah-total) |
| `cateval-090` | `lingkungan-energi` | WHO dikabarkan melarang penerbangan ke Indonesia, Singapura, dan Malaysia akibat asap karhutla. | [source](https://turnbackhoax.id/articles/37265-salah-imbas-asap-karhutla-who-larang-penerbangan-ke-ri-singapura-dan-malaysia) |
| `cateval-091` | `lingkungan-energi` | Malaysia dikabarkan mengirim pesawat untuk memadamkan karhutla di Sumatra pada 2026. | [source](https://turnbackhoax.id/articles/36655-salah-dokumentasi-malaysia-kirim-pesawat-padamkan-karhutla-sumatra-2026) |
| `cateval-092` | `lingkungan-energi` | Kebakaran hutan Kalimantan disebut merambat ke permukiman di Brunei Darussalam. | [source](https://turnbackhoax.id/articles/36582-salah-kebakaran-hutan-kalimantan-merambat-ke-permukiman-brunei-darussalam) |
| `cateval-093` | `lingkungan-energi` | Foto kebakaran hutan Kalimantan diklaim merambat sampai ke IKN. | [source](https://turnbackhoax.id/articles/36485-salah-foto-kebakaran-hutan-kalimantan-merambat-ke-ikn) |
| `cateval-094` | `lingkungan-energi` | Kelangkaan BBM dikabarkan membuat warga berjoget di jalan sebagai bentuk protes. | [source](https://turnbackhoax.id/articles/37411-salah-warga-berjoget-akibat-kelangkaan-bbm) |
| `cateval-095` | `lingkungan-energi` | Dirut PLN disebut menjual data konsumen PLN ke China. | [source](https://turnbackhoax.id/articles/30104-salah-dirut-pln-jual-data-konsumen-pln-ke-china) |
| `cateval-096` | `lingkungan-energi` | Perairan Raja Ampat dikabarkan menyala merah akibat aktivitas tambang. | [source](https://turnbackhoax.id/articles/29507-salah-merah-menyala-raja-ampat-akibat-tambang) |
| `cateval-097` | `hiburan-olahraga-gaya-hidup` | AFC dikabarkan memutuskan Indonesia menggantikan Arab Saudi sebagai tuan rumah Piala Asia 2027. | [source](https://turnbackhoax.id/articles/37586-salah-afc-putuskan-indonesia-gantikan-arab-saudi-jadi-tuan-rumah-piala-asia-2027) |
| `cateval-098` | `hiburan-olahraga-gaya-hidup` | Indonesia disebut resmi mundur dan memboikot SEA Games 2027. | [source](https://turnbackhoax.id/articles/37598-salah-indonesia-resmi-mundur-dan-memboikot-sea-games-2027) |
| `cateval-099` | `hiburan-olahraga-gaya-hidup` | Kanye West dikabarkan mampir ke Solo dan bertemu Jokowi sebelum pulang ke Amerika. | [source](https://turnbackhoax.id/articles/37450-salah-dokumentasi-kanye-west-mampir-ke-solo-bertemu-jokowi-sebelum-pulang-ke-amerika) |
| `cateval-100` | `hiburan-olahraga-gaya-hidup` | Wasit Bahrain Ahmed Al-Kaf dikabarkan dipidana delapan tahun penjara. | [source](https://turnbackhoax.id/articles/23563-salah-wasit-bahrain-ahmed-al-kaf-dipidana-delapan-tahun-penjara) |
| `cateval-101` | `hiburan-olahraga-gaya-hidup` | Vietnam disebut mundur dari Piala AFF selamanya karena merasa dicurangi wasit. | [source](https://turnbackhoax.id/articles/21275-salah-vietnam-mundur-dari-piala-aff-selamanya-karena-dicurangi-wasit) |
| `cateval-102` | `hiburan-olahraga-gaya-hidup` | Pertandingan Indonesia versus Belanda dikabarkan berakhir 4-3 untuk Indonesia. | [source](https://turnbackhoax.id/articles/21139-salah-pertandingan-indonesia-4-vs-3-belanda) |
| `cateval-103` | `hiburan-olahraga-gaya-hidup` | PSSI disebut memutuskan Piala AFF tidak lagi masuk kalender timnas Indonesia. | [source](https://turnbackhoax.id/articles/20735-salah-resmi-pssi-putuskan-piala-aff-tidak-masuk-lagi-kalender-timnas-indonesia) |
| `cateval-104` | `hiburan-olahraga-gaya-hidup` | Shin Tae Yong dikabarkan bergabung dengan timnas Malaysia. | [source](https://turnbackhoax.id/articles/20755-salah-shin-tae-yong-gabung-timnas-malaysia) |
| `cateval-105` | `hiburan-olahraga-gaya-hidup` | FIFA disebut mencoret Guinea dari Olimpiade 2024 karena pelanggaran administratif. | [source](https://turnbackhoax.id/articles/20566-salah-presiden-fifa-coret-guinea-dari-olimpiade-2024) |
| `cateval-106` | `hiburan-olahraga-gaya-hidup` | FIFA dikabarkan mendiskualifikasi timnas Irak karena curang melawan Indonesia. | [source](https://turnbackhoax.id/articles/20456-salah-fifa-diskualifikasi-timnas-irak-karena-curang-lawan-indonesia) |
| `cateval-107` | `hiburan-olahraga-gaya-hidup` | Timnas Israel disebut didiskualifikasi dari Olimpiade Paris 2024 dan digantikan Indonesia. | [source](https://turnbackhoax.id/articles/20217-salah-timnas-israel-didiskualifikasi-dari-olimpiade-paris-2024-indonesia-menggantikannya) |
| `cateval-108` | `hiburan-olahraga-gaya-hidup` | Timnas Indonesia dikabarkan lolos Piala Dunia 2026 karena Irak mundur dari kualifikasi. | [source](https://turnbackhoax.id/articles/20038-salah-timnas-indonesia-lolos-piala-dunia-2026-karena-irak-mundur-dari-kualifikasi-pildun) |
| `cateval-109` | `agama-sosial-budaya` | Ormas Islam selain NU dan Muhammadiyah dikabarkan akan dibubarkan Kemenag. | [source](https://turnbackhoax.id/articles/37420-salah-ormas-islam-selain-nu-dan-muhammadiyah-akan-dibubarkan-kemenag) |
| `cateval-110` | `agama-sosial-budaya` | Kemenag disebut melarang pemasangan salib dan ornamen keagamaan lain di makam. | [source](https://turnbackhoax.id/articles/37306-salah-kemenag-larang-pemasangan-salib-dan-ornamen-keagamaan-lainnya-di-makam) |
| `cateval-111` | `agama-sosial-budaya` | Video masyarakat Muslim di Nepal diklaim membuang berhala ke laut. | [source](https://turnbackhoax.id/articles/36995-salah-video-masyarakat-muslim-di-nepal-buang-berhala-ke-laut) |
| `cateval-112` | `agama-sosial-budaya` | Video biksu beribadah di dalam masjid beredar sebagai bukti penodaan tempat ibadah. | [source](https://turnbackhoax.id/articles/21390-salah-umat-budha-sholat-di-masjid) |
| `cateval-113` | `agama-sosial-budaya` | Ketum PBNU Yahya Cholil Staquf dikabarkan mengikuti ritual Yahudi Koululam. | [source](https://turnbackhoax.id/articles/21257-salah-ketum-pbnu-yahya-cholil-staquf-ikuti-ritual-yahudi-koululam) |
| `cateval-114` | `agama-sosial-budaya` | Video melempar jumrah dengan menaiki helikopter beredar sebagai praktik haji baru. | [source](https://turnbackhoax.id/articles/21253-salah-video-melempar-jumrah-dengan-menaiki-helikopter) |
| `cateval-115` | `agama-sosial-budaya` | Kemenag dikabarkan mewajibkan tes DNA bagi orang yang mengaku cucu Rasulullah. | [source](https://turnbackhoax.id/articles/19919-salah-kemenag-yang-mengaku-cucu-rasulullah-saw-wajib-tes-dna-terlebih-dahulu) |
| `cateval-116` | `agama-sosial-budaya` | Gambar Gus Miftah memegang salib beredar sebagai bukti perpindahan keyakinan. | [source](https://turnbackhoax.id/articles/19324-salah-gambar-gus-miftah-memegang-salib) |
| `cateval-117` | `agama-sosial-budaya` | Lirik lagu soundtrack Avatar disebut memiliki tujuan memuja dewa Hindu. | [source](https://turnbackhoax.id/articles/19166-salah-lirik-di-lagu-soundtrack-serial-avatar-the-last-airbender-memiliki-tujuan-untuk-memuja-dewa-hindu) |
| `cateval-118` | `agama-sosial-budaya` | Agnes Mo dikabarkan telah menjadi mualaf. | [source](https://turnbackhoax.id/articles/17125-salah-agnes-mo-jadi-mualaf) |
| `cateval-119` | `agama-sosial-budaya` | Video preman melecehkan masjid beredar sebagai bukti pembiaran aparat. | [source](https://turnbackhoax.id/articles/16861-salah-video-masjid-tempat-ibadah-umat-islam-sedang-di-lecehkan-oleh-para-preman) |
| `cateval-120` | `agama-sosial-budaya` | Perceraian warga Filipina disebut bisa diurus lewat Pengadilan Syariah asal bersedia masuk Islam. | [source](https://turnbackhoax.id/articles/16418-salah-proses-perceraian-berdasarkan-agama-islam-bagi-warga-filipina-yang-bersedia-masuk-islam) |
| `cateval-121` | `lainnya` | Bill Gates dikabarkan meluncurkan produk susu berbahan belatung untuk konsumsi massal. | [source](https://turnbackhoax.id/articles/21398-salah-bill-gates-meluncurkan-susu-belatung) |
| `cateval-122` | `lainnya` | Produk Indomie dikabarkan dijual sepaket dengan beras dalam program bantuan pangan. | [source](https://turnbackhoax.id/articles/23590-salah-produk-indomie-sepaket-dengan-beras) |
| `cateval-123` | `lainnya` | Hotel Shangri-La Surabaya dikabarkan dijual dengan harga Rp2,3 triliun. | [source](https://turnbackhoax.id/articles/36585-salah-hotel-shangri-la-surabaya-dijual-rp2-3-t) |
| `cateval-124` | `lainnya` | Elon Musk disebut meluncurkan Tesla Pi Phone dengan internet gratis seumur hidup. | [source](https://turnbackhoax.id/articles/29506-salah-elon-musk-luncurkan-tesla-pi-phone-gratis-internet-seumur-hidup) |
| `cateval-125` | `lainnya` | Minuman keras merek Orang Tua dikabarkan beredar dalam kemasan saset di masyarakat. | [source](https://turnbackhoax.id/articles/22566-salah-minuman-keras-orang-tua-dalam-kemasan-saset-beredar-di-masyarakat) |
| `cateval-126` | `lainnya` | Dokumen surat pengunduran diri Prabowo sebagai presiden beredar dan diklaim resmi. | [source](https://turnbackhoax.id/articles/37413-parodi-dokumen-surat-pengunduran-diri-prabowo-subianto-sebagai-presiden) |
| `cateval-127` | `lainnya` | Pembelian uang koin Angklung Indonesia oleh Donald Trump dikabarkan sebagai kesepakatan dagang. | [source](https://turnbackhoax.id/articles/30793-komedi-pembelian-uang-koin-angklung-indonesia-oleh-donald-trump) |
| `cateval-128` | `lainnya` | Program kondom gratis untuk mahasiswa dari Kemenkes dikabarkan resmi diluncurkan. | [source](https://turnbackhoax.id/articles/29605-parodi-program-kondom-gratis-untuk-mahasiswa-dari-kemenkes) |
| `cateval-129` | `lainnya` | Video kakek penjual keripik ditendang Satpol PP beredar sebagai bukti kekerasan aparat. | [source](https://turnbackhoax.id/articles/37370-salah-kakek-penjual-keripik-ditendang-oleh-satpol-pp) |
| `cateval-130` | `lainnya` | Aturan baru dikabarkan melarang semua jenis truk melintas di jalan tol. | [source](https://turnbackhoax.id/articles/37308-salah-aturan-baru-semua-jenis-truk-dilarang-pakai-jalan-tol) |
| `cateval-131` | `lainnya` | Video serangan ke Bandara King Khalid di Riyadh diklaim sebagai perang besar di Arab Saudi. | [source](https://turnbackhoax.id/articles/37622-salah-video-serangan-ke-bandara-king-khalid-di-riyadh-saudi-arabia) |
| `cateval-132` | `lainnya` | Pemanjat patung Bundaran HI dari Greenpeace dikabarkan tercatat sebagai kader PDIP sejak 2025. | [source](https://turnbackhoax.id/articles/37374-salah-tiga-pemanjat-patung-bundaran-hi-dari-greenpeace-tercatat-sebagai-kader-pdip-sejak-2025) |
