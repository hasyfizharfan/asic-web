<?php

/** Papan desain dokumen (Admin): sertifikat dan letak tanda tangan di surat resmi. */
return [
    'title' => 'Desain dokumen', 'back' => 'Kembali', 'documents' => 'Pilih dokumen', 'tools' => 'Pilihan desain', 'settings' => 'Pengaturan bagian terpilih',
    'docs' => ['certificate' => 'Sertifikat', 'LOA' => 'LoA', 'Penolakan' => 'Surat penolakan', 'Invoice' => 'Invoice', 'Receipt' => 'Receipt'],
    'undo' => 'Urungkan', 'redo' => 'Ulangi', 'how' => 'Cara pakai', 'start' => 'Mulai', 'preview' => 'Lihat hasil', 'save' => 'Simpan', 'saving' => 'Menyimpan…', 'is_saved' => 'Tersimpan',
    'saved' => 'Desain tersimpan. Dokumen berikutnya memakai desain ini.', 'save_failed' => 'Desain belum tersimpan. Coba lagi.', 'zoom_in' => 'Perbesar tampilan', 'zoom_out' => 'Perkecil tampilan', 'zoom_fit' => 'Pas dengan layar',
    'certificate' => [
        'tabs' => ['designs' => 'Desain', 'text' => 'Teks', 'elements' => 'Elemen', 'uploads' => 'Unggah', 'background' => 'Latar', 'layers' => 'Susunan'],
        'steps' => [
            ['dashboard_customize', 'Pilih desain', 'Mulai dari salah satu desain yang tersedia.'],
            ['open_with', 'Klik lalu geser', 'Pindahkan nama, tanda tangan, stempel, atau apa pun. Tarik bulatan di sudut untuk mengubah ukuran.'],
            ['edit', 'Klik dua kali pada teks', 'Ganti kalimatnya langsung di lembar. Tulisan dalam [kurung] diisi otomatis untuk tiap peserta.'],
            ['save', 'Tekan Simpan', 'Sertifikat yang terbit setelah itu memakai desain Anda. Salah? Tekan Urungkan.'],
        ],
        'designs' => ['classic' => 'Klasik', 'modern' => 'Modern', 'fresh' => 'Segar', 'elegant' => 'Elegan', 'simple' => 'Sederhana'],
        'designs_title' => 'Pilih desain', 'designs_help' => 'Klik untuk memakai. Isinya tetap bisa diubah.',
        'text_title' => 'Tambah teks', 'add_heading' => 'Judul besar', 'add_subheading' => 'Subjudul', 'add_body' => 'Teks biasa', 'sample_text' => ['heading' => 'Judul baru', 'subheading' => 'Subjudul baru', 'body' => 'Tulis di sini'],
        'auto_title' => 'Terisi otomatis', 'auto_help' => 'Isinya berbeda untuk tiap peserta.',
        'tokens' => ['name' => 'Nama peserta', 'role' => 'Peran', 'paper_title' => 'Judul abstrak', 'number' => 'Nomor sertifikat', 'issued_date' => 'Tanggal terbit', 'event' => 'Nama acara', 'conference' => 'Nama konferensi', 'theme' => 'Tema', 'dates' => 'Tanggal acara', 'venue' => 'Tempat', 'city' => 'Kota', 'signer_name' => 'Nama Ketua', 'signer_title' => 'Jabatan Ketua'],
        'official' => 'Tanda tangan dan logo', 'sources' => ['signature' => 'Tanda tangan', 'stamp' => 'Stempel', 'logo' => 'Logo ASIC'], 'not_uploaded' => 'belum diunggah', 'official_help' => 'Gambarnya diganti di menu', 'official_link' => 'Tanda tangan digital',
        'shapes_title' => 'Bentuk', 'shapes' => ['rect' => 'Kotak', 'circle' => 'Lingkaran', 'line' => 'Garis'], 'kinds' => ['text' => 'Teks', 'image' => 'Gambar', 'shape' => 'Bentuk'],
        'uploads_title' => 'Gambar sendiri', 'add_image' => 'Pilih gambar', 'upload_help' => 'JPG atau PNG. Bisa juga ditarik langsung ke lembar.', 'uploading' => 'Mengunggah…', 'upload_failed' => 'Gambar gagal diunggah.', 'drop' => 'Lepaskan gambar di sini',
        'background' => 'Latar belakang', 'background_image' => 'Pakai gambar latar', 'background_remove' => 'Hapus gambar latar', 'other_color' => 'Warna lain', 'frame' => 'Bingkai', 'frames' => ['none' => 'Tanpa', 'line' => 'Tipis', 'double' => 'Ganda'], 'frame_color' => 'Warna bingkai', 'inset' => 'Jarak dari tepi',
        'layers_title' => 'Semua bagian', 'layers_help' => 'Yang di atas tampil paling depan. Ikon mata menyembunyikan bagian.', 'hide' => 'Sembunyikan', 'show' => 'Tampilkan',
        'pick_hint' => 'Klik bagian mana pun di lembar untuk mengubahnya.', 'edit_text' => 'Ubah teks', 'font' => 'Jenis huruf', 'size' => 'Ukuran huruf', 'smaller' => 'Perkecil huruf', 'bigger' => 'Perbesar huruf', 'bold' => 'Tebal', 'italic' => 'Miring', 'align' => 'Rata teks', 'color' => 'Warna', 'center' => 'Tengahkan', 'front' => 'Maju ke depan', 'back' => 'Mundur ke belakang', 'opacity' => 'Transparansi', 'spacing' => 'Jarak huruf', 'duplicate' => 'Gandakan', 'delete' => 'Hapus', 'drag_corner' => 'Tarik untuk mengubah ukuran',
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
