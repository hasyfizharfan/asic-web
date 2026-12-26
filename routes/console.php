<?php

use App\Models\Event;
use App\Models\EventSession;
use App\Models\Registration;
use App\Services\CertificateReleaser;
use App\Services\OnlinePayments;
use App\Services\OverdueInvoiceProcessor;
use App\Services\StatusNotifier;
use App\Support\Slides;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('registration-periods:close-expired', function () {
    $closed = DB::table('registration_period')
        ->where('status_periode', 'Aktif')
        ->whereDate('tanggal_selesai', '<', now()->toDateString())
        ->update(['status_periode' => 'Tidak Aktif']);

    $this->info("{$closed} periode pendaftaran ditutup.");
})->purpose('Tutup periode pendaftaran yang telah melewati tanggal selesai');

// Jatuh tempo invoice: early bird → reguler, reguler → Kedaluwarsa, lewat batas perpanjangan → registrasi dibatalkan.
Artisan::command('invoices:process-overdue', function () {
    $counts = app(OverdueInvoiceProcessor::class)->processAll();
    $this->info("Pindah ke reguler: {$counts['repriced']}, kedaluwarsa: {$counts['expired']}, dibatalkan: {$counts['cancelled']}");
})->purpose('Proses invoice yang lewat jatuh tempo');

Artisan::command('asic:session-qr-refresh', function () {
    $count = 0;
    foreach (EventSession::whereNotNull('qr_token')->get() as $session) {
        $path = $session->qr_code_path ?: 'session_qrcodes/qr_'.$session->qr_token.'.svg';
        $svg = (string) QrCode::format('svg')->size(350)->errorCorrection('H')->generate($session->checkinUrl());
        Storage::disk('public')->put($path, $svg);
        $session->forceFill(['qr_code_path' => $path])->save();
        $count++;
    }
    $this->info("{$count} QR sesi diperbarui (isi: tautan check-in).");
})->purpose('Perbarui gambar QR sesi agar berisi tautan check-in');

// Pengingat slide: presenter oral yang belum mengirim, 7 hari lalu 2 hari sebelum batas (masing-masing satu kali per abstrak).
Artisan::command('slides:remind', function () {
    $sent = 0;
    foreach (Event::where('status_event', 'Aktif')->get() as $event) {
        $due = Slides::due($event);
        $days = $due ? (int) today()->diffInDays($due->copy()->startOfDay(), false) : -1;
        if ($days < 0 || $days > 7) {
            continue;
        }
        $registrations = Registration::with(['event', 'invoice', 'abstractSubmission', 'participantFiles'])
            ->where('id_event', $event->id_event)->where('registration_status', 'Terdaftar')->get();
        foreach (Slides::missingFrom($registrations) as $registration) {
            app(StatusNotifier::class)->notify($registration, 'slides_reminder',
                'slides:'.$registration->id_registration.':'.$due->toDateString().':'.($days <= 2 ? 2 : 7), Slides::params($registration));
            $sent++;
        }
    }
    $this->info("{$sent} presenter belum mengirim slide.");
})->purpose('Ingatkan presenter oral yang belum mengirim slide');

// Sertifikat serentak pada waktu rilis event; yang baru memenuhi syarat menyusul pada menit berikutnya.
Artisan::command('certificates:release', function () {
    $this->info(app(CertificateReleaser::class)->releaseDue().' sertifikat diterbitkan.');
})->purpose('Terbitkan sertifikat yang waktu rilisnya sudah tiba');

// Pembayaran online yang pemberitahuannya tidak sampai: tanyakan langsung ke DOKU.
Artisan::command('payments:check-online', function () {
    $this->info(app(OnlinePayments::class)->checkOpen().' pembayaran online diperiksa.');
})->purpose('Periksa pembayaran online yang belum ada kabarnya');

Schedule::command('payments:check-online')->everyFiveMinutes()->withoutOverlapping(10);
Schedule::command('certificates:release')->everyMinute()->withoutOverlapping(10)->runInBackground();
Schedule::command('slides:remind')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('registration-periods:close-expired')->hourly();
Schedule::command('invoices:process-overdue')->hourly()->withoutOverlapping();
// Email notifikasi (QUEUE_CONNECTION=database): diproses tiap menit, berhenti saat antrean kosong.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();
