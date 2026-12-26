<?php

/** Panduan interaktif portal. Setiap langkah: [sasaran data-tour, judul, penjelasan]. "menu:{rute}" = butir menu samping. */
return [
    'ui' => [
        'button' => 'Panduan halaman ini', 'step' => ':n dari :total', 'prev' => 'Sebelumnya', 'next' => 'Berikutnya', 'done' => 'Selesai', 'skip' => 'Lewati',
        'close' => 'Tutup panduan', 'again' => 'Panduan bisa dibuka lagi lewat tombol ? di kanan atas.',
    ],

    'overview' => [
        'participant' => [
            ['next', 'Mulai dari sini', 'Kotak ini selalu menunjukkan satu hal yang perlu Anda kerjakan sekarang. Tekan tombol kuning untuk langsung ke halamannya.'],
            ['stages', 'Tahap Anda', 'Kotak bergaris hijau sedang berjalan, tanda centang berarti selesai, dan gembok berarti belum terbuka.'],
            ['menu:portal.participant.abstract', 'Abstrak Saya', 'Kirim abstrak, lihat hasil seleksi, dan unggah revisi. Anda boleh mengirim sampai tiga abstrak.'],
            ['menu:portal.participant.payment.checkout', 'Pembayaran', 'Lihat total dan batas bayar, lalu unggah bukti transfer di sini.'],
            ['menu:portal.participant.attendance', 'QR Kehadiran', 'Dipakai saat acara: tunjukkan QR pribadi ketika tiba, dan pindai QR di setiap sesi.'],
            ['menu:portal.participant.documents', 'Dokumen', 'LoA, invoice, receipt, dan sertifikat Anda tersimpan di sini.'],
            ['help', 'Bertanya ke panitia', 'Tekan nama narahubung untuk membuka WhatsApp dengan pesan yang sudah terisi.'],
        ],
        'secretariat' => [
            ['menu:portal.secretariat.participants', 'Semua peserta', 'Satu tabel berisi kehadiran, slide, dan sertifikat setiap peserta. Tabelnya bisa dicari dan diekspor.'],
            ['menu:portal.secretariat.abstracts.index', 'Daftar Abstrak', 'Judul dan status setiap abstrak yang masuk. Penilaiannya dilakukan Tim Abstrak.'],
            ['menu:portal.secretariat.reregistration', 'Registrasi Ulang', 'Pindai QR pribadi peserta luring ketika mereka tiba. Mode uji bisa dipakai untuk latihan tanpa mencatat data.'],
            ['menu:portal.secretariat.attendance', 'Presensi & Presentasi', 'Buat sesi, lalu tampilkan QR-nya di proyektor atau Zoom agar peserta bisa absen.'],
            ['menu:portal.secretariat.presentations', 'Slide presentasi', 'Slide yang sudah dikirim presenter, bisa diunduh satu per satu atau sekaligus.'],
            ['menu:portal.secretariat.recap', 'Rekapitulasi', 'Ringkasan angka peserta dan pembayaran untuk laporan.'],
            ['menu:portal.secretariat.announcements', 'Pengumuman', 'Kirim pengumuman ke peserta dan atur tautan grup WhatsApp.'],
            ['menu:portal.secretariat.content', 'Konten Website', 'Ubah tanggal penting, tanya jawab, akomodasi, dan isi lain di website. Perpanjangan masa abstrak juga diumumkan dari sini.'],
        ],
        'treasurer' => [
            ['menu:portal.treasurer.participants', 'Semua peserta', 'Siapa yang sudah membayar, siapa yang belum, dan kapan batasnya.'],
            ['menu:portal.treasurer.payments.index', 'Antrean Pembayaran', 'Buka bukti bayar yang masuk, cocokkan dengan mutasi rekening, lalu setujui atau tolak dengan alasan.'],
            ['menu:portal.treasurer.receipts.preview', 'Receipt', 'Receipt terbit setelah pembayaran disetujui. Lihat hasilnya di sini.'],
            ['menu:portal.treasurer.refunds', 'Pengembalian Dana', 'Aturan pengembalian dana. Uangnya dikembalikan di luar website.'],
            ['menu:portal.treasurer.tariffs', 'Tarif Seminar', 'Atur biaya registrasi dan layanan tambahan seperti field trip untuk setiap periode.'],
        ],
        'reviewer' => [
            ['menu:portal.reviewer.queue', 'Antrean Abstrak', 'Abstrak yang menunggu keputusan. Buka satu, baca berkasnya, lalu terima, minta revisi, atau tolak.'],
            ['menu:portal.reviewer.all', 'Semua abstrak', 'Status setiap abstrak, termasuk yang sudah diputuskan. Identitas penulis disembunyikan.'],
            ['menu:portal.reviewer.profile', 'Profil', 'Ganti kata sandi Anda di sini.'],
        ],
        'admin' => [
            ['menu:portal.admin.participants', 'Semua peserta', 'Seluruh pendaftar dari abstrak sampai sertifikat dalam satu tabel.'],
            ['menu:portal.admin.users', 'Pengguna & Peran', 'Buat akun panitia, tentukan perannya, dan ganti kata sandi yang terlupa.'],
            ['menu:portal.admin.permissions', 'Hak Akses', 'Atur apa saja yang boleh dibuka setiap peran.'],
            ['menu:portal.admin.signatures', 'Tanda tangan digital', 'Unggah tanda tangan dan stempel yang dipakai di surat dan sertifikat.'],
            ['menu:portal.admin.certificate', 'Desain dokumen', 'Unggah template sertifikat, lalu atur letak nama, tanda tangan, dan stempel.'],
            ['menu:portal.admin.templates', 'Template Dokumen', 'Kelola template dokumen dan berkas yang diunduh peserta.'],
            ['menu:portal.admin.content', 'Konten Website', 'Ubah tanggal penting, tanya jawab, akomodasi, dan isi lain di website.'],
            ['menu:portal.admin.settings', 'Pengaturan', 'Atur acara, periode pendaftaran, dan informasi pembayaran.'],
            ['menu:portal.admin.archive', 'Arsip Seminar', 'Simpan dan buka kembali data seminar yang sudah selesai.'],
        ],
    ],

    /** Penutup panduan umum. */
    'closing' => [
        ['bell', 'Notifikasi', 'Kabar terbaru muncul di lonceng ini. Angka menunjukkan yang belum dibaca.'],
        ['tour', 'Ulangi kapan saja', 'Tekan tombol ini untuk membuka panduan lagi. Di halaman lain, isinya menjelaskan halaman tersebut.'],
    ],

    'pages' => [
        'portal.participant.registration' => [
            ['reg-summary', 'Registrasi Anda', 'Ringkasan pilihan Anda. Pilihan yang sudah tersimpan tidak bisa diubah sendiri, jadi hubungi panitia bila ada yang keliru.'],
            ['reg-type', 'Pilih jenis peserta', 'Oral dan Poster untuk yang membawakan makalah, Non-presenter untuk yang hanya mengikuti. Poster hanya untuk peserta yang hadir langsung.'],
            ['reg-options', 'Kategori dan cara hadir', 'Biaya menyesuaikan kategori, luring atau daring, dan pilihan publikasi.'],
            ['reg-submit', 'Periksa lalu kirim', 'Perkiraan biaya tampil di sini. Pastikan pilihannya benar sebelum mengirim.'],
            ['paper-add', 'Punya abstrak lain?', 'Kirim sampai tiga abstrak. Abstrak diterima yang kedua dan ketiga mendapat diskon 50% biaya registrasi.'],
        ],
        'portal.participant.abstract' => [
            ['papers', 'Pilih abstrak', 'Setiap abstrak punya status dan nomor sendiri. Tekan salah satu untuk melihat rinciannya.'],
            ['abs-form', 'Isi dan unggah', 'Pakai template dari panitia, tulis dalam bahasa Inggris, lalu unggah berkas Word.'],
            ['abs-status', 'Status abstrak', 'Hasil seleksi dan catatan Tim Abstrak tampil di sini. Bila diminta revisi, unggah versi baru sebelum batasnya.'],
            ['paper-add', 'Kirim abstrak lain', 'Boleh sampai tiga. Abstrak diterima yang kedua dan ketiga mendapat diskon 50% biaya registrasi.'],
        ],
        'portal.participant.payment.checkout' => [
            ['papers', 'Pilih invoice', 'Setiap abstrak yang diterima punya invoice sendiri. Tekan salah satu untuk membukanya.'],
            ['pay-first', 'Bayar invoice utama dulu', 'Invoice berdiskon baru bisa dibayar setelah invoice utama dibayar.'],
            ['pay-total', 'Jumlah dan batas bayar', 'Bayar sesuai jumlah ini sebelum tanggal batasnya. Rinciannya ada di panel yang sama.'],
            ['pay-online', 'Bayar sekarang', 'Pilih QRIS, virtual account, atau kartu di halaman berikutnya. Invoice langsung lunas tanpa unggah bukti.'],
            ['pay-manual', 'Atau transfer sendiri', 'Buka bagian ini bila ingin mengirim ke rekening panitia dan mengunggah buktinya.'],
            ['pay-method', 'Cara membayar', 'Pilih salah satu cara. Tekan ikon salin di samping nomor rekening agar tidak salah ketik.'],
            ['pay-proof', 'Unggah bukti', 'Setelah membayar, unggah foto atau PDF buktinya. Bendahara memeriksanya, lalu receipt terbit.'],
        ],
        'portal.participant.full-paper' => [
            ['papers', 'Pilih abstrak', 'Setiap abstrak yang diterima punya slide sendiri.'],
            ['ppt', 'Unggah slide', 'Kirim berkas PPT atau PPTX sebelum batasnya. Slide masih bisa diganti dengan mengunggah ulang.'],
            ['paper-link', 'Makalah lengkap', 'Makalah untuk prosiding atau jurnal dikirim lewat tautan ini, bukan lewat unggahan slide.'],
        ],
        'portal.participant.attendance' => [
            ['qr-own', 'QR pribadi', 'Tunjukkan QR ini ke panitia ketika Anda tiba di lokasi. Satu QR berlaku untuk semua abstrak Anda.'],
            ['qr-scan', 'Absen setiap sesi', 'Buka kamera di sini, lalu arahkan ke QR yang ditampilkan panitia di layar atau Zoom.'],
        ],
        'portal.participant.certificate' => [
            ['papers', 'Pilih abstrak', 'Setiap abstrak yang dipresentasikan punya sertifikat sendiri.'],
            ['cert', 'Syarat sertifikat', 'Sertifikat bisa diunduh setelah semua syarat di daftar ini bertanda centang.'],
        ],
        'portal.participant.documents' => [
            ['docs', 'Dokumen Anda', 'Lihat dulu di layar atau langsung unduh. Dokumen baru muncul di sini begitu diterbitkan panitia.'],
        ],
    ],
];
