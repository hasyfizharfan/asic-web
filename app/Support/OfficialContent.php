<?php

namespace App\Support;

/**
 * Data resmi 4th ASIC 2027 dari panitia: proposal EQUITY (15 Desember 2026) dan Terms of Reference.
 * Dipakai sekali oleh `asic:official-content`; setelah itu panitia mengubahnya lewat portal.
 */
final class OfficialContent
{
    public const EVENT = [
        'nama_event' => '4th ASIC 2027',
        'tema' => 'Integrating Smart Farming into Sustainable Agriculture: Innovation, Collaboration, and Resilience',
        'deskripsi' => 'The 4th Agrifood System International Conference',
        'tanggal_mulai' => '2027-08-03', 'tanggal_selesai' => '2027-08-04',
        'lokasi' => 'Hotel Santika Premiere Padang', 'mode_kegiatan' => 'Hybrid',
    ];

    /**
     * Gelombang I dan II memakai tarif early bird, gelombang III tarif reguler (perlu dikonfirmasi panitia).
     * Early bird dibuka sejak data dipasang supaya alur pendaftaran bisa diuji; pembukaan resminya 7 Februari 2027.
     */
    public const PERIODS = [
        'early' => ['nama_periode' => 'Early Bird', 'tanggal_mulai' => null, 'tanggal_selesai' => '2027-05-08', 'status_periode' => 'Aktif'],
        'regular' => ['nama_periode' => 'Regular', 'tanggal_mulai' => '2027-05-25', 'tanggal_selesai' => '2027-06-25', 'status_periode' => 'Tidak Aktif'],
    ];

    /** [kategori, jenis peserta, mode] => [early [IDR, USD], regular [IDR, USD]] */
    public const FEES = [
        ['Regular', 'Presenter', 'Luring', [1250000, 70], [2500000, 150]],
        ['Student', 'Presenter', 'Luring', [500000, 30], [1000000, 55]],
        ['Regular', 'Presenter', 'Daring', [200000, 15], [200000, 15]],
        ['Student', 'Presenter', 'Daring', [200000, 15], [200000, 15]],
        ['Regular', 'Listener', 'Luring', [750000, 45], [750000, 45]],
        ['Student', 'Listener', 'Luring', [750000, 45], [750000, 45]],
        ['Regular', 'Listener', 'Daring', [0, 0], [0, 0]],
        ['Student', 'Listener', 'Daring', [0, 0], [0, 0]],
    ];

    /** Publikasi + pemrosesan naskah (prosiding IOP), hanya untuk presenter. */
    public const PROCEEDINGS = [3500000, 200];

    /** Hanya pembicara yang sudah dikonfirmasi: [nama, institusi, negara, topik]. */
    public const SPEAKERS = [
        ['Dr. Alim Setiawan Slamet', 'Deputy Minister of Agriculture', 'Indonesia', 'Advancing Smart and Sustainable Farming in Indonesia: Policies, Strategies, and Future Directions'],
        ['Dr. Rajendra Aryal', 'FAO Representative in Indonesia', null, 'Transforming Agrifood Systems through Inclusive Smart Farming and Global Partnerships'],
        ['Prof. Dr. Sadaki Samitsu', 'Waseda University', 'Japan', 'Soil Health for Climate-Resilient Smart Farming'],
        ['Dr. Arti Sharma', 'Abhilashi University', 'India', 'Smart Cultivation Strategies for Maximizing Productivity in Land-Limited Farming Systems'],
        ['Dr. Sarina Macfadyen', 'CSIRO', 'Australia', 'Ecological Innovations in Smart Pest Management'],
        ['Prof. Sumudu Senani Perera, Ph.D.', 'University of Sri Jayewardenepura', 'Sri Lanka', 'Integrating Local Wisdom and Modern Technologies for Sustainable Smart Farming'],
        ['Prof. Dr. Hermansah', 'Department of Soil Science, Universitas Andalas', 'Indonesia', 'Precision Nutrient Management for Enhancing Soil Fertility and Resource Use Efficiency'],
        ['Dr. Haliatur Rahma', 'Department of Plant Protection, Universitas Andalas', 'Indonesia', 'Harnessing Plant Growth-Promoting Rhizobacteria (PGPR) for Smart and Sustainable Crop Production'],
        ['Muhammad Fadli, Ph.D.', 'Department of Agronomy, Universitas Andalas', 'Indonesia', 'Smart Breeding Strategies for Developing Resilient and Resistant Crop Varieties'],
        ['Dr. Rafnel Azhari', 'Department of Agricultural Socioeconomics, Universitas Andalas', 'Indonesia', 'Bridging the Digital Divide: Socioeconomic and Institutional Strategies for Smallholder Adoption of Smart Farming'],
    ];

