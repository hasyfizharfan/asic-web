<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\EventContent;
use App\Models\EventPhoto;
use App\Models\Faq;
use App\Models\LegalDocument;
use App\Models\Speaker;
use App\Support\InfoContent;
use App\Support\NearbyPlaces;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Mengisi halaman informasi publik (panduan, FAQ, lokasi, visa, sponsorship, legal, arsip) dari App\Support\InfoContent.
 * Dijalankan sekali. Setelah itu isi dikelola panitia lewat menu Konten; --force hanya menambah yang belum ada
 * dan menulis ulang isi bawaan dengan judul yang sama.
 */
class ApplyInfoContent extends Command
{
    protected $signature = 'asic:info-content {--force : Tulis ulang isi bawaan walau sudah pernah dipasang}';

    protected $description = 'Isi halaman informasi publik dengan data resmi 4th ASIC 2027';

    private const DONE_KEY = 'info_content';

    public const LEGAL_VERSION = '2.0';

    public function handle(): int
    {
        $event = Event::where('status_event', 'Aktif')->orderByDesc('tanggal_mulai')->first();
        if (! $event) {
            $this->error('Belum ada event aktif.');

            return self::FAILURE;
        }
        if (DB::table('app_setting')->where('key', self::DONE_KEY)->exists() && ! $this->option('force')) {
            $this->warn('Sudah pernah dipasang. Pakai --force untuk menulis ulang isi bawaan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($event): void {
            foreach (InfoContent::BLOCKS as $i => [$section, $titleId, $titleEn, $bodyId, $bodyEn, $link]) {
                EventContent::updateOrCreate(['id_event' => $event->id_event, 'section' => $section, 'judul_en' => $titleEn], [
                    'judul_id' => $titleId, 'isi_id' => $bodyId, 'isi_en' => $bodyEn, 'tautan' => $link, 'status' => 'Dipublikasikan', 'urutan' => 40 + $i,
                ]);
            }
            foreach (InfoContent::FAQS as $i => [$category, $questionId, $questionEn, $answerId, $answerEn]) {
                Faq::updateOrCreate(['id_event' => $event->id_event, 'pertanyaan_en' => $questionEn], [
                    'pertanyaan_id' => $questionId, 'jawaban_id' => $answerId, 'jawaban_en' => $answerEn, 'kategori' => $category, 'status' => 'Dipublikasikan', 'urutan' => $i,
                ]);
            }
            NearbyPlaces::install($event->id_event);
            $this->legal();
            $this->archive();
            DB::table('app_setting')->updateOrInsert(['key' => self::DONE_KEY], ['value' => json_encode(['at' => now()->toDateTimeString()]), 'created_at' => now(), 'updated_at' => now()]);
        });
        $this->info('Halaman informasi terisi.');

        return self::SUCCESS;
    }

    /** Versi baru diterbitkan, versi lama diarsipkan (persetujuan lama peserta tidak berubah). */
    private function legal(): void
    {
        foreach (InfoContent::LEGAL as [$type, $titleId, $titleEn, $bodyId, $bodyEn]) {
            if (LegalDocument::where('jenis', $type)->where('versi', self::LEGAL_VERSION)->exists()) {
                continue;
            }
            LegalDocument::where('jenis', $type)->where('status', 'Dipublikasikan')->update(['status' => 'Diarsipkan']);
            LegalDocument::create([
                'jenis' => $type, 'versi' => self::LEGAL_VERSION, 'judul_id' => $titleId, 'judul_en' => $titleEn,
                'isi_id' => $bodyId, 'isi_en' => $bodyEn, 'berlaku_mulai' => now()->toDateString(), 'status' => 'Dipublikasikan',
            ]);
        }
    }

    private function archive(): void
    {
        foreach (Event::where('status_event', 'Arsip')->get() as $past) {
            if (! Speaker::where('id_event', $past->id_event)->exists()) {
                foreach (InfoContent::PAST_SPEAKERS[$past->nama_event] ?? [] as [$group, $name, $institution, $country]) {
                    Speaker::create(['id_event' => $past->id_event, 'nama_speaker' => $name, 'institusi' => $institution, 'negara' => $country, 'deskripsi' => $group]);
                }
            }
            if (EventPhoto::where('id_event', $past->id_event)->exists()) {
                continue;
            }
            foreach (InfoContent::PAST_PHOTOS[$past->nama_event] ?? [] as $i => [$file, $captionId, $captionEn]) {
                $path = 'event-photos/arsip-'.$file;
                Storage::disk('public')->put($path, file_get_contents(public_path('images/asic/editions/'.$file)));
                EventPhoto::create(['id_event' => $past->id_event, 'file_path' => $path, 'caption_id' => $captionId, 'caption_en' => $captionEn, 'status' => 'Dipublikasikan', 'urutan' => $i]);
            }
        }
    }
}
