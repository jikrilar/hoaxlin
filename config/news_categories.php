<?php

/**
 * Single source of news categories for the public category statistic.
 *
 * Categories are a coarse, automatically estimated grouping — not a fact and
 * not a classifier label. The list follows PLAN-revisi-client.md Appendix A
 * (owner-changeable, Lampiran E-2); changing it means editing this file only.
 *
 * `kb_topics` maps each category to knowledge-base topic slugs. Slugs that only
 * appear in the future v1.2.0 corpus (`pajak`, `penipuan`, `hiburan`,
 * `gaya-hidup`, `agama`, `sosial-budaya`) are declared here so the mapping is
 * ready, and every runtime v1.1.1 topic is mapped exactly once.
 *
 * `prototypes` are short claim examples written for this project. They are
 * never copied from `datasets/challenge/`, the frozen evaluation sets, or user
 * submissions; they only give the categorizer (RB.2) reference wording.
 *
 * `version` is bumped whenever the list or a prototype changes, so stored
 * `detection_results.category_version` values stay interpretable.
 */
return [
    'version' => '1',

    'categories' => [
        [
            'slug' => 'kesehatan',
            'label' => 'Kesehatan',
            'description' => 'Kabar seputar penyakit, obat, vaksin, dan layanan kesehatan.',
            'kb_topics' => ['kesehatan'],
            'prototypes' => [
                'Vaksin baru disebut menyebabkan penyakit lain pada anak.',
                'Ramuan herbal tertentu diklaim menyembuhkan penyakit tanpa obat dokter.',
                'Rumah sakit pemerintah dinyatakan menolak pasien tanpa biaya.',
                'Obat yang beredar di pasaran disebut mengandung bahan berbahaya.',
                'Jadwal imunisasi nasional disebut dihapus tahun ini.',
            ],
        ],
        [
            'slug' => 'bencana-cuaca',
            'label' => 'Bencana & Cuaca',
            'description' => 'Informasi gempa, cuaca ekstrem, banjir, dan peringatan bencana.',
            'kb_topics' => ['bencana-cuaca'],
            'prototypes' => [
                'Peringatan tsunami besar disebut berlaku untuk seluruh pantai selatan.',
                'Prakiraan cuaca menyebut hujan es akan turun di semua kota.',
                'Gempa berkekuatan besar dikabarkan akan terjadi pekan depan.',
                'Bendungan dilaporkan jebol dan menenggelamkan beberapa kecamatan.',
                'Awan panas gunung disebut mengarah ke permukiman warga.',
            ],
        ],
        [
            'slug' => 'politik-pemerintahan',
            'label' => 'Politik & Pemerintahan',
            'description' => 'Kabar tentang kebijakan pemerintah, pejabat, pemilu, dan lembaga negara.',
            'kb_topics' => ['pemerintahan'],
            'prototypes' => [
                'Seorang pejabat disebut mengundurkan diri melalui surat yang beredar.',
                'Pemerintah dikabarkan membubarkan sebuah lembaga negara.',
                'Jadwal pemilu disebut dipindahkan tanpa keputusan resmi.',
                'Anggota dewan dinyatakan menerima suap dari perusahaan tertentu.',
                'Presiden disebut menandatangani peraturan yang belum diumumkan.',
            ],
        ],
        [
            'slug' => 'ekonomi-keuangan',
            'label' => 'Ekonomi & Keuangan',
            'description' => 'Kabar tentang harga, anggaran, pajak, bank, dan kebijakan ekonomi.',
            'kb_topics' => ['ekonomi-keuangan', 'keuangan-digital', 'pajak'],
            'prototypes' => [
                'Harga bahan pokok disebut naik dua kali lipat bulan depan.',
                'Pemerintah dikabarkan menghapus pajak untuk semua kendaraan.',
                'Bank sentral dinyatakan membekukan seluruh rekening nasabah.',
                'Anggaran bantuan daerah disebut dipotong tanpa pengumuman.',
                'Uang rupiah baru disebut tidak berlaku lagi mulai besok.',
            ],
        ],
        [
            'slug' => 'penipuan-keamanan-digital',
            'label' => 'Penipuan & Keamanan Digital',
            'description' => 'Modus penipuan, tautan palsu, akun bajakan, dan keamanan data.',
            'kb_topics' => ['keamanan-digital', 'penipuan'],
            'prototypes' => [
                'Pesan berantai meminta korban membuka tautan untuk mencairkan dana.',
                'Akun resmi sebuah instansi disebut dibajak dan mengirim undian.',
                'Penipu mengaku petugas bank dan meminta kode sekali pakai.',
                'Aplikasi pinjaman ilegal disebut mendata kontak ponsel pengguna.',
                'Undangan pernikahan berformat aplikasi disebut menyebarkan malware.',
            ],
        ],
        [
            'slug' => 'bantuan-layanan-publik',
            'label' => 'Bantuan & Layanan Publik',
            'description' => 'Kabar tentang bansos, subsidi, administrasi kependudukan, dan layanan pemerintah.',
            'kb_topics' => ['bantuan-publik', 'layanan-publik'],
            'prototypes' => [
                'Bantuan sosial disebut cair tanpa pendaftaran melalui aplikasi.',
                'Warga diminta mengunggah foto kartu keluarga untuk mendapat subsidi.',
                'Layanan pembuatan dokumen kependudukan disebut dipungut biaya baru.',
                'Penerima bantuan disebut wajib membayar biaya administrasi di kantor pos.',
                'Pendaftaran program bantuan dibuka hanya melalui tautan tertentu.',
            ],
        ],
        [
            'slug' => 'pendidikan',
            'label' => 'Pendidikan',
            'description' => 'Kabar tentang sekolah, kampus, beasiswa, dan kurikulum.',
            'kb_topics' => ['pendidikan'],
            'prototypes' => [
                'Beasiswa penuh disebut dibuka tanpa seleksi dan tanpa syarat.',
                'Kurikulum sekolah dinyatakan menghapus mata pelajaran tertentu.',
                'Biaya kuliah disebut naik untuk semua perguruan tinggi negeri.',
                'Ujian nasional dikabarkan digelar ulang bulan depan.',
                'Seleksi masuk sekolah disebut memakai nilai uang pendaftaran.',
            ],
        ],
        [
            'slug' => 'lingkungan-energi',
            'label' => 'Lingkungan & Energi',
            'description' => 'Kabar tentang polusi, sampah, energi, listrik, dan sumber daya alam.',
            'kb_topics' => ['lingkungan', 'energi'],
            'prototypes' => [
                'Harga listrik disebut naik tiga kali lipat mulai bulan depan.',
                'Pemerintah dikabarkan menghentikan seluruh ekspor batu bara.',
                'Sungai dinyatakan tercemar limbah pabrik tanpa hasil uji resmi.',
                'Subsidi bahan bakar disebut dihapus untuk kendaraan pribadi.',
                'Hutan lindung dikabarkan dibuka untuk tambang baru.',
            ],
        ],
        [
            'slug' => 'hiburan-olahraga-gaya-hidup',
            'label' => 'Hiburan, Olahraga & Gaya Hidup',
            'description' => 'Kabar tentang selebritas, pertandingan, kuliner, dan tren gaya hidup.',
            'kb_topics' => ['olahraga', 'hiburan', 'gaya-hidup'],
            'prototypes' => [
                'Seorang pesepak bola disebut pindah klub melalui unggahan akun penggemar.',
                'Artis dinyatakan meninggal dalam kabar yang beredar di grup pesan.',
                'Makanan tertentu disebut dapat menggantikan pengobatan medis.',
                'Turnamen olahraga dikabarkan dibatalkan karena kerusuhan.',
                'Tren diet baru disebut berbahaya tanpa penjelasan ahli.',
            ],
        ],
        [
            'slug' => 'agama-sosial-budaya',
            'label' => 'Agama & Sosial Budaya',
            'description' => 'Kabar tentang ibadah, hari besar, adat, dan isu sosial kemasyarakatan.',
            'kb_topics' => ['agama', 'sosial-budaya'],
            'prototypes' => [
                'Jadwal hari besar keagamaan disebut berubah tanpa pengumuman resmi.',
                'Sebuah tempat ibadah dikabarkan ditutup permanen oleh pemerintah.',
                'Tradisi daerah dinyatakan dilarang melalui surat yang beredar.',
                'Tokoh agama disebut mengeluarkan fatwa yang tidak pernah disampaikan.',
                'Kerusuhan antarkelompok dikabarkan terjadi di sebuah kampung.',
            ],
        ],
        [
            'slug' => 'lainnya',
            'label' => 'Lainnya',
            'description' => 'Kategori cadangan bila informasi tidak cocok dengan kategori lain.',
            'kb_topics' => [],
            'prototypes' => [
                'Informasi umum yang tidak terkait topik berita tertentu.',
                'Pesan berantai tanpa konteks yang jelas asalnya.',
                'Kabar campuran dari beberapa topik sekaligus.',
            ],
        ],
    ],
];
