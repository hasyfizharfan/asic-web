<?php

namespace App\Console\Commands;

use App\Models\Announcement;
use App\Models\ContactPerson;
use App\Models\Event;
use App\Models\EventContent;
use App\Models\EventPhoto;
use App\Models\EventSchedule;
use App\Models\EventSession;
use App\Models\Faq;
use App\Models\ImportantDate;
use App\Models\Invoice;
use App\Models\RegistrationFee;
use App\Models\RegistrationPeriod;
use App\Models\Speaker;
use App\Support\Currency;
use App\Support\DateTimeline;
use App\Support\OfficialContent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Mengganti data contoh beranda dengan data resmi panitia (App\Support\OfficialContent). Dijalankan sekali.
 * Yang dihapus hanya data contoh yang tercatat di app_setting demo_landing; isian panitia, pendaftar, dan invoice tidak disentuh.
 */
class ApplyOfficialContent extends Command
{
    protected $signature = 'asic:official-content {--force : Jalankan lagi walau sudah pernah (isian panitia di bagian yang sama tetap ada)}';

    protected $description = 'Ganti data contoh beranda dengan data resmi 4th ASIC 2027 (tanggal, tarif, pembicara, jadwal, publikasi, panitia)';

    private const DEMO_KEY = 'demo_landing';

    private const DONE_KEY = 'official_content';

    /** @var array<string, list<mixed>> */
    private array $demo = [];

    /** @var array<string, list<int>> data resmi yang dibuat perintah ini, agar bisa diganti dengan --force */
    private array $made = [];

    public function handle(): int
    {
        $done = json_decode((string) DB::table('app_setting')->where('key', self::DONE_KEY)->value('value'), true);
        if ($done !== null && ! $this->option('force')) {
            $this->warn('Data resmi sudah pernah dipasang. Ubah lewat portal, atau pakai --force.');

            return self::SUCCESS;
        }
        $event = Event::where('status_event', 'Aktif')->orderByDesc('tanggal_mulai')->first();
        if (! $event) {
            $this->error('Belum ada event berstatus Aktif.');

            return self::FAILURE;
        }
        $this->demo = json_decode((string) DB::table('app_setting')->where('key', self::DEMO_KEY)->value('value'), true) ?: [];
        $id = (int) $event->id_event;

        DB::transaction(function () use ($event, $id, $done): void {
            $event->update(OfficialContent::EVENT);
            $this->replace('speaker', Speaker::class, $done, fn () => array_map(fn ($r) => ['id_event' => $id, 'nama_speaker' => $r[0], 'institusi' => $r[1], 'negara' => $r[2], 'deskripsi' => $r[3]], OfficialContent::SPEAKERS));
            $this->replace('schedule', EventSchedule::class, $done, fn () => array_map(fn ($r) => ['id_event' => $id, 'tanggal' => $r[0], 'waktu_mulai' => $r[1], 'waktu_selesai' => $r[2], 'nama_kegiatan' => $r[3], 'lokasi' => $r[4]], OfficialContent::PROGRAM));
            $this->replace('date', ImportantDate::class, $done, fn () => array_map(fn ($r, $i) => ['id_event' => $id, 'label_id' => $r[0], 'label_en' => $r[1], 'tanggal_mulai' => $r[2], 'tanggal_selesai' => $r[3], 'status' => DateTimeline::isExtension((object) ['label_id' => $r[0]]) ? 'Draft' : 'Dipublikasikan', 'urutan' => $i], OfficialContent::DATES, array_keys(OfficialContent::DATES)));
            $this->replace('faq', Faq::class, $done, fn () => array_map(fn ($r, $i) => ['id_event' => $id, 'pertanyaan_id' => $r[0], 'pertanyaan_en' => $r[1], 'jawaban_id' => $r[2], 'jawaban_en' => $r[3], 'kategori' => 'Umum', 'status' => 'Dipublikasikan', 'urutan' => $i], OfficialContent::FAQS, array_keys(OfficialContent::FAQS)));
            $email = config('asic.contact_email') ?: 'asic@agr.unand.ac.id';
            $this->replace('contact', ContactPerson::class, $done, fn () => [
                ['id_event' => $id, 'nama' => 'Dr. Rafnel Azhari, S.P., M.Si.', 'peran_id' => 'Sekretaris', 'peran_en' => 'Secretary', 'email' => $email, 'status' => 'Dipublikasikan', 'urutan' => 0],
                ['id_event' => $id, 'nama' => 'Dr. Nurwanita Ekasari Putri, S.P., M.Si.', 'peran_id' => 'Bendahara (pembayaran)', 'peran_en' => 'Treasurer (payments)', 'email' => $email, 'status' => 'Dipublikasikan', 'urutan' => 1],
            ]);
            $this->content($id, $done);
            $this->fees($id);
            $this->photos($id, $done);
            $this->others($id);

            $now = ['updated_at' => now()];
            DB::table('app_setting')->updateOrInsert(['key' => self::DONE_KEY], ['value' => json_encode($this->made)] + $now + ['created_at' => now()]);
            if ($this->demo) {
                // Sudah menjadi data resmi: jangan ikut terhapus oleh `asic:demo-landing --remove`.
                $left = array_diff_key($this->demo, array_flip(['event', 'period', 'fee', 'speaker', 'schedule', 'date', 'content', 'faq', 'contact', 'photo', 'file', 'archive_event', 'announcement', 'session']));
                DB::table('app_setting')->where('key', self::DEMO_KEY)->update(['value' => json_encode($left)] + $now);
            }
        });
        Storage::disk('public')->delete(array_merge($this->demo['file'] ?? [], array_filter($this->demo['file_public'] ?? [], fn ($f) => str_starts_with((string) $f, 'event-photos/demo-'))));

        $this->info('Data resmi dipasang: '.collect($this->made)->map(fn ($ids, $name) => $name.' '.count($ids))->implode(', ').'.');

        return self::SUCCESS;
    }

