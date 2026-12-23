<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\EventSession;
use App\Models\Invoice;
use App\Models\IssuedDocument;
use App\Models\Registration;
use App\Models\RegistrationFee;
use App\Models\Role;
use App\Services\DocumentRenderer;
use App\Support\ParticipantJourney;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Sertifikat terbit serentak pada waktu rilis (bawaan: sehari setelah acara, 16.00 WIB). Event uji: 1–3 Agustus 2027. */
class CertificateReleaseTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    private EventSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
        Mail::fake();
        $this->travelTo('2027-08-03 17:00:00');
        $this->session = EventSession::create(['id_event' => $this->event->id_event, 'nama_sesi' => 'Penutupan', 'waktu' => now(), 'waktu_selesai' => now()->addHour(), 'qr_token' => 'tok-r']);
    }

    private function attended(string $suffix, string $type = 'Listener', ?string $presented = null): Registration
    {
        $r = $this->registration($suffix, ['participation_type' => $type]);
        if ($type !== 'Listener') {
            $this->abstractFor($r, ['status_abstrak' => 'Diterima']);
        }
        Invoice::updateOrCreate(['id_registration' => $r->id_registration], ['id_fee' => (RegistrationFee::first() ?? $this->fee())->id_fee, 'nomor_invoice' => 'INV-'.$suffix, 'tanggal_invoice' => now(), 'tanggal_jatuh_tempo' => now(), 'total_tagihan' => 1, 'mata_uang' => 'IDR', 'status_pembayaran' => 'Terverifikasi']);
        Attendance::create(['id_registration' => $r->id_registration, 'id_session' => $this->session->id_session, 'status_kehadiran' => 'Hadir', 'status_presentasi' => $presented ?? 'Belum', 'tanggal_check_in' => now()]);

        return $r->fresh();
    }

    private function holders(): array
    {
        return IssuedDocument::where('jenis_dokumen', 'Sertifikat')->orderBy('id_registration')->pluck('id_registration')->all();
    }

    private function url(string $suffix = ''): string
    {
        return "/api/events/{$this->event->id_event}/certificate-release{$suffix}";
    }

    public function test_everyone_eligible_receives_the_certificate_at_the_release_time(): void
    {
        $listener = $this->attended('dengar');
        $presenter = $this->attended('tampil', 'Oral Presenter', 'Sudah');
        $late = $this->attended('telat', 'Oral Presenter');
        $absent = $this->registration('absen', ['participation_type' => 'Listener']);

        $this->travelTo('2027-08-04 15:59:00');
        $this->artisan('certificates:release')->assertOk();
        $this->assertSame([], $this->holders());

        $this->travelTo('2027-08-04 16:00:01');
        $this->artisan('certificates:release')->assertOk();
        $this->artisan('certificates:release')->assertOk();
        $this->assertSame([$listener->id_registration, $presenter->id_registration], $this->holders());
        $this->assertSame(1, $this->user(Role::ROLE_PESERTA, 'dengar')->notifications()->where('data->kind', 'certificate_issued')->count());

        Attendance::where('id_registration', $late->id_registration)->update(['status_presentasi' => 'Sudah']);
        $this->artisan('certificates:release')->assertOk();
        $this->assertContains($late->id_registration, $this->holders());
        $this->assertNotContains($absent->id_registration, $this->holders());
    }

    public function test_nobody_can_issue_a_certificate_before_the_release(): void
    {
        $r = $this->attended('sabar');
        $api = "/api/registrations/{$r->id_registration}/certificate";
        foreach ([[Role::ROLE_PESERTA, 'sabar'], [Role::ROLE_SEKRETARIAT, 'staf'], [Role::ROLE_ADMIN, 'staf']] as [$role, $suffix]) {
            $this->as($role, $suffix)->postJson($api)->assertUnprocessable()->assertJsonPath('data.released', false)->assertJsonPath('data.eligible', true);
        }
        $this->assertSame([], $this->holders());
        $this->assertTrue(app(ParticipantJourney::class)->evaluate($r)['awaiting_release']);
        $this->as(Role::ROLE_PESERTA, 'sabar')->withSession(['locale' => 'id'])->get(route('portal.participant.dashboard'))->assertOk()->assertSee('Sertifikat terbit 4 Agustus 2027, 16.00 WIB');

        $this->travelTo('2027-08-04 16:00:01');
        $this->as(Role::ROLE_PESERTA, 'sabar')->postJson($api)->assertOk();
        $this->assertNull(app(ParticipantJourney::class)->evaluate($r->fresh())['current']);
    }

    public function test_committee_can_postpone_or_release_now(): void
    {
        $this->attended('dengar');
        $late = $this->attended('telat', 'Oral Presenter');
        $this->as(Role::ROLE_SEKRETARIAT, 'staf')->getJson($this->url())->assertOk()
            ->assertJsonPath('data.release_at', '2027-08-04T16:00')->assertJsonPath('data.released', false)->assertJsonPath('data.ready', 1)
            ->assertJsonPath('data.unmarked.0.id_registration', $late->id_registration)->assertJsonCount(1, 'data.unmarked');

        $this->putJson($this->url(), ['release_at' => '2027-08-01T10:00'])->assertUnprocessable()->assertJsonValidationErrors('release_at');
        $this->putJson($this->url(), ['release_at' => '2027-08-06T09:30'])->assertOk()->assertJsonPath('data.release_at', '2027-08-06T09:30');
        $this->travelTo('2027-08-05 12:00:00');
        $this->artisan('certificates:release')->assertOk();
        $this->assertSame([], $this->holders());

        $this->as(Role::ROLE_ADMIN, 'staf')->postJson($this->url('/now'))->assertOk()->assertJsonPath('data.released', true);
        $this->travel(1)->minutes();
        $this->artisan('certificates:release')->assertOk();
        $this->assertCount(1, $this->holders());
    }

    public function test_only_secretariat_and_admin_manage_the_release(): void
    {
        foreach ([Role::ROLE_PESERTA, Role::ROLE_BENDAHARA, Role::ROLE_TIM_ABSTRAK] as $role) {
            $this->as($role, 'lain')->getJson($this->url())->assertForbidden();
            $this->postJson($this->url('/now'))->assertForbidden();
            $this->putJson($this->url(), ['release_at' => '2027-08-06T09:30'])->assertForbidden();
        }
        $this->assertNull($this->event->fresh()->sertifikat_rilis_pada);
        $this->as(Role::ROLE_ADMIN, 'staf')->get(route('portal.admin.settings'))->assertOk()->assertSee('id="certificate-release"', false);
        $this->as(Role::ROLE_SEKRETARIAT, 'staf')->get(route('portal.secretariat.attendance'))->assertOk()->assertSee('id="certificate-release"', false);
    }

    public function test_a_broken_template_stops_early_and_is_retried(): void
    {
        foreach (range(1, 5) as $n) {
            $this->attended('r'.$n);
        }
        $this->travelTo('2027-08-04 17:00:00');
        $tries = 0;
        $this->mock(DocumentRenderer::class, function ($mock) use (&$tries): void {
            $mock->shouldReceive('render')->andReturnUsing(function () use (&$tries): string {
                $tries++;
                throw new \RuntimeException('templat rusak');
            });
        });
        $this->artisan('certificates:release')->assertOk();
        $this->assertSame(3, $tries);
        $this->assertSame([], $this->holders());

        $this->app->forgetInstance(DocumentRenderer::class);
        $this->app->offsetUnset(DocumentRenderer::class);
        $this->artisan('certificates:release')->assertOk();
        $this->assertCount(5, $this->holders());
    }
}
