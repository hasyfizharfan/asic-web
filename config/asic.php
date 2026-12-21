<?php

return [
    // Kata kunci tautan Google Maps di beranda. Kosong = memakai lokasi event.
    'venue_map_query' => env('ASIC_VENUE_MAP_QUERY', 'Hotel Santika Premiere Padang'),

    // Password akun admin awal; wajib diisi eksplisit sebelum AdminUserSeeder dijalankan.
    'admin_default_password' => env('ADMIN_DEFAULT_PASSWORD'),

    // Lama jatuh tempo invoice (hari) sejak terbit — PRD §6: 1 minggu.
    'invoice_due_days' => 7,

    // Batas perpanjangan jatuh tempo invoice bertarif reguler (kesepakatan mitra: 1–2 kali; K-05 docs/KEPUTUSAN.md).
    'max_invoice_extensions' => (int) env('ASIC_MAX_INVOICE_EXTENSIONS', 2),

    // Aktif karena respons API reviewer menyamarkan seluruh identitas penulis.
    'blind_review_active' => true,

    // Path/URL gambar QR pembayaran statis dari panitia (KF-23). Diisi lewat .env.
    'payment_qr_info' => env('ASIC_PAYMENT_QR_INFO'),

    // Disk privat penyimpanan dokumen terbit (LOA, penolakan, invoice, receipt).
    'documents_disk' => env('ASIC_DOCUMENTS_DISK', 'local'),

    // Edisi seminar, dipakai di nomor surat: 001/CP/4th ASIC/2027.
    'edition' => env('ASIC_EDITION', '4th'),

    // Kode scope abstrak untuk nomor surat (format template panitia).
    'scope_codes' => [
        'CP' => 'Crop Production',
        'PB' => 'Plant Breeding',
        'PP' => 'Plant Protection and Food Safety',
        'SM' => 'Soil Management',
        'SE' => 'Socio-Economic of Agriculture',
        'OT' => 'Other Topics related to Agriculture',
    ],

    // Kop surat. Data kontak/rekening/nama penanda tangan sengaja lewat .env
    // agar data pribadi panitia tidak masuk repositori publik.
    // Email panitia penerima permintaan sponsorship/exhibition (opsional; kosong = tanpa email).
    'contact_email' => env('ASIC_CONTACT_EMAIL'),

    // Dokumentasi API (/api/documentation, /docs) disembunyikan di production kecuali diaktifkan.
    'public_api_docs' => (bool) env('ASIC_PUBLIC_API_DOCS', false),

    // Notifikasi status juga dikirim ke email peserta (butuh MAIL_* di .env; MAIL_MAILER=log = hanya dicatat).
    'notify_email' => (bool) env('ASIC_NOTIFY_EMAIL', true),
    // Peserta yang mendaftar sendiri wajib mengklik tautan verifikasi di email sebelum bisa masuk.
    'require_email_verification' => (bool) env('ASIC_REQUIRE_EMAIL_VERIFICATION', true),
    // Jangan kirim email ke domain uji (.test/.example/.invalid), mis. peserta contoh @demo.asic.test.
    'skip_reserved_email_domains' => (bool) env('ASIC_SKIP_RESERVED_EMAIL_DOMAINS', true),
    'event_short_name' => env('ASIC_EVENT_SHORT_NAME', '4th ASIC 2027'),

    'letterhead' => [
        'title' => env('ASIC_LETTERHEAD_TITLE', '4th AGRIFOOD SYSTEM INTERNATIONAL CONFERENCE (ASIC 2027)'),
        'subtitle' => env('ASIC_LETTERHEAD_SUBTITLE', 'FACULTY OF AGRICULTURE, UNIVERSITAS ANDALAS'),
        'address' => env('ASIC_LETTERHEAD_ADDRESS', 'Faculty of Agriculture, Limau Manis, Padang, West Sumatra, Indonesia 25163'),
        'contact' => env('ASIC_LETTERHEAD_CONTACT'),
        // Path gambar logo di disk "public" (opsional), mis. "logos/unand.png".
        'logo_left' => env('ASIC_LOGO_LEFT'),
        'logo_right' => env('ASIC_LOGO_RIGHT'),
    ],
    'city' => env('ASIC_DOCUMENT_CITY', 'Padang'),

    // Jumlah pembicara yang direncanakan (TOR). Bila yang tampil masih kurang, beranda menulis "menyusul".
    'planned_speakers' => (int) env('ASIC_PLANNED_SPEAKERS', 12),

    // ASIC sebelumnya (flyer dan dokumentasi panitia). Tautan publikasinya diisi di Konten > Publikasi ASIC sebelumnya.
    'editions' => [
        ['name' => '3rd ASIC 2024', 'start' => '2024-09-05', 'end' => '2024-09-06', 'place' => 'Santika Premiere Hotel, Padang', 'theme' => 'Cultivating Resilience: Harnessing the Power of Regenerative Agriculture for a Sustainable Future', 'photo' => '2024.jpg'],
        ['name' => '2nd ASIC 2022', 'start' => '2022-11-08', 'end' => '2022-11-09', 'place' => 'Online', 'theme' => 'Research Advancement and Innovations in Agroecology and Smart Agrifood System', 'photo' => '2022.jpg'],
        ['name' => '1st ASIC 2018', 'start' => '2018-09-04', 'end' => '2018-09-06', 'place' => 'Kyriad Hotel Bumi Minang, Padang', 'theme' => 'Agrifood System towards Agriculture 4.0 and Delivery of Sustainable Development Goals (SDGs)', 'photo' => '2018.jpg'],
    ],

    // Penanda tangan: LoA & surat penolakan oleh Ketua (peran Admin),
    // invoice & receipt oleh Bendahara. Gambar ttd/stempel diambil dari modul Tanda Tangan Digital.
    'signers' => [
        'chair' => ['name' => env('ASIC_CHAIR_NAME', 'Dr. My Syahrawati, S.P., M.Si.'), 'title' => 'Chair Person'],
        'treasurer' => ['name' => env('ASIC_TREASURER_NAME', 'Dr. Nurwanita Ekasari Putri, S.P., M.Si.'), 'title' => 'Treasurer'],
    ],

    // Informasi pembayaran yang dicetak di LoA dan invoice. Kosong = baris tidak ditampilkan.
    'payment' => [
        'bank_name' => env('ASIC_BANK_NAME'),
        'account_name' => env('ASIC_BANK_ACCOUNT_NAME'),
        'account_no' => env('ASIC_BANK_ACCOUNT_NO'),
        'swift_code' => env('ASIC_BANK_SWIFT'),
        'branch' => env('ASIC_BANK_BRANCH'),
        'international_note' => env('ASIC_PAYMENT_INTERNATIONAL_NOTE', 'International participants can transfer using PayPal/Wise/Flip.'),
    ],

    // KF-27: syarat sertifikat (lihat App\Services\CertificateEligibility).
    'certificate' => [
        'min_attendance_sessions' => (int) env('ASIC_CERT_MIN_SESSIONS', 1),
        'require_event_ended' => (bool) env('ASIC_CERT_REQUIRE_EVENT_ENDED', false),
    ],
];
