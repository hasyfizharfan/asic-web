<?php

namespace Tests\Feature;

use App\Models\ContactPerson;
use App\Models\ImportantDate;
use App\Models\Invoice;
use App\Models\Role;
use App\Notifications\StatusChanged;
use App\Services\PublicContent;
use App\Support\OfficialContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Permintaan setelah presentasi (Des 2026): perpanjangan disembunyikan sampai diumumkan, dan tombol tanya panitia. */
class AfterPresentationTest extends TestCase
{
    use BuildsAsicFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
        foreach ([['Sekretaris', 'Secretary', '081200001111'], ['Bendahara (pembayaran)', 'Treasurer (payments)', '081200002222']] as $i => [$id, $en, $wa]) {
            ContactPerson::create(['id_event' => $this->event->id_event, 'nama' => 'Kontak '.$i, 'peran_id' => $id, 'peran_en' => $en, 'whatsapp' => $wa, 'status' => 'Dipublikasikan', 'urutan' => $i]);
        }
    }

    private function date(string $label, string $start, string $end, string $status): ImportantDate
    {
        return ImportantDate::create(['id_event' => $this->event->id_event, 'label_id' => $label, 'label_en' => $label, 'tanggal_mulai' => $start, 'tanggal_selesai' => $end, 'status' => $status, 'urutan' => 1]);
    }

    public function test_extension_dates_stay_hidden_until_the_committee_announces_them(): void
    {
        $this->date('Early Bird: Pengiriman abstrak', '2027-02-07', '2027-03-14', 'Dipublikasikan');
        $this->date('Perpanjangan: Pengiriman abstrak', '2027-04-08', '2027-05-08', 'Draft');
        $this->date('Perpanjangan: LoA dan invoice', '2027-05-09', '2027-05-16', 'Draft');
        $labels = fn () => app(PublicContent::class)->importantDates($this->event)->pluck('label_id')->all();
        $this->assertSame(['Early Bird: Pengiriman abstrak'], $labels());

        $url = '/api/content/important-dates/extension';
        $payload = ['id_event' => $this->event->id_event, 'visible' => true];
        $this->as(Role::ROLE_PESERTA)->patchJson($url, $payload)->assertForbidden();
        $this->as(Role::ROLE_SEKRETARIAT)->patchJson($url, $payload)->assertOk()->assertJsonPath('warning', null);
        $this->assertCount(3, $labels());

        $this->as(Role::ROLE_SEKRETARIAT)->patchJson($url, ['visible' => false] + $payload)->assertOk();
        $this->assertSame(['Early Bird: Pengiriman abstrak'], $labels());

        // Pendaftaran tutup sebelum batas yang diumumkan: panitia diingatkan.
        $this->period->update(['tanggal_selesai' => '2027-05-01']);
        $this->assertStringContainsString('2027', (string) $this->as(Role::ROLE_SEKRETARIAT)->patchJson($url, $payload)->assertOk()->json('warning'));
    }

    public function test_extension_trigger_needs_prepared_dates(): void
    {
        $this->as(Role::ROLE_SEKRETARIAT)->patchJson('/api/content/important-dates/extension', ['id_event' => $this->event->id_event, 'visible' => true])->assertUnprocessable();
    }

    public function test_official_dates_no_longer_use_wave_wording(): void
    {
        $text = json_encode(OfficialContent::DATES);
        foreach (['Waiver', '(Extension)', 'Gelombang', 'Wave '] as $word) {
            $this->assertStringNotContainsString($word, $text);
        }
    }

    public function test_migration_renames_existing_dates_and_can_be_reversed(): void
    {
        $one = $this->date('Gelombang I (Waiver): LoA dan invoice', '2027-03-15', '2027-03-31', 'Dipublikasikan');
        $two = $this->date('Gelombang II (Extension): LoA dan invoice', '2027-05-09', '2027-05-16', 'Dipublikasikan');
        $other = $this->date('Publikasi: Pemrosesan naskah', '2027-08-12', '2027-11-12', 'Dipublikasikan');
        $migration = require database_path('migrations/2026_12_23_100001_rename_date_groups_and_hide_extension.php');
        $migration->up();
        $this->assertSame(['Early Bird: LoA dan invoice', 'Dipublikasikan'], [$one->fresh()->label_id, $one->fresh()->status]);
        $this->assertSame(['Perpanjangan: LoA dan invoice', 'Draft'], [$two->fresh()->label_id, $two->fresh()->status]);
        $this->assertSame('Publikasi: Pemrosesan naskah', $other->fresh()->label_id);
        $migration->down();
        $this->assertSame(['Gelombang II (Extension): LoA dan invoice', 'Dipublikasikan'], [$two->fresh()->label_id, $two->fresh()->status]);
    }

    public function test_rejected_payment_offers_the_treasurer_and_rejected_abstract_the_secretary(): void
    {
        $reg = $this->registration('ask');
        $abstract = $this->abstractFor($reg);
        $user = $this->user(Role::ROLE_PESERTA, 'ask');
        $page = fn () => $this->actingAs($user, 'sanctum')->withSession(['locale' => 'id'])->get(route('portal.participant.dashboard'))->assertOk();
        // Tidak ada masalah: tombol tanya cepat tidak muncul.
        $page()->assertDontSee('Tanya Bendahara')->assertDontSee('Tanya Sekretariat');

        $abstract->update(['status_abstrak' => 'Ditolak']);
        $page()->assertSee('Tanya Sekretariat')->assertSee('https://wa.me/6281200001111?text=', false);

        $abstract->update(['status_abstrak' => 'Diterima']);
        $fee = $this->fee();
        Invoice::create(['id_registration' => $reg->id_registration, 'id_fee' => $fee->id_fee, 'nomor_invoice' => 'INV/7', 'tanggal_invoice' => now(), 'tanggal_jatuh_tempo' => now()->addWeek(), 'total_tagihan' => 100000, 'status_pembayaran' => 'Ditolak']);
        $page()->assertSee('Tanya Bendahara')->assertSee('https://wa.me/6281200002222?text=', false)->assertSee(rawurlencode('INV/7'), false);
    }

    public function test_ask_link_falls_back_to_email_and_is_in_the_rejection_email(): void
    {
        $reg = $this->registration('mail');
        $mail = fn (string $kind) => (string) (new StatusChanged($kind, $reg->id_registration, null, ['reason' => 'buram'], 'uji'))->locale('id')->toMail($this->user(Role::ROLE_PESERTA, 'mail'))->render();
        $this->assertStringContainsString('https://wa.me/6281200002222', $mail('payment_invalid'));
        $this->assertStringNotContainsString('https://wa.me/', $mail('receipt_issued'));
        ContactPerson::query()->update(['whatsapp' => null, 'email' => 'panitia@example.test']);
        $this->assertStringContainsString('mailto:panitia@example.test?subject=', $mail('payment_invalid'));
    }

    public function test_participant_pages_with_ask_buttons_render(): void
    {
        $this->registration('pages');
        foreach (['payment.checkout', 'abstract', 'certificate', 'refund'] as $page) {
            $this->actingAs($this->user(Role::ROLE_PESERTA, 'pages'), 'sanctum')->get(route('portal.participant.'.$page))->assertOk()->assertSee('wa.me', false);
        }
    }
}
