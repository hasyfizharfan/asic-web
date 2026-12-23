<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Sertifikat terbit serentak: waktu rilis per event. Kosong = sehari setelah acara selesai, pukul 16.00 WIB (Event::certificateReleaseAt). */
return new class extends Migration
{
    private const FAQ = [
        ['jawaban_id' => 'Presenter wajib presentasi sesuai jadwal dan mengisi daftar hadir. Non-presenter wajib mengikuti acara secara penuh.', 'jawaban_en' => 'Presenters must present as scheduled and record their attendance. Non-presenters must attend the full event.'],
        ['jawaban_id' => 'Presenter wajib presentasi sesuai jadwal dan mengisi daftar hadir. Non-presenter wajib mengisi daftar hadir minimal satu sesi. Sertifikat terbit serentak setelah acara dan dikirim ke email.', 'jawaban_en' => 'Presenters must present as scheduled and record their attendance. Non-presenters must record their attendance in at least one session. All certificates are released together after the conference and sent by email.'],
    ];

    public function up(): void
    {
        Schema::table('event', fn (Blueprint $table) => $table->dateTime('sertifikat_rilis_pada')->nullable());
        DB::table('faq')->where(self::FAQ[0])->update(self::FAQ[1]);
    }

    public function down(): void
    {
        Schema::table('event', fn (Blueprint $table) => $table->dropColumn('sertifikat_rilis_pada'));
        DB::table('faq')->where(self::FAQ[1])->update(self::FAQ[0]);
    }
};