    /** [tanggal, mulai, selesai, kegiatan, tempat] diringkas dari Tentative Schedule. */
    public const PROGRAM = [
        ['2027-08-03', '07:30', '08:00', 'Registration', null],
        ['2027-08-03', '08:00', '09:30', 'Opening ceremony', 'Ballroom'],
        ['2027-08-03', '09:30', '11:30', 'Plenary I', 'Ballroom'],
        ['2027-08-03', '11:30', '12:30', 'Plenary II', 'Ballroom'],
        ['2027-08-03', '12:30', '13:30', 'Lunch break', null],
        ['2027-08-03', '13:30', '14:30', 'Parallel Session I', 'Rooms A–F'],
        ['2027-08-03', '14:30', '15:30', 'Parallel Session II', 'Rooms A–F'],
        ['2027-08-03', '15:30', '16:30', 'Parallel Session III', 'Rooms A–F'],
        ['2027-08-04', '09:00', '10:20', 'Plenary III', 'Ballroom'],
        ['2027-08-04', '10:20', '11:35', 'Plenary IV', 'Ballroom'],
        ['2027-08-04', '11:35', '12:30', 'Poster session and exhibition', null],
        ['2027-08-04', '12:30', '13:30', 'Lunch break', null],
        ['2027-08-04', '13:30', '14:30', 'Parallel Session IV (online)', 'Online'],
        ['2027-08-04', '14:30', '15:30', 'Parallel Session V', 'Rooms A–F'],
        ['2027-08-04', '15:30', '16:30', 'Parallel Session VI', 'Rooms A–F'],
        ['2027-08-04', '16:30', '17:00', 'Best Presentation Awards and closing ceremony', 'Ballroom'],
        ['2027-08-04', '19:00', '22:00', 'Dinner and farewell party', null],
    ];

