<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Keputusan panitia: presenter poster cukup membawa X-banner. Hanya teks bawaan yang belum diubah panitia yang disesuaikan. */
return new class extends Migration
{
    private const FAQ = [
        ['pertanyaan_id' => 'Kapan batas mengirim slide dan poster?', 'pertanyaan_en' => 'When are slides and posters due?', 'jawaban_id' => '3 Agustus 2027. Slide diunggah lewat menu Presentasi di akun Anda (PPT atau PPTX, maksimal 25 MB).', 'jawaban_en' => '3 August 2027. Upload your slides through the Presentation menu in your account (PPT or PPTX, 25 MB at most).'],
        ['pertanyaan_id' => 'Kapan batas mengirim slide?', 'pertanyaan_en' => 'When are slides due?', 'jawaban_id' => '3 Agustus 2027. Slide diunggah lewat menu Presentasi di akun Anda (PPT atau PPTX, maksimal 25 MB). Presenter poster tidak perlu mengunggah berkas, cukup membawa X-banner sendiri.', 'jawaban_en' => '3 August 2027. Upload your slides through the Presentation menu in your account (PPT or PPTX, 25 MB at most). Poster presenters do not upload anything; just bring your own X-banner.'],
    ];

    private const DATE = [
        ['label_id' => 'Konferensi: Batas kirim PPT dan poster', 'label_en' => 'Conference: Deadline for slides and posters'],
        ['label_id' => 'Konferensi: Batas kirim PPT', 'label_en' => 'Conference: Deadline for slides'],
    ];

    public function up(): void
    {
        DB::table('faq')->where(self::FAQ[0])->update(self::FAQ[1]);
        DB::table('important_date')->where(self::DATE[0])->update(self::DATE[1]);
    }

    public function down(): void
    {
        DB::table('faq')->where(self::FAQ[1])->update(self::FAQ[0]);
        DB::table('important_date')->where(self::DATE[1])->update(self::DATE[0]);
    }
};
