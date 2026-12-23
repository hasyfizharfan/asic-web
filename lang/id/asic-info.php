<?php

/** Teks halaman informasi publik. Isi utama (panduan, FAQ, legal, lokasi) dikelola panitia lewat menu Konten. */
return [
    'menu' => 'Menu informasi',
    'nav_label' => 'Informasi',
    'groups' => ['participants' => 'Untuk peserta', 'conference' => 'Tentang ASIC', 'legal' => 'Ketentuan'],
    'nav' => [
        'downloads' => 'Unduhan', 'guidelines' => 'Panduan presentasi', 'faq' => 'Tanya jawab', 'venue' => 'Lokasi acara', 'accommodation' => 'Akomodasi', 'travel' => 'Visa dan perjalanan',
        'archive' => 'Arsip konferensi', 'gallery' => 'Galeri', 'sponsorship' => 'Sponsorship dan pameran', 'contact' => 'Kontak',
        'terms' => 'Syarat dan ketentuan', 'privacy' => 'Kebijakan privasi', 'ethics' => 'Etika publikasi',
    ],
    'pages' => [
        'downloads' => ['Unduhan', 'Template dan panduan untuk abstrak, presentasi, dan makalah lengkap.'],
        'guidelines' => ['Panduan presentasi', 'Ketentuan untuk presenter oral (luring atau daring) dan poster (luring).'],
        'faq' => ['Tanya jawab', 'Jawaban singkat tentang pendaftaran, abstrak, pembayaran, presentasi, dan publikasi.'],
        'venue' => ['Lokasi acara', 'Tempat acara, ruangan, dan cara menuju lokasi.'],
        'accommodation' => ['Akomodasi', 'Hotel di lokasi acara, hotel lain di dekatnya, dan tempat menukar uang.'],
        'travel' => ['Visa dan perjalanan', 'Persiapan bagi peserta dari luar Indonesia dan luar Padang.'],
        'archive' => ['Arsip konferensi', 'Tema, pembicara, publikasi, dan dokumentasi ASIC sejak 2018.'],
        'gallery' => ['Galeri', 'Dokumentasi ASIC dari edisi ke edisi.'],
        'sponsorship' => ['Sponsorship dan pameran', 'Dukung ASIC 2027 dan temui peneliti serta pelaku pertanian.'],
        'contact' => ['Kontak', 'Pilih topik pertanyaan agar pesan Anda langsung sampai ke bagian yang tepat.'],
        'terms' => ['Syarat dan ketentuan', 'Aturan keikutsertaan peserta 4th ASIC 2027.'],
        'privacy' => ['Kebijakan privasi', 'Data apa yang dikumpulkan panitia dan untuk apa dipakai.'],
        'ethics' => ['Etika publikasi', 'Pedoman bagi penulis, penelaah, dan editor.'],
    ],
    'search' => ['title' => 'Cari informasi', 'label' => 'Cari di halaman informasi', 'placeholder' => 'Cari, misalnya sertifikat atau visa', 'lead' => 'Tulis kata kunci untuk mencari di panduan, tanya jawab, lokasi, arsip, dan ketentuan.', 'found' => ':n hasil untuk “:q”', 'none' => 'Tidak ada hasil. Coba kata lain atau hubungi panitia.', 'none_short' => 'Tidak ada hasil.', 'see_all' => 'Lihat semua hasil'],
    'help' => ['title' => 'Belum menemukan jawabannya?', 'action' => 'Hubungi panitia'],
    'downloads' => [
        'preview' => 'Lihat', 'download' => 'Unduh', 'due' => 'Paling lambat :date', 'window' => 'Dikirim :date',
        'about' => [
            'Abstrak' => ['Template abstrak', 'Susunan judul, penulis, afiliasi, abstrak, dan kata kunci. Pakai sebelum mengirim abstrak.'],
            'Presentasi' => ['Template presentasi', 'Tampilan slide untuk presenter oral.'],
            'Artikel' => ['Template makalah lengkap', 'Format IOP Conference Series. Pakai setelah abstrak Anda diterima.'],
            'Panduan' => ['Panduan presenter', 'Cara menyiapkan slide, menamai berkas, dan presentasi lewat Zoom.'],
        ],
    ],
    'guidelines' => [
        'oral' => 'Presentasi oral', 'poster' => 'Presentasi poster',
        'talk' => 'Presentasi', 'discussion' => 'Diskusi', 'minutes' => ':n menit',
        'poster_size' => '60 × 160 cm', 'poster_parts' => ['Judul, penulis, afiliasi', 'Abstrak', 'Pendahuluan', 'Metode', 'Hasil', 'Kesimpulan'],
        'poster_rules' => ['Khusus peserta luring.', 'X-banner beserta standnya disiapkan presenter.', 'Berdiri di dekat poster selama penilaian.', 'Sesi poster: 4 Agustus 2027, 11.35–12.30 WIB.'],
        'due' => 'Batas mengirim slide', 'due_note' => 'Unggah slide lewat menu Presentasi di akun Anda. PPT atau PPTX, maksimal 25 MB. Presenter poster cukup membawa X-banner.',
        'file_name' => 'Nama berkas', 'file_name_note' => 'Nomor ID di LoA, nama belakang, lalu institusi.', 'file_parts' => ['ID LoA', 'Nama belakang', 'Institusi'],
    ],
    'faq' => [
        'search' => 'Cari pertanyaan', 'none' => 'Tidak ada pertanyaan yang cocok. Coba kata lain atau hubungi panitia.',
        'groups' => ['Umum' => 'Umum dan pendaftaran', 'Abstrak' => 'Abstrak', 'Pembayaran' => 'Pembayaran', 'Presentasi' => 'Presentasi', 'Kehadiran' => 'Kehadiran dan sertifikat', 'Publikasi' => 'Publikasi'],
    ],
    'venue' => [
        'place' => 'Tempat', 'date' => 'Tanggal', 'format' => 'Format', 'hybrid' => 'Hybrid: hadir langsung atau lewat Zoom', 'map' => 'Peta lokasi', 'open_map' => 'Buka di Google Maps',
        'rooms' => 'Ruangan', 'room_list' => [['Ballroom', 'Pembukaan, sesi pleno, dan penutupan'], ['Ruang A–F', 'Sesi paralel luring'], ['Zoom', 'Sesi paralel daring']],
        'stay' => 'Cari penginapan', 'stay_lead' => 'Hotel di lokasi acara, hotel lain di dekatnya, dan tempat menukar uang.',
    ],
    'accommodation' => [
        'card' => 'Hotel dekat lokasi acara dan penukaran uang.', 'at_venue' => 'Hotel tempat acara berlangsung', 'map' => 'Lihat peta', 'route' => 'Rute', 'website' => 'Situs', 'offer' => 'Harga khusus peserta:',
        'backup_title' => 'Hotel lain di dekat lokasi', 'backup_lead' => 'Pilihan bila hotel acara penuh atau Anda mencari harga lain. Pesan langsung ke hotel, karena harga dan sisa kamar bisa berubah.',
        'exchange_title' => 'Penukaran uang', 'exchange_lead' => 'Hubungi dulu untuk memastikan jam buka dan kurs, lalu bawa paspor. Gunakan tempat penukaran yang berizin Bank Indonesia.',
        'distance' => 'Sekitar :km km dari lokasi acara', 'distance_note' => 'Jarak dihitung lurus di peta. Tekan Rute untuk melihat jarak dan waktu tempuh sebenarnya.',
    ],
    'link' => 'Buka situs',
    'archive' => [
        'publications' => 'Publikasi', 'speakers' => ['Keynote' => 'Pembicara utama', 'Invited' => 'Pembicara undangan', 'Panel' => 'Pembicara panel', '' => 'Pembicara'], 'photos' => 'Dokumentasi', 'see' => 'Lihat edisi ini', 'back' => 'Semua edisi',
        'about' => [
            '2024' => 'Diselenggarakan hybrid bersama rapat tahunan dekan BKS-PTN Wilayah Barat bidang ilmu pertanian. Kunjungan lapangan menuju Sirukam Dairy Farm, BSIP Sumatera Barat, dan Danau Singkarak.',
            '2022' => 'Diselenggarakan sepenuhnya daring selama dua hari dan gratis bagi peserta, bekerja sama dengan LPPM Universitas Andalas.',
            '2018' => 'Edisi pertama: dua hari presentasi makalah dan poster, dilanjutkan satu hari kunjungan ke kebun Solok Rajo Coffee dan pusat alih teknologi pertanian Universitas Andalas.',
        ],
    ],
    'gallery' => ['open' => 'Perbesar foto', 'close' => 'Tutup', 'prev' => 'Foto sebelumnya', 'next' => 'Foto berikutnya', 'edition' => 'Tentang edisi ini'],
    'sponsorship' => [
        'facts' => [['±300', 'target peserta'], ['12', 'pembicara dalam dan luar negeri'], ['2 hari', 'hybrid, 3–4 Agustus 2027'], ['Ke-4', 'sejak 2018']],
        'packages' => 'Paket sponsorship', 'choose' => 'Pilih :name', 'steps_title' => 'Setelah Anda mengirim formulir',
        'steps' => ['Permintaan masuk ke Sekretariat.', 'Panitia menghubungi Anda untuk membahas manfaat dan nilai dukungan.', 'Setelah disepakati, logo Anda ditampilkan di situs ini.'],
        'form_lead' => 'Isi kebutuhan Anda, panitia akan menghubungi lewat email.',
    ],
    'contact' => [
        'write' => 'Tulis email', 'topics' => [
            ['how_to_reg', 'Pendaftaran dan akun', 'Kode verifikasi, data diri, kategori peserta', 'Pendaftaran dan akun'],
            ['description', 'Abstrak', 'Pengiriman, revisi, dan hasil seleksi', 'Abstrak'],
            ['payments', 'Pembayaran', 'Invoice, bukti bayar, perpanjangan, pengembalian dana', 'Pembayaran'],
            ['co_present', 'Presentasi', 'Jadwal, slide, poster, dan Zoom', 'Presentasi'],
            ['menu_book', 'Publikasi', 'Makalah lengkap dan proses telaah', 'Publikasi'],
            ['flight', 'Visa dan perjalanan', 'LoA dan surat pendukung', 'Visa dan perjalanan'],
        ],
        'wa_message' => 'Halo Panitia ASIC 2027, saya ingin bertanya.',
        'tip' => 'Sertakan nama lengkap dan nomor invoice atau ID LoA agar lebih cepat dibantu.',
        'people' => 'Narahubung', 'office' => 'Sekretariat', 'office_lines' => ['Fakultas Pertanian, Universitas Andalas', 'Kampus Limau Manis, Padang 25163', 'Sumatera Barat, Indonesia'], 'groups' => 'Grup peserta',
    ],
    'legal' => ['toc' => 'Isi dokumen', 'version' => 'Versi :version', 'effective' => 'Berlaku mulai :date', 'print' => 'Cetak'],
];