    /** [label id, label en, mulai, selesai]; bagian sebelum titik dua menjadi judul ruas di linimasa. */
    public const DATES = [
        ['Persiapan: Finalisasi pembicara dan susunan acara', 'Preparation: Finalization of the speaker list and program', '2026-12-01', '2026-12-30'],
        ['Persiapan: Sosialisasi konferensi', 'Preparation: Conference promotion', '2027-01-02', '2027-02-06'],
        ['Gelombang I (Waiver): Pengiriman abstrak', 'Wave I (Waiver): Abstract submission', '2027-02-07', '2027-03-14'],
        ['Gelombang I (Waiver): LoA dan invoice', 'Wave I (Waiver): LoA and invoice', '2027-03-15', '2027-03-31'],
        ['Gelombang I (Waiver): Konfirmasi dan pembayaran', 'Wave I (Waiver): Confirmation and payment', '2027-04-01', '2027-04-07'],
        ['Gelombang II (Extension): Pengiriman abstrak', 'Wave II (Extension): Abstract submission', '2027-04-08', '2027-05-08'],
        ['Gelombang II (Extension): LoA dan invoice', 'Wave II (Extension): LoA and invoice', '2027-05-09', '2027-05-16'],
        ['Gelombang II (Extension): Konfirmasi dan pembayaran', 'Wave II (Extension): Confirmation and payment', '2027-05-17', '2027-05-24'],
        ['Gelombang III (Regular): Pengiriman abstrak', 'Wave III (Regular): Abstract submission', '2027-05-25', '2027-06-25'],
        ['Gelombang III (Regular): LoA dan invoice', 'Wave III (Regular): LoA and invoice', '2027-06-26', '2027-07-03'],
        ['Gelombang III (Regular): Konfirmasi dan pembayaran', 'Wave III (Regular): Confirmation and payment', '2027-07-04', '2027-07-11'],
        ['Konferensi: Hari konferensi (hybrid)', 'Conference: Conference days (hybrid)', '2027-08-03', '2027-08-04'],
        ['Konferensi: Batas kirim PPT dan poster', 'Conference: Deadline for slides and posters', '2027-08-03', null],
        ['Publikasi: Pengiriman makalah lengkap', 'Publication: Full paper submission', '2027-08-04', '2027-08-11'],
        ['Publikasi: Pemrosesan naskah', 'Publication: Manuscript processing', '2027-08-12', '2027-11-12'],
        ['Publikasi: Finalisasi dan pengiriman ke penerbit', 'Publication: Finalization and submission to the publisher', '2027-11-13', '2027-11-24'],
    ];

