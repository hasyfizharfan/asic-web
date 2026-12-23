<?php

namespace App\Support;

/**
 * Isi halaman informasi publik (dipasang oleh `asic:info-content`, lalu bisa diubah panitia di menu Konten).
 * Sumber: proposal dan TOR 4th ASIC 2027 (Des 2026), Preparation Guide for Presenter, flyer ASIC 2018/2022/2024,
 * dan aturan yang berjalan di sistem (docs/KEPUTUSAN.md).
 */
class InfoContent
{
    /** [section, judul id, judul en, isi id, isi en, tautan] */
    public const BLOCKS = [
        ['guide_detail', 'Menyiapkan slide', 'Preparing your slides',
            "Buat slide yang ringkas dan mudah dibaca, maksimal 10 slide:\n1. Sampul: judul, nama penulis, dan afiliasi\n2. Pendahuluan singkat\n3. Metode\n4. Hasil\n5. Kesimpulan\n6. Ucapan terima kasih",
            "Keep the slides concise and easy to read, with 10 slides at most:\n1. Cover: title, authors and affiliations\n2. Brief introduction\n3. Methods\n4. Results\n5. Conclusions\n6. Acknowledgment", null],
        ['guide_detail', 'Presentasi daring', 'Presenting online',
            "- Masuk ke ruang Zoom sesuai jadwal dan pakai latar belakang dari panitia.\n- Ubah nama Zoom Anda dengan format yang sama seperti nama berkas.\n- Pastikan internet stabil, ruangan tenang, dan pencahayaan cukup.\n- Presentasi yang melewati waktu akan dihentikan moderator.",
            "- Join the Zoom room on schedule and use the background provided by the committee.\n- Rename yourself on Zoom using the same format as the file name.\n- Make sure your connection is stable and that you are in a quiet, well-lit place.\n- The moderator will stop presentations that run over time.", null],
        ['guide_detail', 'Penilaian dan penghargaan', 'Judging and awards',
            "Moderator dan tim juri menilai setiap presentasi. Pada penutupan, panitia mengumumkan:\n- 6 presenter oral luring terbaik\n- 6 presenter oral daring terbaik\n- 1 presenter poster terbaik\n- 3 presenter mahasiswa terbaik",
            "Moderators and a panel of judges assess every presentation. At the closing ceremony the committee announces:\n- 6 best onsite oral presenters\n- 6 best online oral presenters\n- 1 best poster presenter\n- 3 best student presenters", null],
        ['guide_detail', 'Sertifikat presenter', 'Presenter certificate',
            'Sertifikat presenter diberikan kepada presenter yang tampil sesuai jadwal dan tercatat di daftar hadir. Setiap nomor ID abstrak mendapat satu sertifikat, atas nama penulis yang mempresentasikan.',
            'Presenter certificates are given to presenters who present as scheduled and are recorded in the attendance list. Each abstract ID receives one certificate, issued to the author who presents.', null],
        ['pickup', 'Dari bandara ke hotel', 'From the airport to the hotel',
            "Bandara terdekat adalah Bandara Internasional Minangkabau (PDG), sekitar 23 km dari hotel.\n- Taksi atau transportasi daring langsung ke hotel.\n- Kereta bandara Minangkabau Ekspres ke Stasiun Padang, lalu dilanjutkan dengan kendaraan ke hotel. Periksa jadwal terbaru sebelum berangkat.",
            "The nearest airport is Minangkabau International Airport (PDG), about 23 km from the hotel.\n- Taxi or ride-hailing directly to the hotel.\n- The Minangkabau Ekspres airport train to Padang Station, then a short ride to the hotel. Check the current timetable before you travel.", null],
        ['accommodation', 'Menginap di lokasi acara', 'Staying at the venue',
            "Menginap di Hotel Santika Premiere Padang paling praktis karena seluruh sesi luring berlangsung di hotel ini. Pesan kamar langsung ke hotel atau lewat situs pemesanan.\n\nBila ada harga khusus peserta, panitia akan mengumumkannya di halaman ini.",
            "Hotel Santika Premiere Padang is the most convenient choice, because every onsite session takes place there. Book your room directly with the hotel or through a booking site.\n\nIf a special rate for participants becomes available, the committee will announce it on this page.", 'https://www.mysantika.com/indonesia/padang/hotel-santika-premiere-padang'],
        ['visa', 'Visa', 'Visa',
            "Peserta dari luar Indonesia perlu memeriksa persyaratan visa sesuai kewarganegaraannya di situs resmi Imigrasi Indonesia. Ajukan permohonan jauh hari sebelum keberangkatan.\n- Paspor berlaku minimal 6 bulan saat tiba di Indonesia.\n- Letter of Acceptance (LoA) dapat diunduh dari akun Anda setelah abstrak diterima atau registrasi non-presenter selesai.\n- Bila membutuhkan surat pendukung lain, hubungi sekretariat sebelum mengajukan visa.",
            "Participants from outside Indonesia should check the visa requirements for their nationality on the official Indonesian Immigration website, and apply well before travelling.\n- Your passport should be valid for at least 6 months on arrival in Indonesia.\n- You can download your Letter of Acceptance (LoA) from your account once your abstract is accepted or your non-presenter registration is complete.\n- If you need another supporting letter, contact the secretariat before you apply.", 'https://evisa.imigrasi.go.id'],
        ['travel', 'Yang perlu diketahui', 'Good to know',
            "- Bandara tujuan: Bandara Internasional Minangkabau, Padang (PDG).\n- Zona waktu: Waktu Indonesia Barat (WIB, UTC+7). Seluruh jadwal konferensi memakai WIB.\n- Mata uang: rupiah (IDR).\n- Bahasa konferensi: Inggris.",
            "- Destination airport: Minangkabau International Airport, Padang (PDG).\n- Time zone: Western Indonesia Time (WIB, UTC+7). All conference times are in WIB.\n- Currency: Indonesian rupiah (IDR).\n- Conference language: English.", null],
        ['sponsorship_intro', 'Mengapa mendukung ASIC', 'Why support ASIC',
            'ASIC mempertemukan dosen, peneliti, pembuat kebijakan, praktisi, wirausaha, petani, mahasiswa, dan industri pertanian dari dalam dan luar negeri. Edisi keempat berlangsung hybrid selama dua hari dan ditargetkan diikuti sekitar 300 peserta.',
            'ASIC brings together lecturers, researchers, policymakers, practitioners, entrepreneurs, farmers, students and the agricultural industry from Indonesia and abroad. The fourth edition runs for two days in a hybrid format and is expected to welcome around 300 participants.', null],
        ['exhibition_intro', 'Pameran', 'Exhibition',
            'Pameran berlangsung bersama sesi poster pada hari kedua, 4 Agustus 2027 pukul 11.35–12.30 WIB, di Hotel Santika Premiere Padang. Produk, teknologi, dan layanan pertanian dapat ditampilkan langsung kepada peserta.',
            'The exhibition runs alongside the poster session on day two, 4 August 2027, 11:35–12:30 WIB, at Hotel Santika Premiere Padang. Show your agricultural products, technology and services directly to participants.', null],
    ];