    /** Hapus data contoh (dan data resmi pemasangan sebelumnya), lalu isi yang baru. */
    private function replace(string $key, string $model, ?array $done, callable $rows): void
    {
        $model::whereKey(array_merge($this->demo[$key] ?? [], $done[$key] ?? []))->get()->each->delete();
        foreach ($rows() as $row) {
            $this->made[$key][] = $model::create($row)->getKey();
        }
    }

    private function content(int $event, ?array $done): void
    {
        // Ruang lingkup dan panduan presentasi sudah sesuai dokumen resmi: dipertahankan.
        $replaced = array_unique(array_column(OfficialContent::BLOCKS, 0));
        EventContent::whereKey(array_merge($this->demo['content'] ?? [], $done['content'] ?? []))->whereIn('section', $replaced)->get()->each->delete();
        foreach (OfficialContent::BLOCKS as $i => [$section, $titleId, $titleEn, $bodyId, $bodyEn, $link]) {
            $this->made['content'][] = EventContent::create([
                'id_event' => $event, 'section' => $section, 'judul_id' => $titleId, 'judul_en' => $titleEn,
                'isi_id' => $bodyId, 'isi_en' => $bodyEn, 'tautan' => $link, 'status' => 'Dipublikasikan', 'urutan' => $i,
            ])->getKey();
        }
    }

