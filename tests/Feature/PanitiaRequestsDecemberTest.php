<?php

namespace Tests\Feature;

use App\Http\Controllers\DocumentTemplateController;
use App\Models\AddOn;
use App\Models\Invoice;
use App\Models\Participant;
use App\Models\Role;
use App\Models\UserAccount;
use App\Services\DocumentRenderer;
use App\Support\Countries;
use App\Support\FeeLabel;
use App\Support\MailGuard;
use App\Support\PersonName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Permintaan panitia setelah serah terima (Des 2026). */
class PanitiaRequestsDecemberTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
    }

    private function registerPayload(array $o = []): array
    {
        return $o + ['full_name' => 'Calon Peserta', 'email' => 'calon@example.test', 'password' => 'QaTest#2026', 'password_confirmation' => 'QaTest#2026', 'country' => 'Indonesia', 'agree_terms' => true];
    }

    public function test_country_list_contains_common_countries(): void
    {
        foreach (['Indonesia', 'Malaysia', 'Japan', 'United States', 'Netherlands'] as $country) {
            $this->assertTrue(Countries::isValid($country), $country);
        }
        $this->assertSame('ID', Countries::codeFor('Indonesia'));
        $this->assertFalse(Countries::isValid('International'));
    }

    public function test_registration_rejects_country_outside_the_list(): void
    {
        $this->postJson('/api/register', $this->registerPayload(['country' => 'Indonesa']))
            ->assertUnprocessable()->assertJsonValidationErrors('country');
        $this->postJson('/api/register', $this->registerPayload(['country' => 'Malaysia']))->assertCreated();
        $this->assertSame('Malaysia', Participant::whereHas('userAccount', fn ($q) => $q->where('email', 'calon@example.test'))->value('country'));
    }

    public function test_register_page_uses_country_select_and_institution_picker(): void
    {
        $this->get(route('auth.participant.register'))->assertOk()
            ->assertSee('<select name="country"', false)
            ->assertSee('data-code="MY"', false)
            ->assertSee('institutionPicker', false);
    }

    public function test_university_data_file_is_valid_and_contains_unand(): void
    {
        $list = json_decode(file_get_contents(public_path('data/universities.json')), true);
        $this->assertIsArray($list);
        $this->assertGreaterThan(9000, count($list));
        $this->assertContains(['Universitas Andalas', 'ID'], $list);
    }

    public function test_profile_keeps_legacy_country_but_rejects_new_free_text(): void
    {
        $user = $this->user(Role::ROLE_PESERTA, 'legacy');
        Participant::create(['id_user' => $user->id_user, 'first_name' => 'Lama', 'country' => 'International']);
        $payload = ['first_name' => 'Lama', 'country' => 'International'];
        $this->actingAs($user, 'sanctum')->putJson('/api/me/profile', $payload)->assertOk();
        $this->actingAs($user, 'sanctum')->putJson('/api/me/profile', ['country' => 'Atlantis'] + $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('country');
        $this->actingAs($user, 'sanctum')->putJson('/api/me/profile', ['country' => 'Japan'] + $payload)->assertOk();
        $this->assertSame('Japan', UserAccount::find($user->id_user)->participant->country);
    }

    public function test_emails_are_english_for_every_country(): void
    {
        $this->assertSame('en', MailGuard::localeForCountry('Indonesia'));
        $this->assertSame('en', MailGuard::localeForCountry('Malaysia'));
    }

    public function test_fee_labels_are_english_including_legacy_rows(): void
    {
        $this->assertSame('Registration Fee – Regular (Onsite)', FeeLabel::registration('Regular', 'Luring'));
        $this->assertSame('Registration Fee – Student (Online)', FeeLabel::english('Biaya Registrasi Student (Daring)'));
        $this->assertSame('Publication: Proceedings', FeeLabel::english('Publikasi: Prosiding'));
        $this->assertSame('Publication: None', FeeLabel::english('Publikasi: Tidak'));
        $this->assertSame('Discount', FeeLabel::english('Potongan Harga'));
        $this->assertSame('Add-on: Field trip', FeeLabel::english('Add-on: Field trip'));
    }

    public function test_receipt_and_certificate_have_no_indonesian_labels(): void
    {
        $renderer = app(DocumentRenderer::class);
        $receipt = $renderer->html('Receipt', DocumentTemplateController::sampleContext('052/SM/4th ASIC/2027'));
        $this->assertStringContainsString('Received From', $receipt);
        foreach (['Kuitansi', 'Sudah terima', 'Banyaknya Uang', 'Untuk Pembayaran'] as $id) {
            $this->assertStringNotContainsString($id, $receipt);
        }
        $cert = $renderer->html('Sertifikat', ['certificate_lang' => 'id'] + DocumentTemplateController::sampleContext('001/CERT'));
        $this->assertStringContainsString('CERTIFICATE', $cert);
        $this->assertStringNotContainsString('SERTIFIKAT', $cert);
    }

    public function test_name_splitter_separates_titles(): void
    {
        $this->assertSame(['prefix' => 'Prof. Dr. Ir.', 'given' => 'Ahmad Fauzi', 'suffix' => 'S.P., M.Si.'], PersonName::split('Prof. Dr. Ir. Ahmad Fauzi, S.P., M.Si.'));
        $this->assertSame(['prefix' => null, 'given' => 'John Smith', 'suffix' => 'PhD'], PersonName::split('John Smith PhD'));
        $this->assertSame(['prefix' => null, 'given' => 'Jack Ma', 'suffix' => null], PersonName::split('Jack Ma'));
        $this->assertSame(['prefix' => null, 'given' => 'Budi', 'suffix' => null], PersonName::split('Budi'));
        $this->assertSame('Dr. Rina Wulandari, M.Si.', PersonName::format('Dr.', 'Rina', 'Wulandari', 'M.Si.'));
    }

    public function test_register_splits_full_name_into_titles(): void
    {
        $this->postJson('/api/register', $this->registerPayload(['full_name' => 'Prof. Dr. Ahmad Fauzi Rahman, S.P., M.Si.']))->assertCreated();
        $p = UserAccount::where('email', 'calon@example.test')->first()->participant;
        $this->assertSame(['Prof. Dr.', 'Ahmad', 'Fauzi Rahman', 'S.P., M.Si.'], [$p->prefix, $p->first_name, $p->last_name, $p->suffix]);
        $this->assertSame('Prof. Dr. Ahmad Fauzi Rahman, S.P., M.Si.', $p->full_name);
    }

    public function test_register_uses_confirmed_split_from_form(): void
    {
        $base = $this->registerPayload(['full_name' => 'Ir Siti Aminah MP', 'prefix' => 'Ir.', 'name_given' => 'Siti Aminah', 'suffix' => 'M.P.']);
        $this->postJson('/api/register', $base)->assertUnprocessable()->assertJsonValidationErrors('name_confirmed');
        $this->postJson('/api/register', $base + ['name_confirmed' => '1'])->assertCreated();
        $this->assertSame('Ir. Siti Aminah, M.P.', UserAccount::where('email', 'calon@example.test')->first()->participant->full_name);
    }

    public function test_register_page_shows_name_confirmation(): void
    {
        $this->get(route('auth.participant.register'))->assertOk()
            ->assertSee('nameSplitter', false)->assertSee('name="name_confirmed"', false)->assertSee('name="suffix"', false);
    }

    public function test_profile_can_edit_title_after_name(): void
    {
        $user = $this->user(Role::ROLE_PESERTA, 'gelar');
        Participant::create(['id_user' => $user->id_user, 'first_name' => 'Rina', 'country' => 'Indonesia']);
        $this->actingAs($user, 'sanctum')->putJson('/api/me/profile', ['prefix' => 'Prof. Dr. Ir.', 'first_name' => 'Rina', 'last_name' => 'Wulandari', 'suffix' => 'S.P., M.Si., Ph.D.', 'country' => 'Indonesia'])->assertOk()
            ->assertJsonPath('data.participant.full_name', 'Prof. Dr. Ir. Rina Wulandari, S.P., M.Si., Ph.D.');
    }

    public function test_treasurer_manages_field_trip_with_idr_and_usd_fee(): void
    {
        $id = $this->as(Role::ROLE_BENDAHARA)->postJson('/api/add-ons', ['id_event' => $this->event->id_event, 'nama_add_on' => 'Field Trip 11 June 2027', 'harga' => null, 'harga_usd' => null])
            ->assertCreated()->json('data.id_add_on');
        $this->getJson('/api/public/add-ons')->assertOk()->assertJsonPath('data.0.nama_add_on', 'Field Trip 11 June 2027');
        $this->as(Role::ROLE_BENDAHARA)->patchJson('/api/add-ons/'.$id, ['harga' => 350000, 'harga_usd' => 25])->assertOk();
        $this->assertSame(25.0, AddOn::find($id)->priceFor('USD'));
        $this->as(Role::ROLE_PESERTA, 'x')->postJson('/api/add-ons', ['id_event' => $this->event->id_event, 'nama_add_on' => 'X'])->assertForbidden();
    }

    public function test_field_trip_is_added_to_registration_in_participant_currency(): void
    {
        $this->fee(['registration_type' => 'Regular', 'attendance_mode' => 'Luring', 'tujuan_publikasi' => 'Tidak', 'mata_uang' => 'USD', 'amount' => 150, 'discount' => 0]);
        $trip = AddOn::create(['id_event' => $this->event->id_event, 'nama_add_on' => 'Field Trip', 'harga' => 350000, 'harga_usd' => 25, 'status' => 'Aktif']);
        Participant::create(['id_user' => $this->user(Role::ROLE_PESERTA, 'jp')->id_user, 'first_name' => 'Aiko', 'last_name' => 'Tanaka', 'country' => 'Japan']);
        $id = $this->as(Role::ROLE_PESERTA, 'jp')->postJson('/api/registrations', [
            'id_event' => $this->event->id_event, 'id_period' => $this->period->id_period, 'registration_type' => 'Regular',
            'attendance_mode' => 'Luring', 'participation_type' => 'Listener', 'publication_option' => 'Tidak',
            'add_ons' => [['id_add_on' => $trip->id_add_on, 'jumlah' => 1]],
        ])->assertCreated()->json('data.id_registration');
        $invoice = Invoice::where('id_registration', $id)->with('invoiceDetails')->firstOrFail();
        $this->assertSame(175.0, (float) $invoice->total_tagihan);
        $this->assertContains('Add-on: Field Trip', $invoice->invoiceDetails->pluck('jenis_biaya')->all());
    }

    public function test_inactive_or_other_event_add_on_is_rejected(): void
    {
        $this->fee(['attendance_mode' => 'Daring', 'tujuan_publikasi' => 'Tidak', 'discount' => 0]);
        $trip = AddOn::create(['id_event' => $this->event->id_event, 'nama_add_on' => 'Field Trip', 'harga' => 350000, 'status' => 'Tidak Aktif']);
        Participant::create(['id_user' => $this->user(Role::ROLE_PESERTA, 'id1')->id_user, 'first_name' => 'Rina', 'country' => 'Indonesia']);
        $this->as(Role::ROLE_PESERTA, 'id1')->postJson('/api/registrations', [
            'id_event' => $this->event->id_event, 'id_period' => $this->period->id_period, 'registration_type' => 'Regular',
            'attendance_mode' => 'Daring', 'participation_type' => 'Listener', 'publication_option' => 'Tidak',
            'add_ons' => [['id_add_on' => $trip->id_add_on, 'jumlah' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('add_ons.0.id_add_on');
    }
}
