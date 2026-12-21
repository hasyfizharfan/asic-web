<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Invoice;
use App\Models\IssuedDocument;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationFee;
use App\Models\RegistrationPeriod;
use App\Models\Role;
use App\Services\OverdueInvoiceProcessor;
use App\Services\SeminarRegistrar;
use App\Support\Currency;
use App\Support\DateTimeline;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Data resmi panitia (proposal & TOR Des 2026): tarif presenter/non-presenter, peserta gratis, dan isi beranda. */
class OfficialContentTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    private Event $live;

    private RegistrationPeriod $earlyBird;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-21 10:00', 'Asia/Jakarta'));
        Storage::fake('public');
        Storage::fake('local');
        Notification::fake();
        $this->seed([RoleSeeder::class, RolePermissionSeeder::class]);
        $this->artisan('asic:demo-landing')->assertSuccessful();
        $this->artisan('asic:official-content')->assertSuccessful();
        $this->live = Event::where('status_event', 'Aktif')->sole();
        $this->earlyBird = RegistrationPeriod::where('nama_periode', 'Early Bird')->sole();
    }

    private function register(string $type, string $mode, string $category = 'Regular', string $country = 'Indonesia', string $publication = 'Tidak'): Registration
    {
        $participant = Participant::create(['id_user' => $this->user(Role::ROLE_PESERTA, '.'.uniqid())->id_user, 'first_name' => 'Budi', 'country' => $country]);

        return app(SeminarRegistrar::class)->create($participant, [
            'id_event' => $this->live->id_event, 'id_period' => $this->earlyBird->id_period, 'registration_type' => $category,
            'attendance_mode' => $mode, 'participation_type' => $type, 'publication_option' => $publication,
        ]);
    }

    public function test_landing_strikes_the_regular_price_only_while_early_bird_is_cheaper(): void
    {
        $this->artisan('asic:official-content')->assertSuccessful();
        $cards = $this->get('/')->assertOk()->viewData('feeCards');
        $was = fn (string $mode, string $key, string $currency) => $cards[$mode][$key][$currency]['was'];
        $this->assertSame([Currency::format(2500000, 'IDR'), Currency::format(150, 'USD')], [$was('Luring', 'general', 'IDR'), $was('Luring', 'general', 'USD')]);
        $this->assertSame(Currency::format(1000000, 'IDR'), $was('Luring', 'student', 'IDR'));
        // Tarif tetap dan gratis tidak punya harga coret.
        $this->assertSame([null, null, null], [$was('Luring', 'listener', 'IDR'), $was('Daring', 'presenter', 'USD'), $was('Daring', 'listener', 'IDR')]);

        $this->travelTo('2027-06-01');
        $cards = $this->get('/')->assertOk()->viewData('feeCards');
        $this->assertNull($cards['Luring']['general']['IDR']['was']);
        $this->assertSame(Currency::format(2500000, 'IDR'), $cards['Luring']['general']['IDR']['current']['base']);
    }

    public function test_official_fees_follow_the_terms_of_reference(): void
    {
        $price = fn (string $period, string $type, string $category, string $mode, string $currency, string $publication = 'Tidak') => (float) RegistrationFee::match([
            'id_event' => $this->live->id_event, 'id_period' => RegistrationPeriod::where('nama_periode', $period)->value('id_period'), 'registration_type' => $category,
            'attendance_mode' => $mode, 'tujuan_publikasi' => $publication, 'mata_uang' => $currency,
        ], $type)?->finalAmount();

        $this->assertSame([1250000.0, 70.0, 2500000.0, 150.0], [
            $price('Early Bird', 'Oral Presenter', 'Regular', 'Luring', 'IDR'), $price('Early Bird', 'Poster Presenter', 'Regular', 'Luring', 'USD'),
            $price('Regular', 'Oral Presenter', 'Regular', 'Luring', 'IDR'), $price('Regular', 'Oral Presenter', 'Regular', 'Luring', 'USD'),
        ]);
        $this->assertSame([500000.0, 55.0], [$price('Early Bird', 'Oral Presenter', 'Student', 'Luring', 'IDR'), $price('Regular', 'Oral Presenter', 'Student', 'Luring', 'USD')]);
        $this->assertSame([200000.0, 15.0], [$price('Early Bird', 'Oral Presenter', 'Student', 'Daring', 'IDR'), $price('Regular', 'Oral Presenter', 'Regular', 'Daring', 'USD')]);
        $this->assertSame([750000.0, 45.0], [$price('Early Bird', 'Listener', 'Student', 'Luring', 'IDR'), $price('Regular', 'Listener', 'Regular', 'Luring', 'USD')]);
        $this->assertSame(4750000.0, $price('Early Bird', 'Oral Presenter', 'Regular', 'Luring', 'IDR', 'Prosiding'));
        $this->assertFalse(RegistrationFee::where('jenis_peserta', 'Listener')->where('tujuan_publikasi', '!=', 'Tidak')->exists());
    }

    public function test_onsite_listener_pays_the_listener_fee(): void
    {
        $invoice = Invoice::where('id_registration', $this->register('Listener', 'Luring', 'Student')->id_registration)->sole();
        $this->assertSame([750000.0, 'Menunggu Pembayaran'], [(float) $invoice->total_tagihan, $invoice->status_pembayaran]);
    }

    public function test_online_listener_is_free_and_never_asked_to_pay(): void
    {
        $registration = $this->register('Listener', 'Daring');
        $invoice = Invoice::where('id_registration', $registration->id_registration)->sole();
        $this->assertSame([0.0, 'Terverifikasi'], [(float) $invoice->total_tagihan, $invoice->status_pembayaran]);
        $documents = IssuedDocument::where('id_registration', $registration->id_registration)->pluck('jenis_dokumen')->all();
        $this->assertSame(['LOA'], $documents);

        // Lewat jatuh tempo pun tidak dibatalkan.
        $this->travel(30)->days();
        app(OverdueInvoiceProcessor::class)->processAll();
        $this->assertSame('Terverifikasi', $invoice->fresh()->status_pembayaran);
        $this->assertSame('Terdaftar', $registration->fresh()->registration_status);
    }

    public function test_listener_cannot_choose_publication_in_the_signup_form(): void
    {
        $open = fn (string $type, string $publication) => app(SeminarRegistrar::class)->isOpen([
            'id_event' => $this->live->id_event, 'id_period' => $this->earlyBird->id_period, 'registration_type' => 'Regular',
            'attendance_mode' => 'Luring', 'participation_type' => $type, 'publication_option' => $publication,
        ], 'IDR');
        $this->assertTrue($open('Oral Presenter', 'Prosiding'));
        $this->assertTrue($open('Listener', 'Tidak'));
        $this->assertFalse($open('Listener', 'Prosiding'));
    }

    public function test_overdue_early_bird_moves_to_the_regular_fee_of_the_same_group(): void
    {
        $fee = RegistrationFee::match(['id_event' => $this->live->id_event, 'id_period' => $this->earlyBird->id_period, 'registration_type' => 'Regular', 'attendance_mode' => 'Luring', 'tujuan_publikasi' => 'Tidak', 'mata_uang' => 'IDR'], 'Oral Presenter');
        $registration = $this->register('Oral Presenter', 'Luring');
        $invoice = Invoice::create(['id_registration' => $registration->id_registration, 'id_fee' => $fee->id_fee, 'nomor_invoice' => 'X/1', 'tanggal_invoice' => now(), 'tanggal_jatuh_tempo' => now()->addDays(7), 'total_tagihan' => 1250000, 'mata_uang' => 'IDR', 'status_pembayaran' => 'Menunggu Pembayaran']);
        $this->assertSame(2500000.0, (float) app(OverdueInvoiceProcessor::class)->laterFee($invoice)->amount);
    }

    public function test_treasurer_can_add_listener_fee_next_to_presenter_fee(): void
    {
        $period = RegistrationPeriod::create(['id_event' => $this->live->id_event, 'nama_periode' => 'Onsite', 'tanggal_mulai' => '2027-08-03', 'tanggal_selesai' => '2027-08-04', 'status_periode' => 'Tidak Aktif']);
        $payload = ['id_event' => $this->live->id_event, 'id_period' => $period->id_period, 'registration_type' => 'Regular', 'attendance_mode' => 'Luring', 'tujuan_publikasi' => 'Tidak', 'amount' => 100, 'mata_uang' => 'IDR'];
        $this->as(Role::ROLE_BENDAHARA)->postJson('/api/registration-fees', $payload + ['jenis_peserta' => 'Presenter'])->assertCreated()->assertJsonPath('data.jenis_peserta', 'Presenter');
        $this->as(Role::ROLE_BENDAHARA)->postJson('/api/registration-fees', $payload + ['jenis_peserta' => 'Listener'])->assertCreated();
        $this->as(Role::ROLE_BENDAHARA)->postJson('/api/registration-fees', $payload + ['jenis_peserta' => 'Listener'])->assertUnprocessable();
        $this->as(Role::ROLE_BENDAHARA)->postJson('/api/registration-fees', $payload + ['jenis_peserta' => 'Lain'])->assertUnprocessable()->assertJsonValidationErrors('jenis_peserta');
    }

    public function test_landing_shows_official_data_and_publication_links(): void
    {
        $html = $this->withSession(['locale' => 'id'])->get('/')->assertOk()
            ->assertSee('3–4 Agustus 2027')->assertSee('Hotel Santika Premiere Padang')
            ->assertSee('Dr. Alim Setiawan Slamet')->assertDontSee('Fornara')->assertDontSee('Keynote Speaker 1')
            ->assertSee('Rp 1.250.000')->assertSee(__('asic-landing.v2.free', [], 'id'))
            ->assertSee('Dr. Nurwanita Ekasari Putri, S.P., M.Si.')->assertDontSee('Convention Hall')->assertDontSee('9–10 Juni')
            ->getContent();
        foreach (['issue/1755-1315/583/1', 'issue/1755-1315/1160/1', 'issue/1755-1315/1469/1', 'smujo.id/biodiv/issue/view/377', 'fspublishers.org', 'asianjab.com/showissue'] as $link) {
            $this->assertStringContainsString($link, $html);
        }
        // Nomor WA pribadi panitia tidak ikut tampil.
        $this->assertDoesNotMatchRegularExpression('/wa\.me\/|\+62[\s-]?8\d/', $html);
    }

    public function test_official_content_runs_once_and_survives_demo_removal(): void
    {
        $this->artisan('asic:official-content')->expectsOutputToContain('sudah pernah')->assertSuccessful();
        $count = fn () => [DB::table('speaker')->count(), DB::table('registration_fee')->count(), DB::table('important_date')->count()];
        $before = $count();
        $this->assertSame([10, 64, 16], array_map('intval', [$before[0], $before[1] - RegistrationFee::whereNotIn('id_period', RegistrationPeriod::whereIn('nama_periode', ['Early Bird', 'Regular'])->pluck('id_period'))->count(), $before[2]]));
        $this->artisan('asic:official-content', ['--force' => true])->assertSuccessful();
        $this->assertSame($before, $count());
        $this->artisan('asic:demo-landing', ['--remove' => true])->assertSuccessful();
        $this->assertSame(10, DB::table('speaker')->count());
        $this->assertSame('Aktif', $this->live->fresh()->status_event);
    }

    public function test_grouped_dates_share_one_segment_and_preparation_is_not_highlighted(): void
    {
        $row = fn (string $label, string $start, ?string $end = null) => (object) ['label_id' => $label, 'tanggal_mulai' => Carbon::parse($start), 'tanggal_selesai' => $end ? Carbon::parse($end) : null];
        $dates = collect([$row('Persiapan: A', '2027-01-01', '2027-01-10'), $row('Gelombang I: B', '2027-01-11', '2027-01-15'), $row('Gelombang I: C', '2027-01-16', '2027-01-20'), $row('Konferensi', '2027-02-01')]);
        $line = DateTimeline::build($dates, Carbon::parse('2027-01-06', DateTimeline::ZONE));
        $this->assertSame([1, 2, 1], array_map(fn ($i) => count($i['dates']), $line['items']));
        $this->assertEqualsWithDelta(0.5, $line['items'][0]['marker'], 0.001);
        $this->assertSame(['Gelombang I: B', 5], [$line['focus']['date']->label_id, $line['focus']['days']]);
        $this->assertSame(['Gelombang I', 'Pengiriman abstrak'], DateTimeline::split('Gelombang I: pengiriman abstrak'));
    }
}
