<?php

namespace Tests\Feature;

use App\Models\Participant;
use App\Models\Role;
use App\Models\UserAccount;
use App\Http\Controllers\DocumentTemplateController;
use App\Services\DocumentRenderer;
use App\Support\Countries;
use App\Support\FeeLabel;
use App\Support\MailGuard;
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
}