    /** Dipasang juga oleh migrasi 2026_12_23_100003 ke situs yang isinya sudah terpasang. */
    public const FAQ_THREE_PAPERS = ['Abstrak', 'Berapa abstrak yang boleh saya kirim?', 'How many abstracts can I submit?',
        'Sampai tiga. Setiap abstrak yang diterima mendapat LoA dan invoice sendiri. Abstrak pertama yang diterima dibayar penuh, sedangkan berikutnya mendapat diskon 50% dari biaya registrasi. Biaya publikasi tetap penuh. Abstrak yang ditolak tidak dihitung.',
        'Up to three. Each accepted abstract gets its own LoA and invoice. The first one accepted is paid in full, and each one after that gets 50% off the registration fee. The publication fee stays the same. Rejected abstracts do not count towards the limit.'];

    /** [kategori, pertanyaan id, en, jawaban id, en]; empat pertama tampil di beranda. */
    public const FAQS = [
        ['Umum', 'Apakah boleh hadir secara daring?', 'Can I attend online?',
            'Boleh, untuk presenter oral dan non-presenter. Presenter oral daring membayar tarif tetap, sedangkan non-presenter daring gratis. Presentasi poster hanya untuk peserta luring.', 'Yes, as an oral presenter or non-presenter. Online oral presenters pay a flat rate, and online non-presenters attend free of charge. Poster presentations are onsite only.'],
        ['Pembayaran', 'Berapa batas waktu pembayaran?', 'What is the payment deadline?',
            'Tujuh hari sejak invoice terbit. Tanggal pastinya tertulis di invoice Anda. Tarif early bird hangus bila lewat batas.', 'Seven days from the date your invoice is issued. The exact date is stated on the invoice. The early bird rate lapses after that date.'],
        ['Kehadiran', 'Bagaimana syarat sertifikat?', 'What are the certificate requirements?',
            'Presenter wajib presentasi sesuai jadwal dan mengisi daftar hadir. Non-presenter wajib mengisi daftar hadir minimal satu sesi. Sertifikat terbit serentak setelah acara dan dikirim ke email.', 'Presenters must present as scheduled and record their attendance. Non-presenters must record their attendance in at least one session. All certificates are released together after the conference and sent by email.'],
        ['Presentasi', 'Apakah ada penghargaan untuk presenter?', 'Are there awards for presenters?',
            'Ada, untuk 6 presenter oral luring, 6 presenter oral daring, 1 poster, dan 3 presenter mahasiswa terbaik.', 'Yes: the 6 best onsite oral presenters, 6 best online oral presenters, 1 best poster and 3 best student presenters.'],
        ['Umum', 'Siapa yang boleh mengikuti ASIC 2027?', 'Who can take part in ASIC 2027?',
            'Dosen, peneliti, mahasiswa, praktisi, pembuat kebijakan, petani, dan pelaku industri dari dalam dan luar negeri, baik sebagai presenter maupun non-presenter.', 'Lecturers, researchers, students, practitioners, policymakers, farmers and industry from Indonesia and abroad, as presenters or non-presenters.'],
        ['Umum', 'Bagaimana cara mendaftar?', 'How do I register?',
            "1. Buat akun dan isi formulir pendaftaran.\n2. Masukkan kode 6 angka yang dikirim ke email Anda.\n3. Presenter mengirim abstrak. Non-presenter langsung menerima LoA dan invoice.\n4. Bayar sesuai invoice, lalu unggah bukti pembayaran.", "1. Create an account and complete the registration form.\n2. Enter the 6-digit code sent to your email.\n3. Presenters submit an abstract. Non-presenters receive their LoA and invoice straight away.\n4. Pay the invoice and upload your proof of payment."],
        ['Umum', 'Kode verifikasi tidak masuk ke email saya. Apa yang harus dilakukan?', 'I have not received the verification code. What should I do?',
            'Periksa folder Spam atau Promosi lebih dulu. Kode berlaku 30 menit dan bisa dikirim ulang dari halaman verifikasi. Bila tetap tidak masuk, hubungi panitia.', 'Check your Spam or Promotions folder first. The code is valid for 30 minutes and you can request a new one on the verification page. If it still does not arrive, contact the committee.'],
        self::FAQ_THREE_PAPERS,
        ['Abstrak', 'Apa ketentuan penulisan abstrak?', 'What are the abstract requirements?',
            "- Bahasa Inggris, satu paragraf, maksimal 250 kata\n- Maksimal 5 kata kunci\n- Memuat latar belakang, tujuan, metode, hasil, dan kesimpulan\n- Berkas Word (DOCX atau DOC), maksimal 10 MB\n\nGunakan template abstrak di halaman Unduhan.", "- Written in English, one paragraph, 250 words at most\n- 5 keywords at most\n- Covers background, aims, methods, results and conclusion\n- Word file (DOCX or DOC), 10 MB at most\n\nUse the abstract template on the Downloads page."],
        ['Abstrak', 'Topik apa saja yang diterima?', 'Which topics are accepted?',
            "- Crop Production\n- Plant Breeding\n- Plant Protection and Food Safety\n- Soil Management\n- Socio-Economic of Agriculture\n- Other Topics related to Agriculture", "- Crop Production\n- Plant Breeding\n- Plant Protection and Food Safety\n- Soil Management\n- Socio-Economic of Agriculture\n- Other Topics related to Agriculture"],
        ['Abstrak', 'Apakah abstrak bisa diperbaiki setelah dikirim?', 'Can I change my abstract after submitting it?',
            'Bisa selama Tim Abstrak belum memutuskan. Bila Tim Abstrak meminta revisi, Anda dapat mengirim perbaikan sampai batas waktu yang tertera di akun Anda.', 'Yes, as long as the Abstract Team has not made a decision. If they ask for a revision, you can resubmit until the deadline shown in your account.'],
        ['Abstrak', 'Mengapa abstrak bisa ditolak?', 'Why might an abstract be rejected?',
            'Umumnya karena tidak sesuai dengan topik konferensi atau terdapat kesalahan metodologi. Alasannya dikirim ke email dan akun Anda.', 'Usually because it does not fit the conference topics or has methodological errors. The reason is sent to your email and shown in your account.'],
        ['Pembayaran', 'Apa saja cara pembayarannya?', 'How can I pay?',
            "- Transfer bank ke rekening panitia\n- PayPal, untuk tagihan dalam USD\n- Wise atau Flip, ke rekening panitia\n\nBiaya transfer dan selisih kurs ditanggung peserta. Rekening tujuan hanya yang tertera di invoice dan halaman pembayaran akun Anda.", "- Bank transfer to the committee's account\n- PayPal, for invoices in USD\n- Wise or Flip, to the committee's account\n\nTransfer fees and exchange differences are borne by the participant. Only use the account details shown on your invoice and on the payment page in your account."],
        ['Pembayaran', 'Bagaimana bila saya terlambat membayar?', 'What if I miss the payment deadline?',
            'Tagihan early bird yang lewat batas otomatis berpindah ke tarif reguler dengan batas bayar baru. Untuk tarif reguler, mintalah perpanjangan ke Bendahara. Registrasi dapat dibatalkan bila tetap tidak dibayar.', 'An overdue early bird invoice moves automatically to the regular rate with a new due date. For the regular rate, ask the Treasurer for an extension. Registrations that remain unpaid may be cancelled.'],
        ['Pembayaran', 'Apakah biaya bisa dikembalikan?', 'Are fees refundable?',
            'Biaya seminar tidak dapat dikembalikan, termasuk bila Anda batal hadir. Biaya publikasi dapat diajukan pengembaliannya dan diproses manual oleh Bendahara.', 'Conference fees are non-refundable, even if you are unable to attend. A refund of the publication fee can be requested and is handled manually by the Treasurer.'],
        ['Presentasi', 'Berapa lama waktu presentasi?', 'How long is each presentation?',
            'Presentasi oral 7 menit, dilanjutkan 3 menit diskusi. Presenter poster berdiri di dekat posternya selama penilaian.', 'Oral presentations last 7 minutes, followed by 3 minutes of discussion. Poster presenters stand by their poster during judging.'],
        ['Presentasi', 'Kapan batas mengirim slide?', 'When are slides due?',
            '3 Agustus 2027. Slide diunggah lewat menu Presentasi di akun Anda (PPT atau PPTX, maksimal 25 MB). Presenter poster tidak perlu mengunggah berkas, cukup membawa X-banner sendiri.', '3 August 2027. Upload your slides through the Presentation menu in your account (PPT or PPTX, 25 MB at most). Poster presenters do not upload anything; just bring your own X-banner.'],
        ['Kehadiran', 'Bagaimana cara mengisi daftar hadir?', 'How do I record my attendance?',
            'Peserta luring menunjukkan QR pribadi di meja registrasi ulang. Pada setiap sesi, peserta luring dan daring memindai QR sesi yang ditampilkan panitia dari menu QR Kehadiran.', 'Onsite participants show their personal QR code at the re-registration desk. In each session, onsite and online participants scan the session QR code displayed by the committee from the Attendance QR menu.'],
        ['Kehadiran', 'Di mana saya mengunduh LoA, receipt, dan sertifikat?', 'Where can I download my LoA, receipt and certificate?',
            'Semua dokumen tersedia di akun Anda, di menu Dokumen dan Sertifikat. LoA, invoice, dan receipt juga dikirim ke email.', 'All documents are available in your account under Documents and Certificate. The LoA, invoice and receipt are also sent by email.'],
        ['Publikasi', 'Di mana makalah diterbitkan?', 'Where will papers be published?',
            "- IOP Conference Series: Earth and Environmental Science\n- Jurnal Proteksi Tanaman (JPT)\n- JERAMI Indonesian Journal of Crop Science\n- JOSETA: Journal of Socio Economics on Tropical Agriculture\n\nSemua makalah ditulis dalam bahasa Inggris.", "- IOP Conference Series: Earth and Environmental Science\n- Jurnal Proteksi Tanaman (JPT)\n- JERAMI Indonesian Journal of Crop Science\n- JOSETA: Journal of Socio Economics on Tropical Agriculture\n\nAll papers are written in English."],
        ['Publikasi', 'Kapan makalah lengkap dikirim?', 'When do I submit the full paper?',
            '4–11 Agustus 2027, setelah Anda presentasi dan membayar biaya publikasi. Makalah dikirim di luar website ini lewat tautan yang akan muncul di akun Anda. Gunakan template artikel di halaman Unduhan.', '4–11 August 2027, after you have presented and paid the publication fee. Papers are submitted outside this website, through a link that will appear in your account. Use the full paper template on the Downloads page.'],
        ['Publikasi', 'Apakah semua makalah pasti terbit?', 'Is publication guaranteed?',
            'Tidak. Setiap makalah melewati pemeriksaan awal dan penelaahan double blind oleh minimal dua penelaah. Keputusan akhir mengikuti hasil telaah dan pemeriksaan penerbit.', 'No. Every paper goes through an initial check and double-blind review by at least two reviewers. The final decision depends on the review and on the publisher\'s checks.'],
    ];

