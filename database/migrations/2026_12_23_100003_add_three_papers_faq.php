<?php

use App\Support\InfoContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Tanya jawab "berapa abstrak" untuk situs yang halaman informasinya sudah terpasang (asic:info-content). */
return new class extends Migration
{
    public function up(): void
    {
        [$category, $questionId, $questionEn, $answerId, $answerEn] = InfoContent::FAQ_THREE_PAPERS;
        $events = DB::table('app_setting')->where('key', 'info_content')->exists() ? DB::table('event')->where('status_event', 'Aktif')->pluck('id_event') : [];
        foreach ($events as $event) {
            if (! DB::table('faq')->where('id_event', $event)->where('pertanyaan_en', $questionEn)->exists()) {
                DB::table('faq')->insert([
                    'id_event' => $event, 'kategori' => $category, 'pertanyaan_id' => $questionId, 'pertanyaan_en' => $questionEn,
                    'jawaban_id' => $answerId, 'jawaban_en' => $answerEn, 'status' => 'Dipublikasikan', 'urutan' => 7,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('faq')->where('pertanyaan_en', InfoContent::FAQ_THREE_PAPERS[2])->delete();
    }
};