    /** [section, judul id, judul en, isi id, isi en, tautan] */
    public const BLOCKS = [
        ['about', 'Tentang ASIC', 'About ASIC',
            "Sejak 2018, ASIC menjadi forum ilmiah internasional Fakultas Pertanian Universitas Andalas untuk akademisi, peneliti, praktisi, industri, pembuat kebijakan, dan mahasiswa.\nEdisi keempat bertumpu pada tiga hal: inovasi yang menjawab kebutuhan pertanian, kolaborasi lintas disiplin dan negara, serta ketangguhan sistem pangan menghadapi perubahan iklim. Pertanian cerdas dibahas sesuai kondisi pertanian tropis dan kearifan lokal.",
            "Since 2018, ASIC has been the international scientific forum of the Faculty of Agriculture, Universitas Andalas, for academics, researchers, practitioners, industry, policymakers and students.\nThe fourth edition rests on three pillars: innovation that answers the needs of agriculture, collaboration across disciplines and countries, and resilience of agrifood systems to a changing climate. Smart farming is discussed in the context of tropical agriculture and local wisdom.", null],
        ['publication', 'IOP Conference Series: Earth and Environmental Science', 'IOP Conference Series: Earth and Environmental Science', 'Prosiding internasional terindeks Scopus.', 'International proceedings indexed in Scopus.', 'https://iopscience.iop.org/journal/1755-1315'],
        ['publication', 'Jurnal Proteksi Tanaman (JPT)', 'Jurnal Proteksi Tanaman (JPT)', 'Departemen Proteksi Tanaman, Universitas Andalas. DOAJ, Sinta 3. Artikel berbahasa Inggris.', 'Department of Plant Protection, Universitas Andalas. DOAJ, Sinta 3. Articles in English.', 'https://jpt.faperta.unand.ac.id/'],
        ['publication', 'JERAMI Indonesian Journal of Crop Science', 'JERAMI Indonesian Journal of Crop Science', 'Departemen Agronomi, Universitas Andalas. DOAJ, Sinta 3. Artikel berbahasa Inggris.', 'Department of Agronomy, Universitas Andalas. DOAJ, Sinta 3. Articles in English.', 'https://sinta.kemdiktisaintek.go.id/journals/profile/7103'],
        ['publication', 'JOSETA: Journal of Socio Economics on Tropical Agriculture', 'JOSETA: Journal of Socio Economics on Tropical Agriculture', 'Departemen Sosial Ekonomi Pertanian, Universitas Andalas. DOAJ, Sinta 3. Artikel berbahasa Inggris.', 'Department of Agricultural Socioeconomics, Universitas Andalas. DOAJ, Sinta 3. Articles in English.', 'https://sinta.kemdiktisaintek.go.id/journals/profile/13017'],
        ['past_publication', '3rd ASIC 2024: IOP-EES Proceeding (Scopus Q3)', '3rd ASIC 2024: IOP-EES Proceeding (Scopus Q3)', null, null, 'https://iopscience.iop.org/issue/1755-1315/1469/1'],
        ['past_publication', '3rd ASIC 2024: Biodiversitas Journal 2025 (Sinta 1, Scopus Q3)', '3rd ASIC 2024: Biodiversitas Journal 2025 (Sinta 1, Scopus Q3)', null, null, 'https://smujo.id/biodiv/issue/view/377'],
        ['past_publication', '3rd ASIC 2024: International Journal of Agriculture and Biology 2025 (Scopus Q3)', '3rd ASIC 2024: International Journal of Agriculture and Biology 2025 (Scopus Q3)', null, null, 'https://www.fspublishers.org/'],
        ['past_publication', '2nd ASIC 2022: IOP-EES Proceeding (Scopus Q4)', '2nd ASIC 2022: IOP-EES Proceeding (Scopus Q4)', null, null, 'https://iopscience.iop.org/issue/1755-1315/1160/1'],
        ['past_publication', '2nd ASIC 2022: Biodiversitas Journal 2023 (Sinta 1, Scopus Q3)', '2nd ASIC 2022: Biodiversitas Journal 2023 (Sinta 1, Scopus Q3)', null, null, 'https://smujo.id/biodiv/issue/view/377'],
        ['past_publication', '1st ASIC 2018: IOP-EES Proceeding (Scopus Q4)', '1st ASIC 2018: IOP-EES Proceeding (Scopus Q4)', null, null, 'https://iopscience.iop.org/issue/1755-1315/583/1'],
        ['past_publication', '1st ASIC 2018: AJAB Journal Vol. 7, special issue 2019 (Scopus Q4)', '1st ASIC 2018: AJAB Journal Vol. 7, special issue 2019 (Scopus Q4)', null, null, 'https://www.asianjab.com/showissue/?vol=Volume%207&quarter=Special%20Issue-2019'],
        ['facilities', 'Peserta luring', 'Onsite participants', 'Sertifikat, seminar kit, materi narasumber, conference book, 2× makan siang, 4× coffee break, dan akses penuh sesi pleno dan paralel.', 'Certificate, seminar kit, speaker materials, conference book, 2 lunches, 4 coffee breaks, and full access to plenary and parallel sessions.', null],
        ['facilities', 'Peserta daring', 'Online participants', 'E-sertifikat, e-conference book, dan akses daring ke sesi pleno dan paralel.', 'E-certificate, e-conference book, and online access to plenary and parallel sessions.', null],
        ['venue_info', 'Akses lokasi', 'Getting there', 'Jl. Ahmad Yani No. 20, Padang, Sumatera Barat.', 'Jl. Ahmad Yani No. 20, Padang, West Sumatra.', null],
        ['committee', 'Pelindung', 'Patron', 'Dr. Efa Yonnedi, S.E., MPPM, Akt., CA, CRGP (Rektor)', 'Dr. Efa Yonnedi, S.E., MPPM, Akt., CA, CRGP (Rector)', null],
        ['committee', 'Penanggung jawab', 'Faculty leadership', 'Prof. Dr. Ir. Indra Dwipa, M.S. (Dekan)', 'Prof. Dr. Ir. Indra Dwipa, M.S. (Dean)', null],
        ['committee', 'Ketua', 'Chair', 'Dr. My Syahrawati, S.P., M.Si.', 'Dr. My Syahrawati, S.P., M.Si.', null],
        ['committee', 'Sekretaris', 'Secretary', 'Dr. Rafnel Azhari, S.P., M.Si.', 'Dr. Rafnel Azhari, S.P., M.Si.', null],
        ['committee', 'Bendahara', 'Treasurer', 'Dr. Nurwanita Ekasari Putri, S.P., M.Si.', 'Dr. Nurwanita Ekasari Putri, S.P., M.Si.', null],
        ['committee', 'Kesekretariatan dan humas', 'Secretariat and public relations', 'Muhammad Fadli, S.P., M.Biotek., Ph.D.', 'Muhammad Fadli, S.P., M.Biotek., Ph.D.', null],
        ['committee', 'Abstrak, makalah, dan publikasi', 'Abstracts, papers and publications', 'Dr. Hasmiandy Hamid, S.P., M.Si.', 'Dr. Hasmiandy Hamid, S.P., M.Si.', null],
        ['committee', 'Acara dan penjurian', 'Program and judging', 'Dr. Afrianingsih, S.P., M.Si.', 'Dr. Afrianingsih, S.P., M.Si.', null],
        ['committee', 'Konsumsi', 'Meals and drinks', 'Lora Triana, S.P., M.M.', 'Lora Triana, S.P., M.M.', null],
        ['committee', 'Field trip, transportasi, dan logistik', 'Field trips, transportation and logistics', 'Dr. Siska Efendi, S.P., M.P.', 'Dr. Siska Efendi, S.P., M.P.', null],
    ];

