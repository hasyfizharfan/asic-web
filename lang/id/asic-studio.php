<?php

/** Papan desain dokumen (Admin): sertifikat dan letak tanda tangan di surat resmi. */
return [
    'title' => 'Desain dokumen', 'back' => 'Kembali', 'documents' => 'Pilih dokumen', 'tools' => 'Pilihan desain', 'settings' => 'Pengaturan bagian terpilih',
    'docs' => ['certificate' => 'Sertifikat', 'LOA' => 'LoA', 'Penolakan' => 'Surat penolakan', 'Invoice' => 'Invoice', 'Receipt' => 'Receipt'],
    'undo' => 'Urungkan', 'redo' => 'Ulangi', 'how' => 'Cara pakai', 'start' => 'Mulai', 'preview' => 'Lihat hasil', 'save' => 'Simpan', 'saving' => 'Menyimpan…', 'is_saved' => 'Tersimpan',
    'saved' => 'Desain tersimpan. Dokumen berikutnya memakai desain ini.', 'save_failed' => 'Desain belum tersimpan. Coba lagi.', 'zoom_in' => 'Perbesar tampilan', 'zoom_out' => 'Perkecil tampilan', 'zoom_fit' => 'Pas dengan layar',
    'certificate' => [
        'steps' => [
            ['upload_file', 'Unggah template', 'Sertifikat yang sudah jadi, tinggal nama dan tanda tangannya yang kosong. PDF, PNG, atau JPG.'],
            ['open_with', 'Taruh nama peserta', 'Klik namanya, lalu geser ke tempatnya. Tarik bulatan di sudut untuk mengubah ukuran.'],
            ['draw', 'Pilih tanda tangan dan stempel', 'Klik milik siapa saja di panel, boleh lebih dari satu, lalu geser ke tempatnya.'],
            ['save', 'Tekan Simpan', 'Sertifikat yang terbit setelah itu memakai susunan ini. Salah? Tekan Urungkan.'],
        ],
        'template' => 'Template', 'upload_template' => 'Unggah template', 'change_template' => 'Ganti template', 'template_help' => 'PDF, PNG, atau JPG. Satu halaman.',
        'builtin_note' => 'Belum ada template. Sementara memakai desain bawaan.', 'use_builtin' => 'Pakai desain bawaan', 'template_ready' => 'Template terpasang. Geser nama ke tempatnya.',
        'uploading' => 'Memasang template…', 'upload_failed' => 'Template gagal dibaca. Coba simpan ulang sebagai PDF atau PNG.', 'wrong_type' => 'Simpan dulu template-nya sebagai PDF, PNG, atau JPG.', 'bad_ratio' => 'Template terlalu panjang atau terlalu lebar untuk sertifikat.', 'drop' => 'Lepaskan template di sini',
        'fields_title' => 'Isian peserta', 'fields_help' => 'Terisi otomatis untuk tiap peserta. Centang yang diperlukan.',
        'fields' => ['name' => 'Nama peserta', 'role' => 'Peran', 'paper_title' => 'Judul abstrak', 'number' => 'Nomor sertifikat', 'issued_date' => 'Tanggal terbit'], 'name_required' => 'Nama peserta harus ada di sertifikat.',
        'signers_title' => 'Tanda tangan dan stempel', 'signers_help' => 'Klik untuk menaruhnya di sertifikat. Boleh lebih dari satu.', 'signature' => 'Tanda tangan', 'stamp' => 'Stempel', 'no_stamp' => 'Tanpa stempel', 'no_signers' => 'Belum ada tanda tangan.', 'add_signer' => 'Tambah penanda tangan lain',
        'pick_hint' => 'Klik nama, tanda tangan, atau stempel untuk mengaturnya.', 'font' => 'Jenis huruf', 'size' => 'Ukuran huruf', 'smaller' => 'Perkecil', 'bigger' => 'Perbesar', 'bold' => 'Tebal', 'italic' => 'Miring', 'align' => 'Rata teks', 'color' => 'Warna', 'center' => 'Tengahkan', 'stack' => 'Tukar depan/belakang', 'remove' => 'Lepas', 'drag_corner' => 'Tarik untuk mengubah ukuran',
        'paper' => 'Lembar sertifikat', 'sample' => 'Contoh untuk', 'samples' => ['presenter' => 'Presenter', 'listener' => 'Non-presenter'], 'preview_title' => 'Contoh sertifikat',
    ],
    'letters' => [
        'lead' => 'Geser tanda tangan dan stempel langsung di surat. Isi suratnya mengikuti template panitia.',
        'steps' => [
            ['description', 'Pilih dokumennya', 'LoA, surat penolakan, invoice, atau receipt di bagian atas.'],
            ['open_with', 'Klik lalu geser', 'Pindahkan tanda tangan atau stempel ke tempat yang pas.'],
            ['photo_size_select_large', 'Atur ukurannya', 'Tarik bulatan di sudut, atau tekan tombol plus dan minus.'],
            ['save', 'Tekan Simpan', 'Pakai "Samakan semua dokumen" agar tidak mengulang satu per satu.'],
        ],
        'signature' => 'Tanda tangan', 'stamp' => 'Stempel', 'shown' => 'Klik untuk memilih', 'hidden' => 'Disembunyikan', 'show' => 'Tampilkan', 'hide' => 'Sembunyikan', 'smaller' => 'Perkecil', 'bigger' => 'Perbesar',
        'place' => 'Letak blok tanda tangan', 'sides' => ['left' => 'Kiri', 'center' => 'Tengah', 'right' => 'Kanan'], 'gap' => 'Ruang untuk tanda tangan',
        'stamp_front' => 'Taruh stempel di depan', 'signature_front' => 'Taruh tanda tangan di depan', 'copy_all' => 'Samakan semua dokumen', 'copied' => 'Susunan ini dipakai di semua dokumen. Jangan lupa Simpan.', 'reset' => 'Kembalikan ke awal', 'change_images' => 'Ganti gambar tanda tangan',
        'paper' => 'Lembar surat', 'loading' => 'Menyiapkan surat…', 'failed' => 'Surat gagal ditampilkan. Muat ulang halaman ini.', 'show_sign' => 'Ke tanda tangan',
    ],
];
