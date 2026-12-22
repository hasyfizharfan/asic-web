<?php

/** Tabel peserta per peran (App\Services\ParticipantDirectory). */
return [
    'views' => [
        'treasurer' => ['title' => 'Semua peserta', 'lead' => 'Siapa yang sudah membayar, siapa yang belum, dan kapan batasnya.', 'search' => 'Cari nama, email, institusi, atau nomor invoice'],
        'reviewer' => ['title' => 'Semua abstrak', 'lead' => 'Status setiap abstrak. Identitas penulis disembunyikan.', 'search' => 'Cari judul, kata kunci, atau nomor'],
        'secretariat' => ['title' => 'Semua peserta', 'lead' => 'Kehadiran, presentasi, slide, dan sertifikat setiap peserta.', 'search' => 'Cari nama, email, institusi, atau judul'],
        'admin' => ['title' => 'Semua peserta', 'lead' => 'Seluruh pendaftar dari abstrak sampai sertifikat.', 'search' => 'Cari nama, email, institusi, atau judul'],
        'presentations' => ['title' => 'Slide presentasi', 'lead' => 'Presenter yang abstraknya diterima dan slide yang sudah dikirim.', 'search' => 'Cari nama, judul, atau institusi'],
    ],
    'columns' => [
        'person' => 'Peserta', 'contact' => 'Kontak', 'type' => 'Jenis', 'invoice' => 'Invoice', 'amount' => 'Tagihan', 'payment' => 'Pembayaran', 'due' => 'Batas bayar',
        'number' => 'No.', 'title' => 'Judul abstrak', 'scope' => 'Tema', 'method' => 'Metode', 'submitted' => 'Dikirim', 'abstract' => 'Abstrak', 'decided' => 'Diputuskan',
        'trip' => 'Field trip', 'reregistered' => 'Registrasi ulang', 'sessions' => 'Sesi dihadiri', 'presented' => 'Presentasi', 'slides' => 'Slide', 'certificate' => 'Sertifikat',
        'publication' => 'Publikasi', 'mode' => 'Kehadiran', 'file' => 'Berkas slide', 'uploaded' => 'Tanggal kirim',
    ],
    'filters' => [
        'payment' => 'Pembayaran', 'abstract' => 'Status abstrak', 'type' => 'Jenis peserta', 'mode' => 'Kehadiran', 'category' => 'Kategori', 'currency' => 'Mata uang', 'publication' => 'Publikasi',
        'scope' => 'Tema', 'method' => 'Metode', 'trip' => 'Field trip', 'presented' => 'Presentasi', 'certificate' => 'Sertifikat', 'uploaded' => 'Slide',
    ],
    'export' => ['main' => 'Registrasi utama', 'id' => 'No. Registrasi', 'name' => 'Nama', 'institution' => 'Institusi', 'country' => 'Negara', 'email' => 'Email', 'phone' => 'Telepon', 'type' => 'Jenis', 'mode' => 'Kehadiran', 'category' => 'Kategori', 'amount' => 'Tagihan', 'currency' => 'Mata uang'],
    'types' => ['Oral Presenter' => 'Presenter oral', 'Poster Presenter' => 'Presenter poster', 'Listener' => 'Non-presenter'],
    'trip' => ['1' => 'Ikut', '0' => 'Tidak ikut'], 'presented' => ['1' => 'Sudah', '0' => 'Belum'], 'certificate' => ['1' => 'Terbit', '0' => 'Belum'], 'uploaded' => ['1' => 'Sudah kirim', '0' => 'Belum kirim'], 'reregistered' => ['1' => 'Sudah', '0' => 'Belum'],
    'no_invoice' => 'Belum ada invoice', 'no_abstract' => 'Belum kirim', 'all' => 'Semua', 'filter' => 'Saring', 'reset' => 'Hapus saringan', 'event' => 'Edisi', 'open' => 'Buka',
    'sort' => 'Urutkan', 'sorts' => ['newest' => 'Terbaru', 'oldest' => 'Terlama', 'name' => 'Nama A–Z'], 'sort_title' => 'Judul A–Z',
    'export_excel' => 'Ekspor Excel', 'download' => 'Unduh slide', 'zip' => 'Unduh semua slide', 'zip_empty' => 'Belum ada slide yang cocok dengan saringan ini.',
    'loading' => 'Memuat data…', 'empty' => 'Tidak ada data yang cocok.', 'failed' => 'Data gagal dimuat.', 'count' => ':total data', 'count_people' => ':total data dari :people orang', 'prev' => 'Sebelumnya', 'next' => 'Berikutnya',
];