    /** [jenis, judul id, judul en, isi id, isi en] */
    public const LEGAL = [
        ['terms', 'Syarat dan Ketentuan Peserta', 'Participant Terms and Conditions', <<<'ID'
Syarat ini berlaku bagi semua peserta 4th Agrifood System International Conference (4th ASIC 2027) yang diselenggarakan Fakultas Pertanian, Universitas Andalas. Dengan membuat akun, Anda menyetujui syarat ini.

## Akun dan pendaftaran
- Isi data diri dengan benar. Nama dan gelar yang Anda tulis dipakai pada LoA, receipt, dan sertifikat.
- Satu akun dipakai oleh satu orang. Jaga kerahasiaan kata sandi Anda.
- Email harus diverifikasi sebelum akun dapat digunakan.

## Abstrak
- Abstrak harus karya asli penulis, ditulis dalam bahasa Inggris, dan sesuai salah satu topik konferensi.
- Tim Abstrak menilai setiap abstrak dan dapat menerima, meminta revisi, atau menolaknya disertai alasan.
- Abstrak yang sudah diterima tidak dapat diganti lewat sistem.

## Biaya dan pembayaran
- Invoice terbit setelah abstrak diterima. Untuk non-presenter, invoice terbit setelah registrasi.
- Pembayaran dilakukan paling lambat 7 hari sejak invoice terbit, hanya ke rekening yang tertera di invoice.
- Tarif early bird hangus bila lewat batas bayar, dan tagihan berpindah ke tarif reguler.
- Batas bayar tarif reguler dapat diperpanjang atas permintaan, paling banyak dua kali. Setelah itu registrasi dibatalkan.
- Biaya transfer dan selisih kurs ditanggung peserta. Pembayaran sah setelah diverifikasi Bendahara.

## Pembatalan dan pengembalian dana
- Biaya seminar tidak dapat dikembalikan, termasuk bila peserta batal hadir.
- Pengembalian biaya publikasi dapat diajukan dan diproses manual oleh Bendahara.

## Presentasi, kehadiran, dan sertifikat
- Presenter wajib tampil sesuai jadwal dan mengumpulkan bahan presentasi paling lambat 3 Agustus 2027.
- Sertifikat presenter diberikan kepada presenter yang tampil sesuai jadwal dan tercatat di daftar hadir.
- Sertifikat peserta diberikan kepada peserta yang mengikuti acara secara penuh sesuai daftar hadir.

## Publikasi
- Makalah lengkap diproses setelah presenter tampil dan membayar biaya publikasi.
- Pembayaran biaya publikasi tidak menjamin makalah diterbitkan. Keputusan mengikuti hasil telaah dan kebijakan penerbit.
- Semua makalah tunduk pada Etika Publikasi ASIC 2027.

## Perubahan acara dan ketentuan
Jadwal yang diumumkan bersifat sementara dan dapat berubah. Perubahan jadwal maupun ketentuan ini diumumkan di situs ini beserta versi dan tanggal berlakunya.

## Kontak
Pertanyaan tentang ketentuan ini dapat dikirim ke asic@agr.unand.ac.id.
ID, <<<'EN'
These terms apply to every participant of the 4th Agrifood System International Conference (4th ASIC 2027), organized by the Faculty of Agriculture, Universitas Andalas. By creating an account, you agree to them.

## Account and registration
- Provide accurate personal details. The name and titles you enter appear on your LoA, receipt and certificate.
- One account is for one person. Keep your password confidential.
- Your email address must be verified before you can use the account.

## Abstracts
- Abstracts must be the authors' original work, written in English, and fit one of the conference topics.
- The Abstract Team assesses every abstract and may accept it, request a revision, or reject it with a stated reason.
- An accepted abstract can no longer be replaced through the system.

## Fees and payment
- An invoice is issued once your abstract is accepted. Non-presenters receive it after registering.
- Payment is due within 7 days of the invoice date, and only to the account stated on the invoice.
- The early bird rate lapses after the due date, and the invoice moves to the regular rate.
- The due date of a regular invoice can be extended on request, at most twice. After that the registration is cancelled.
- Transfer fees and exchange differences are borne by the participant. A payment is valid once verified by the Treasurer.

## Cancellation and refunds
- Conference fees are non-refundable, including when a participant is unable to attend.
- A refund of the publication fee can be requested and is handled manually by the Treasurer.

## Presentation, attendance and certificates
- Presenters must present as scheduled and submit their presentation materials by 3 August 2027.
- Presenter certificates are given to presenters who present as scheduled and appear in the attendance list.
- Participant certificates are given to participants who attend the full event according to the attendance list.

## Publication
- Full papers are processed after the presenter has presented and paid the publication fee.
- Paying the publication fee does not guarantee publication. The decision follows the review results and the publisher's policy.
- All papers are subject to the ASIC 2027 Publication Ethics.

## Changes to the event and to these terms
The published schedule is tentative and may change. Changes to the schedule or to these terms are announced on this website, together with the version and effective date.

## Contact
Questions about these terms can be sent to asic@agr.unand.ac.id.
EN],
        ['privacy', 'Kebijakan Privasi', 'Privacy Policy', <<<'ID'
Kebijakan ini menjelaskan data pribadi apa yang dikumpulkan panitia 4th ASIC 2027, untuk apa data itu dipakai, dan apa hak Anda.

## Data yang dikumpulkan
- Identitas dan kontak: nama, gelar, email, nomor telepon, institusi, dan negara.
- Data keikutsertaan: jenis peserta, cara hadir, abstrak, makalah, dan bahan presentasi.
- Data pembayaran: tagihan, cara bayar, dan bukti pembayaran. Situs ini tidak meminta nomor kartu Anda.
- Data kehadiran: waktu registrasi ulang dan kehadiran di setiap sesi.
- Data teknis: cookie untuk menjaga sesi masuk dan pilihan bahasa, serta alamat IP yang disamarkan saat Anda menyetujui ketentuan.

## Tujuan penggunaan
- Memproses pendaftaran, seleksi abstrak, dan pembayaran.
- Menerbitkan LoA, invoice, receipt, dan sertifikat.
- Mengirim pemberitahuan tentang status Anda dan informasi acara.
- Menyusun rekap dan laporan kegiatan.

## Siapa yang dapat melihat data
- Panitia hanya melihat data sesuai tugasnya. Tim Abstrak menilai abstrak tanpa melihat identitas penulis.
- Makalah yang masuk proses publikasi diteruskan kepada penelaah dan penerbit.
- Pengiriman email dan penyimpanan situs memakai penyedia layanan teknis.
- Data Anda tidak dijual kepada siapa pun.

## Penyimpanan dan keamanan
- Kata sandi disimpan dalam bentuk terenkripsi satu arah dan tidak dapat dibaca panitia.
- Berkas abstrak, bukti pembayaran, dan dokumen hanya dapat dibuka oleh pemiliknya dan panitia yang berwenang.
- Data disimpan selama diperlukan untuk penyelenggaraan, pelaporan, dan pengecekan keabsahan dokumen.

## Hak Anda
Sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi, Anda dapat meminta akses, perbaikan, atau penghapusan data pribadi Anda. Sebagian data dapat tetap disimpan bila diwajibkan untuk pelaporan keuangan atau pembuktian dokumen.

## Layanan pihak ketiga
Peta di halaman lokasi dan sebagian huruf di situs ini dimuat dari Google, sehingga alamat IP Anda diterima oleh Google sesuai kebijakan privasinya.

## Kontak
Kirim permintaan tentang data pribadi Anda ke asic@agr.unand.ac.id dari alamat email yang terdaftar.
ID, <<<'EN'
This policy explains which personal data the 4th ASIC 2027 committee collects, what it is used for, and what your rights are.

## Data we collect
- Identity and contact: name, titles, email, phone number, institution and country.
- Participation: participant type, attendance mode, abstract, paper and presentation materials.
- Payment: invoice, payment method and proof of payment. This website never asks for your card number.
- Attendance: re-registration time and attendance in each session.
- Technical data: cookies that keep you signed in and remember your language, and an anonymized IP address when you accept the terms.

## How we use it
- To process registrations, abstract selection and payments.
- To issue the LoA, invoice, receipt and certificate.
- To notify you about your status and the event.
- To compile summaries and activity reports.

## Who can see your data
- Committee members only see the data their role requires. The Abstract Team assesses abstracts without seeing the authors' identity.
- Papers that enter the publication process are passed on to reviewers and the publisher.
- Technical service providers are used to send email and host this website.
- Your data is never sold.

## Storage and security
- Passwords are stored as one-way hashes that the committee cannot read.
- Abstracts, proofs of payment and documents can only be opened by their owner and authorized committee members.
- Data is kept for as long as it is needed to run the event, report on it and verify issued documents.

## Your rights
Under Indonesia's Law Number 27 of 2022 on Personal Data Protection, you may request access to, correction of, or deletion of your personal data. Some records may be retained where required for financial reporting or document verification.

## Third-party services
The map on the venue page and some fonts on this website are loaded from Google, which receives your IP address under its own privacy policy.

## Contact
Send requests about your personal data to asic@agr.unand.ac.id from your registered email address.
EN],
        ['ethics', 'Etika Publikasi', 'Publication Ethics', <<<'ID'
Pedoman ini berlaku bagi penulis, penelaah, dan editor makalah 4th ASIC 2027. Untuk makalah yang diterbitkan di IOP Conference Series atau jurnal mitra, kebijakan penerbit juga berlaku.

## Keaslian karya
- Makalah harus karya asli dan belum pernah diterbitkan.
- Makalah tidak boleh dikirim ke penerbit atau konferensi lain pada saat yang sama.
- Plagiarisme, termasuk mengulang karya sendiri tanpa rujukan, tidak dapat diterima. Indeks kemiripan setiap makalah diperiksa.

## Kepengarangan
- Penulis adalah orang yang memberi kontribusi ilmiah nyata pada penelitian.
- Semua penulis menyetujui versi akhir dan urutan nama sebelum makalah dikirim.
- Pihak lain yang membantu disebutkan di ucapan terima kasih.

## Data dan metode
- Data tidak boleh dibuat-buat, dimanipulasi, atau dipilih untuk menyesatkan pembaca.
- Metode ditulis cukup jelas agar penelitian dapat diulang.
- Sumber dana dan konflik kepentingan harus diungkapkan.

## Penggunaan AI
Penulis bertanggung jawab penuh atas seluruh isi makalah, termasuk bagian yang dibantu alat AI. Penggunaan AI yang berpengaruh pada isi atau penelitian harus diungkapkan sesuai kebijakan penerbit. Untuk makalah IOP, lihat https://publishingsupport.iopscience.iop.org/questions/generative-ai-tools/

## Proses telaah
1. Pemeriksaan awal: kesesuaian template, bahasa Inggris, dan indeks kemiripan. Makalah yang belum sesuai dikembalikan untuk diperbaiki.
2. Telaah double blind oleh minimal dua penelaah.
3. Perbaikan oleh penulis sesuai saran penelaah dan editor.
4. Pemeriksaan akhir oleh penerbit sebelum terbit.

Makalah dapat ditolak bila terdapat kesalahan metodologi, tidak memiliki kebaruan, atau tidak diperbaiki sesuai saran.

## Tanggung jawab penelaah dan editor
- Menjaga kerahasiaan naskah dan menilai secara objektif.
- Menolak tugas telaah bila ada konflik kepentingan.
- Mengambil keputusan berdasarkan mutu ilmiah, bukan asal penulis atau institusinya.

## Pelanggaran
Dugaan pelanggaran diperiksa oleh panitia bersama penerbit. Makalah yang terbukti melanggar dapat ditolak atau ditarik. Laporkan dugaan pelanggaran ke asic@agr.unand.ac.id.
ID, <<<'EN'
These guidelines apply to authors, reviewers and editors of 4th ASIC 2027 papers. For papers published in IOP Conference Series or a partner journal, the publisher's policies also apply.

## Originality
- Papers must be original and not previously published.
- Papers must not be under consideration by another publisher or conference at the same time.
- Plagiarism, including reusing your own work without citation, is not acceptable. The similarity index of every paper is checked.

## Authorship
- Authors are those who made a genuine scientific contribution to the research.
- All authors approve the final version and the order of names before submission.
- Others who helped are named in the acknowledgments.

## Data and methods
- Data must not be fabricated, manipulated or selected to mislead readers.
- Methods are described clearly enough for the study to be repeated.
- Funding sources and conflicts of interest must be disclosed.

## Use of AI
Authors are fully responsible for everything in their paper, including parts prepared with AI tools. AI use that affects the content or the research must be disclosed according to the publisher's policy. For IOP papers, see https://publishingsupport.iopscience.iop.org/questions/generative-ai-tools/

## Review process
1. Initial check of the template, English writing and similarity index. Papers that do not comply are returned for correction.
2. Double-blind review by at least two reviewers.
3. Revision by the authors based on reviewer and editor comments.
4. Final checks by the publisher before publication.

Papers may be rejected if they contain methodological errors, lack novelty, or are not revised as advised.

## Responsibilities of reviewers and editors
- Keep manuscripts confidential and assess them objectively.
- Decline to review when there is a conflict of interest.
- Decide on scientific quality, not on the authors' origin or institution.

## Misconduct
Suspected misconduct is examined by the committee together with the publisher. Papers found in breach may be rejected or withdrawn. Report concerns to asic@agr.unand.ac.id.
EN],
    ];

