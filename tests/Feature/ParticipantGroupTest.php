<?php

namespace Tests\Feature;

use App\Models\CommunicationChannel;
use App\Models\ContactPerson;
use App\Models\Invoice;
use App\Models\Registration;
use App\Models\Role;
use App\Notifications\StatusChanged;
use App\Notifications\WelcomeParticipant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Grup WhatsApp khusus peserta resmi dan kontak WhatsApp panitia untuk pendaftar baru. */
class ParticipantGroupTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    private const LINK = 'https://chat.whatsapp.com/UjiRahasia123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
        CommunicationChannel::create(['id_event' => $this->event->id_event, 'nama_kanal' => 'Grup Peserta', 'jenis_kanal' => 'WhatsApp', 'url' => self::LINK, 'status' => 'Aktif']);
    }

    private function invoice(Registration $r, string $status): Invoice
    {
        $fee = $this->fee();

        return Invoice::create(['id_registration' => $r->id_registration, 'id_fee' => $fee->id_fee, 'nomor_invoice' => 'INV-'.$r->id_registration, 'tanggal_invoice' => now(), 'tanggal_jatuh_tempo' => now()->addWeek(), 'total_tagihan' => 1400000, 'mata_uang' => 'IDR', 'status_pembayaran' => $status]);
    }

    public function test_group_link_never_reaches_visitors(): void
    {
        foreach (['/', '/contact'] as $url) {
            $this->get($url)->assertOk()->assertDontSee(self::LINK);
        }
        $this->getJson("/api/public/events/{$this->event->id_event}/communication-channels")->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_group_appears_only_after_acceptance_and_verified_payment(): void
    {
        $r = $this->registration('grup');
        $abstract = $this->abstractFor($r);
        $see = function (bool $visible): void {
            foreach (['/participant/dashboard', '/participant/payment/checkout'] as $url) {
                $page = $this->as(Role::ROLE_PESERTA, 'grup')->get($url)->assertOk();
                $visible ? $page->assertSee(self::LINK) : $page->assertDontSee(self::LINK);
            }
            $this->as(Role::ROLE_PESERTA, 'grup')->getJson('/api/communication-channels')->assertOk()->assertJsonCount($visible ? 1 : 0, 'data');
        };

        $see(false);
        $abstract->update(['status_abstrak' => 'Diterima']);
        $invoice = $this->invoice($r, 'Menunggu Verifikasi');
        $see(false);
        $invoice->update(['status_pembayaran' => 'Terverifikasi']);
        $see(true);
        $r->update(['registration_status' => 'Dibatalkan']);
        $see(false);

        $this->as(Role::ROLE_SEKRETARIAT)->getJson('/api/communication-channels')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_confirmation_email_contains_the_group_only_for_confirmed_participants(): void
    {
        $r = $this->registration('surat', ['participation_type' => 'Listener']);
        $invoice = $this->invoice($r, 'Menunggu Pembayaran');
        $mail = fn (string $kind) => (string) (new StatusChanged($kind, $r->id_registration, '/participant/documents', [], 'uji'))->toMail($this->user(Role::ROLE_PESERTA, 'surat'))->render();

        $this->assertStringNotContainsString(self::LINK, $mail('loa_issued'));
        $invoice->update(['status_pembayaran' => 'Terverifikasi']);
        $this->assertStringContainsString(self::LINK, $mail('payment_valid'));
        $this->assertStringNotContainsString(self::LINK, $mail('certificate_issued'));
    }

    public function test_new_participants_can_reach_the_committee_on_whatsapp(): void
    {
        ContactPerson::create(['id_event' => $this->event->id_event, 'nama' => 'Narahubung Uji', 'peran_id' => 'Ketua', 'peran_en' => 'Chair', 'whatsapp' => '0812-0000-1111', 'status' => 'Dipublikasikan']);
        $user = $this->user(Role::ROLE_PESERTA, 'baru');

        $this->as(Role::ROLE_PESERTA, 'baru')->get('/participant/dashboard')->assertOk()->assertSee('https://wa.me/6281200001111?text=', false)->assertSee('Narahubung Uji');
        $this->app['auth']->forgetGuards();
        $this->get('/contact')->assertOk()->assertSee('https://wa.me/6281200001111', false);
        $this->get('/email/code')->assertOk()->assertSee('https://wa.me/6281200001111', false);
        $this->assertStringContainsString('https://wa.me/6281200001111', (string) (new WelcomeParticipant('123456'))->toMail($user)->render());
    }
}
