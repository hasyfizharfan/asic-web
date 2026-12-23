<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\EventSession;
use App\Models\ImportantDate;
use App\Models\Invoice;
use App\Models\ParticipantFile;
use App\Models\Registration;
use App\Models\RegistrationFee;
use App\Models\Role;
use App\Notifications\StatusChanged;
use App\Services\ParticipantDirectory;
use App\Support\ParticipantJourney;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Presenter oral diberi tahu untuk mengirim slide: dasbor, menu, notifikasi, email, dan pengingat harian. */
class SlidesPromptTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
        Mail::fake();
        $this->travelTo('2027-07-01 09:00:00');
        ImportantDate::create(['id_event' => $this->event->id_event, 'label_id' => 'Konferensi: Batas kirim PPT dan poster', 'label_en' => 'Deadline', 'tanggal_mulai' => '2027-08-01', 'status' => 'Dipublikasikan', 'urutan' => 1]);
    }

    private function presenter(string $suffix, string $payment = 'Terverifikasi', string $type = 'Oral Presenter'): Registration
    {
        $r = $this->registration($suffix, ['participation_type' => $type]);
        if ($type !== 'Listener') {
            $this->abstractFor($r, ['status_abstrak' => 'Diterima', 'metode_presentasi' => $type === 'Poster Presenter' ? 'Poster' : 'Oral']);
        }
        Invoice::updateOrCreate(['id_registration' => $r->id_registration], [
            'id_fee' => (RegistrationFee::first() ?? $this->fee())->id_fee, 'nomor_invoice' => 'INV-'.$suffix, 'tanggal_invoice' => now(), 'tanggal_jatuh_tempo' => now()->addWeek(), 'total_tagihan' => 1000000, 'mata_uang' => 'IDR', 'status_pembayaran' => $payment]);

        return $r->fresh();
    }

    private function upload(Registration $r): void
    {
        ParticipantFile::create(['id_registration' => $r->id_registration, 'jenis_file' => 'Presentasi', 'nama_file' => 'a.pptx', 'file_path' => 'participant_files/a.pptx', 'tanggal_upload' => now(), 'status_file' => 'Diupload']);
    }

    private function kinds(string $suffix): array
    {
        return $this->user(Role::ROLE_PESERTA, $suffix)->notifications()->get()->pluck('data.kind')->countBy()->all();
    }

    public function test_paid_oral_presenter_is_asked_for_slides_until_they_are_sent(): void
    {
        $r = $this->presenter('oral');
        $title = __('asic-participant.portal.dashboard.actions.slides.title');
        $this->assertSame('slides', app(ParticipantJourney::class)->evaluate($r)['current']);

        $this->as(Role::ROLE_PESERTA, 'oral')->get(route('portal.participant.dashboard'))->assertOk()
            ->assertSee($title)->assertSee(__('asic-nav.todo'))->assertSee('/participant/files/full-paper?id_registration='.$r->id_registration, false);
        $this->get(route('portal.participant.attendance'))->assertOk()->assertSee(__('asic-participant.portal.slides.title'));

        $this->upload($r);
        $this->assertSame('reregistration', app(ParticipantJourney::class)->evaluate($r->fresh())['current']);
        $this->assertContains('portal.participant.full-paper', ParticipantJourney::doneMenus($r->participant));
        $this->get(route('portal.participant.dashboard'))->assertOk()->assertDontSee($title)->assertDontSee(__('asic-participant.portal.slides.title'));
        $this->get(route('portal.participant.attendance'))->assertOk()->assertDontSee(__('asic-participant.portal.slides.title'));
    }

    public function test_unpaid_poster_and_listener_are_not_asked(): void
    {
        foreach ([['unpaid', 'Menunggu Pembayaran', 'Oral Presenter'], ['poster', 'Terverifikasi', 'Poster Presenter'], ['listener', 'Terverifikasi', 'Listener']] as [$suffix, $payment, $type]) {
            $r = $this->presenter($suffix, $payment, $type);
            $this->assertNotSame('slides', app(ParticipantJourney::class)->evaluate($r)['current'], $suffix);
            $this->as(Role::ROLE_PESERTA, $suffix)->get(route('portal.participant.dashboard'))->assertOk()
                ->assertDontSee(__('asic-participant.portal.slides.title'))->assertDontSee(__('asic-participant.portal.dashboard.actions.slides.title'));
        }
        $this->travelTo('2027-07-30 08:00:00');
        $this->artisan('slides:remind')->assertOk();
        $this->assertArrayNotHasKey('slides_reminder', $this->kinds('unpaid') + $this->kinds('poster') + $this->kinds('listener'));
    }

    public function test_poster_presenter_brings_a_banner_and_uploads_nothing(): void
    {
        $poster = $this->presenter('banner', 'Terverifikasi', 'Poster Presenter');
        $oral = $this->presenter('lisan');
        $note = __('asic-participant.portal.full_paper.poster_note');
        $this->as(Role::ROLE_PESERTA, 'banner')->get(route('portal.participant.full-paper'))->assertOk()->assertSee($note)->assertDontSee('name="file"', false);
        $this->postJson("/api/registrations/{$poster->id_registration}/files", ['jenis_file' => 'Presentasi', 'file' => UploadedFile::fake()->create('a.pptx', 20)])->assertUnprocessable()->assertJsonFragment(['message' => $note]);
        $this->as(Role::ROLE_PESERTA, 'lisan')->get(route('portal.participant.full-paper'))->assertOk()->assertDontSee($note)->assertSee('name="file"', false);

        $ids = fn () => app(ParticipantDirectory::class)->query('presentations', [])->pluck('id_registration')->all();
        $this->assertSame([$oral->id_registration], $ids());
        $this->upload($poster);
        $this->assertEqualsCanonicalizing([$oral->id_registration, $poster->id_registration], $ids());
    }

    public function test_on_the_event_day_the_qr_comes_first_and_the_slide_card_stays(): void
    {
        $r = $this->presenter('hari');
        $this->travelTo('2027-08-01 07:00:00');
        $this->assertSame('reregistration', app(ParticipantJourney::class)->evaluate($r)['current']);
        $page = fn () => $this->as(Role::ROLE_PESERTA, 'hari')->get(route('portal.participant.dashboard'))->assertOk();
        $page()->assertSee(__('asic-participant.portal.slides.title'));

        $session = EventSession::create(['id_event' => $this->event->id_event, 'nama_sesi' => 'Paralel', 'waktu' => now(), 'waktu_selesai' => now()->addHour(), 'qr_token' => 'tok-s']);
        Attendance::create(['id_registration' => $r->id_registration, 'id_session' => $session->id_session, 'status_kehadiran' => 'Hadir', 'status_presentasi' => 'Sudah', 'tanggal_check_in' => now()]);
        $page()->assertDontSee(__('asic-participant.portal.slides.title'));
    }

    public function test_each_paper_is_asked_separately(): void
    {
        $first = $this->presenter('dua');
        $second = $this->presenter('dua2');
        $second->update(['id_participant' => $first->id_participant, 'id_parent' => $first->id_registration]);
        $second->abstractSubmission->update(['judul_abstrak' => 'Judul Abstrak Kedua']);
        $this->upload($first);

        $this->as(Role::ROLE_PESERTA, 'dua')->get(route('portal.participant.dashboard', ['id_registration' => $first->id_registration]))->assertOk()
            ->assertSee(__('asic-participant.portal.slides.title'))->assertSee('/participant/files/full-paper?id_registration='.$second->id_registration, false);
    }

    public function test_verified_payment_sends_the_request_and_mentions_it_in_the_email(): void
    {
        $r = $this->presenter('bayar', 'Menunggu Pembayaran');
        $invoice = Invoice::where('id_registration', $r->id_registration)->firstOrFail();
        $this->as(Role::ROLE_PESERTA, 'bayar')->postJson("/api/invoices/{$invoice->id_invoice}/payment-proofs", ['nominal_transfer' => 1000000, 'file_bukti' => UploadedFile::fake()->image('b.jpg')])->assertCreated();
        $this->as(Role::ROLE_BENDAHARA)->postJson('/api/payment-proofs/'.$invoice->paymentProofs()->value('id_payment_proof').'/verify', ['hasil_verifikasi' => 'Valid'])->assertOk();

        $this->assertSame(1, $this->kinds('bayar')['slides_request']);
        $user = $this->user(Role::ROLE_PESERTA, 'bayar');
        $mail = fn () => (string) (new StatusChanged('payment_valid', $r->id_registration, null, [], 'x'))->toMail($user)->render();
        $this->assertStringContainsString('/participant/files/full-paper', $mail());
        $this->assertStringContainsString('1 August 2027', $mail());
        $this->upload($r);
        $this->assertStringNotContainsString('/participant/files/full-paper', $mail());
    }

    public function test_reminder_goes_out_once_at_seven_and_two_days(): void
    {
        $this->presenter('ingat');
        $this->upload($this->presenter('sudah'));
        $count = fn () => $this->kinds('ingat')['slides_reminder'] ?? 0;
        foreach ([['2027-07-24', 0], ['2027-07-25', 1], ['2027-07-26', 1], ['2027-07-30', 2], ['2027-07-31', 2], ['2027-08-02', 2]] as [$day, $expected]) {
            $this->travelTo($day.' 08:00:00');
            $this->artisan('slides:remind')->assertOk();
            $this->assertSame($expected, $count(), $day);
        }
        $this->assertArrayNotHasKey('slides_reminder', $this->kinds('sudah'));
        $this->as(Role::ROLE_PESERTA, 'ingat')->getJson('/api/me/notifications')->assertOk()->assertJsonFragment(['kind' => 'slides_reminder']);
    }
}