    private function fees(int $event): void
    {
        // Periode dan tarif contoh yang sudah dipakai pendaftaran uji disimpan sebagai riwayat, bukan diubah.
        foreach (RegistrationPeriod::whereKey($this->demo['period'] ?? [])->get() as $old) {
            RegistrationFee::where('id_period', $old->id_period)->whereNotIn('id_fee', Invoice::select('id_fee'))->delete();
            $used = RegistrationFee::where('id_period', $old->id_period)->exists() || DB::table('registration')->where('id_period', $old->id_period)->exists();
            $used
                ? $old->update(['nama_periode' => 'Uji coba '.$old->nama_periode, 'tanggal_mulai' => '2026-11-17', 'tanggal_selesai' => now()->subDay()->toDateString(), 'status_periode' => 'Tidak Aktif'])
                : $old->delete();
        }

        $periods = [];
        foreach (OfficialContent::PERIODS as $key => $row) {
            $period = RegistrationPeriod::firstOrCreate(['id_event' => $event, 'nama_periode' => $row['nama_periode']], ['tanggal_mulai' => $row['tanggal_mulai'] ?? now()->toDateString()] + $row);
            $periods[$key] = $period->id_period;
            $this->made['period'][] = $period->id_period;
        }
        foreach (OfficialContent::FEES as [$type, $group, $mode, $early, $regular]) {
            foreach (['early' => $early, 'regular' => $regular] as $key => $base) {
                foreach ($group === 'Presenter' ? ['Tidak' => [0, 0], 'Prosiding' => OfficialContent::PROCEEDINGS, 'Jurnal' => [0, 0]] : ['Tidak' => [0, 0]] as $publication => $extra) {
                    foreach (Currency::ALL as $i => $currency) {
                        $fee = RegistrationFee::firstOrCreate([
                            'id_event' => $event, 'id_period' => $periods[$key], 'registration_type' => $type, 'jenis_peserta' => $group,
                            'attendance_mode' => $mode, 'tujuan_publikasi' => $publication, 'mata_uang' => $currency,
                        ], ['amount' => $base[$i] + $extra[$i], 'discount' => 0]);
                        $this->made['fee'][] = $fee->id_fee;
                    }
                }
            }
        }
    }

    private function photos(int $event, ?array $done): void
    {
        $rows = [];
        foreach (OfficialContent::PHOTOS as $i => [$file, $captionId, $captionEn]) {
            $source = public_path('images/asic/editions/'.$file);
            if (! is_file($source)) {
                continue;
            }
            Storage::disk('public')->put('event-photos/asic-'.$file, file_get_contents($source));
            $rows[] = ['id_event' => $event, 'file_path' => 'event-photos/asic-'.$file, 'caption_id' => $captionId, 'caption_en' => $captionEn, 'status' => 'Dipublikasikan', 'urutan' => $i];
        }
        $this->replace('photo', EventPhoto::class, $done, fn () => $rows);
    }

    private function others(int $event): void
    {
        // Arsip ASIC sebelumnya mengikuti flyer resmi.
        foreach (config('asic.editions', []) as $past) {
            Event::updateOrCreate(['nama_event' => $past['name']], [
                'tema' => $past['theme'], 'deskripsi' => 'Agrifood System International Conference', 'tanggal_mulai' => $past['start'], 'tanggal_selesai' => $past['end'],
                'lokasi' => $past['place'], 'mode_kegiatan' => ['2018' => 'Luring', '2022' => 'Daring'][substr($past['start'], 0, 4)] ?? 'Hybrid', 'status_event' => 'Arsip',
            ]);
        }
        $sessions = [['Plenary I', '2027-08-03 09:30:00', '2027-08-03 11:30:00'], ['Parallel Session I', '2027-08-03 13:30:00', '2027-08-03 14:30:00']];
        foreach (EventSession::whereKey($this->demo['session'] ?? [])->orderBy('id_session')->get() as $i => $session) {
            if (isset($sessions[$i])) {
                $session->update(['nama_sesi' => $sessions[$i][0], 'waktu' => $sessions[$i][1], 'waktu_selesai' => $sessions[$i][2]]);
            }
        }
        Announcement::whereKey($this->demo['announcement'] ?? [])->update([
            'judul' => 'Abstract submission opens on 7 February 2027',
            'isi_pengumuman' => "Pengiriman abstrak 4th ASIC 2027 dibuka 7 Februari 2027. Konferensi berlangsung 3–4 Agustus 2027 di Hotel Santika Premiere Padang.\n\nAbstract submission for the 4th ASIC 2027 opens on 7 February 2027. The conference takes place on 3–4 August 2027 at Hotel Santika Premiere Padang.",
        ]);
    }
}