    /** Pembicara edisi sebelumnya sesuai flyer resmi: [kelompok, nama, institusi, negara]. */
    public const PAST_SPEAKERS = [
        '3rd ASIC 2024' => [
            ['Keynote', 'Prof. Dr. Arif Satria', 'IPB University', 'Indonesia'], ['Keynote', 'Prof. Ivan I. Vasenev', 'Russian State Agrarian University', 'Russia'],
            ['Invited', 'Prof. Dr. Daniel Wipf', 'Université de Bourgogne', 'France'], ['Invited', 'Dr. Duong Van Nha', 'Kien Giang University', 'Vietnam'],
            ['Invited', 'Dr. Finbarr G. Horgan', 'Edinburgh University', 'Scotland'], ['Invited', 'Prof. Ts. Asmah Awal', 'Universiti Teknologi MARA', 'Malaysia'],
            ['Invited', 'Ma. Cecilia Catubig, Ph.D.', 'Davao Oriental State University', 'Philippines'], ['Invited', 'Dr. Mimien Harianti', 'Universitas Andalas', 'Indonesia'],
            ['Invited', 'Nilla Kristina, M.Sc.', 'Universitas Andalas', 'Indonesia'], ['Invited', 'Dr. Hidrayani', 'Universitas Andalas', 'Indonesia'],
            ['Invited', 'Dr. Nurwanita E. Putri', 'Universitas Andalas', 'Indonesia'], ['Invited', 'Dr. Widya Fitriana', 'Universitas Andalas', 'Indonesia'],
        ],
        '2nd ASIC 2022' => [
            ['Keynote', 'Pierre Ferrand', 'FAO Regional Office for Asia and the Pacific', null], ['Keynote', 'Dr. Sylvain R. Perret', 'CIRAD', 'France'],
            ['Invited', 'Dr. Jauhar Ali', 'IRRI', 'Philippines'], ['Invited', 'Dr. Trevor A. Jackson', 'IAPPS', null],
            ['Invited', 'Prof. Shamshuddin Jusop', 'Universiti Putra Malaysia', 'Malaysia'], ['Invited', 'Dr. Wahono', 'UMM', 'Indonesia'],
            ['Invited', 'Prof. Norman Uphoff', 'Cornell University', 'USA'], ['Invited', 'Dr. Irawati', 'Universitas Andalas', 'Indonesia'],
            ['Invited', 'Dr. Dini Hervani', 'Universitas Andalas', 'Indonesia'], ['Invited', 'Dr. Eka Candra Lina', 'Universitas Andalas', 'Indonesia'],
            ['Invited', 'Dr. Irwin Mirza Umami', 'Universitas Andalas', 'Indonesia'], ['Invited', 'Yuerlita, Ph.D.', 'Universitas Andalas', 'Indonesia'],
            ['Invited', 'Dr. Hery B. Tanjung', 'Universitas Andalas', 'Indonesia'],
        ],
        '1st ASIC 2018' => [
            ['Keynote', 'Prof. Kouichi Ikegami', 'Kindai University', 'Japan'], ['Keynote', 'Daniel Ruiz de Garibay, Ph.D.', 'World Rural Forum', null],
            ['Keynote', 'Prof. Dr. Iin Handayani', 'Murray State University', 'USA'], ['Keynote', 'Dr. Ravi Khetarpal', 'Asia-Pacific Association of Agricultural Research Institutions (APAARI)', null],
            ['Keynote', 'Prof. Dr. Rudi Febriamansyah', 'Universitas Andalas', 'Indonesia'], ['Panel', 'Dr. PK. Dewi Hayati', 'Universitas Andalas', 'Indonesia'],
            ['Panel', 'Dr. My Syahrawati', 'Universitas Andalas', 'Indonesia'], ['Panel', 'Dr. Vonny Indah Mutiara', 'Universitas Andalas', 'Indonesia'],
            ['Panel', 'Dr. Gusmini', 'Universitas Andalas', 'Indonesia'], ['Panel', 'Dr. Mahdi', 'Universitas Andalas', 'Indonesia'],
        ],
    ];

    /** Foto per edisi: [berkas di public/images/asic/editions, keterangan id, en]. */
    public const PAST_PHOTOS = [
        '3rd ASIC 2024' => [
            ['hero-2024.jpg', 'Peserta konferensi di ballroom', 'Conference participants in the ballroom'], ['2024-talk.jpg', 'Sesi pleno', 'Plenary session'],
            ['2024-speakers.jpg', 'Pembicara undangan bersama panitia', 'Invited speakers with the committee'], ['2024.jpg', 'Panitia dan tim pelaksana', 'Committee and event crew'], ['2024-team.jpg', 'Panitia', 'Organizing committee'],
        ],
        '2nd ASIC 2022' => [
            ['2022.jpg', 'Panitia', 'Organizing committee'], ['2022-team.jpg', 'Panitia dan tim pelaksana', 'Committee and event crew'],
        ],
        '1st ASIC 2018' => [
            ['2018-group.jpg', 'Peserta konferensi', 'Conference participants'], ['2018-speakers.jpg', 'Pembicara dan panitia', 'Speakers and committee'], ['2018-panel.jpg', 'Pembicara panel', 'Panel speakers'],
        ],
    ];
}