    /** [pertanyaan id, en, jawaban id, en] */
    public const FAQS = [
        ['Apakah boleh hadir secara daring?', 'Can I attend online?', 'Boleh, untuk presenter oral dan non-presenter. Presenter oral daring membayar tarif tetap, sedangkan non-presenter daring gratis. Presentasi poster hanya untuk peserta luring.', 'Yes, as an oral presenter or non-presenter. Online oral presenters pay a flat rate, and online non-presenters attend free of charge. Poster presentations are onsite only.'],
        ['Berapa batas waktu pembayaran?', 'What is the payment deadline?', 'Batasnya tertulis di invoice Anda. Tarif early bird hangus bila lewat batas.', 'The deadline is stated on your invoice. The early bird rate lapses after that date.'],
        ['Bagaimana syarat sertifikat?', 'What are the certificate requirements?', 'Presenter wajib presentasi sesuai jadwal dan mengisi daftar hadir. Non-presenter wajib mengikuti acara secara penuh.', 'Presenters must present as scheduled and record their attendance. Non-presenters must attend the full event.'],
        ['Apakah ada penghargaan untuk presenter?', 'Are there awards for presenters?', 'Ada, untuk 6 presenter oral luring, 6 presenter oral daring, 1 poster, dan 3 presenter mahasiswa terbaik.', 'Yes: the 6 best onsite oral presenters, 6 best online oral presenters, 1 best poster and 3 best student presenters.'],
    ];

    /** [berkas di public/images/asic/editions, keterangan id, keterangan en] */
    public const PHOTOS = [
        ['2024-talk.jpg', 'Sesi pleno, 3rd ASIC 2024', 'Plenary session, 3rd ASIC 2024'],
        ['2024-speakers.jpg', 'Pembicara undangan, 3rd ASIC 2024', 'Invited speakers, 3rd ASIC 2024'],
        ['2024-team.jpg', 'Panitia, 3rd ASIC 2024', 'Committee, 3rd ASIC 2024'],
        ['2022-team.jpg', 'Panitia, 2nd ASIC 2022', 'Committee, 2nd ASIC 2022'],
        ['2018-group.jpg', 'Peserta, 1st ASIC 2018', 'Participants, 1st ASIC 2018'],
        ['2018-speakers.jpg', 'Pembicara, 1st ASIC 2018', 'Speakers, 1st ASIC 2018'],
    ];
}
