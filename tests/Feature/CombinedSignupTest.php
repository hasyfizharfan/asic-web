<?php

namespace Tests\Feature;

use App\Models\AddOn;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\Role;
use App\Models\UserAccount;
use App\Notifications\WelcomeParticipant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Daftar akun + Registrasi Seminar dalam satu formulir bertahap (Des 2026). */
class CombinedSignupTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    private const EMAIL = 'gabung@example.test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
        $this->fee(['tujuan_publikasi' => 'Tidak', 'amount' => 500000, 'discount' => 0]);
    }

    private function payload(array $seminar = [], array $o = []): array
    {
        return $o + [
            'full_name' => 'Dr. Rina Wulandari, M.Si.', 'email' => self::EMAIL, 'password' => 'QaTest#2026', 'password_confirmation' => 'QaTest#2026',
            'country' => 'Indonesia', 'agree_terms' => true,
            'seminar' => $seminar + [
                'id_event' => $this->event->id_event, 'id_period' => $this->period->id_period, 'registration_type' => 'Regular',
                'attendance_mode' => 'Luring', 'participation_type' => 'Listener', 'publication_option' => 'Tidak', 'add_ons' => [],
            ],
        ];
    }

    private function account(): UserAccount
    {
        return UserAccount::where('email', self::EMAIL)->firstOrFail();
    }

    public function test_registration_is_created_only_after_email_is_verified(): void
    {
        config(['asic.skip_reserved_email_domains' => false, 'asic.notify_email' => true, 'asic.require_email_verification' => true]);
        Notification::fake();
        $trip = AddOn::create(['id_event' => $this->event->id_event, 'nama_add_on' => 'Field Trip', 'harga' => 350000, 'status' => 'Aktif']);

        $response = $this->postJson('/api/register', $this->payload(['add_ons' => [['id_add_on' => $trip->id_add_on, 'jumlah' => 1]]]))
            ->assertCreated()->assertJsonPath('activation_link_required', true);
        $this->assertArrayNotHasKey('pending_registration', $response->json('data.participant'));
        $this->assertSame(0, Registration::count());

        $user = $this->account();
        $mail = (new WelcomeParticipant)->toMail($user);
        $this->assertStringContainsString(__('asic-notifications.welcome.next_seminar'), implode(' ', $mail->outroLines));

        $url = WelcomeParticipant::verificationUrl($user);
        $this->get($url)->assertRedirect(route('auth.email.verified'));
        $this->get(route('auth.email.verified'))->assertOk()->assertSee(__('asic-auth.wizard.after_listener'));

        $registration = Registration::with(['registrationAddOns', 'invoice'])->sole();
        $this->assertSame('Listener', $registration->participation_type);
        $this->assertSame(1, $registration->registrationAddOns->count());
        $this->assertSame(850000.0, (float) $registration->invoice->total_tagihan);

        // Tautan diklik dua kali: tidak dobel.
        $this->get($url)->assertRedirect();
        $this->assertSame(1, Registration::count());
    }

    public function test_period_closed_before_verification_falls_back_to_portal(): void
    {
        config(['asic.skip_reserved_email_domains' => false, 'asic.notify_email' => true, 'asic.require_email_verification' => true]);
        Notification::fake();
        $this->postJson('/api/register', $this->payload())->assertCreated();
        $this->period->update(['status_periode' => 'Tidak Aktif']);

        $this->get(WelcomeParticipant::verificationUrl($this->account()))->assertRedirect(route('auth.email.verified'));
        $this->get(route('auth.email.verified'))->assertOk()->assertSee(__('asic-auth.wizard.failed_note'));
        $this->assertSame(0, Registration::count());
        $this->assertNotNull($this->account()->email_verified_at);
    }

    public function test_registration_is_created_immediately_when_email_cannot_be_verified(): void
    {
        config(['asic.notify_email' => false]);
        $this->postJson('/api/register', $this->payload(['participation_type' => 'Oral Presenter']))
            ->assertCreated()->assertJsonPath('activation_link_required', false);
        $this->assertSame('Oral Presenter', Registration::sole()->participation_type);
        $this->assertNull($this->account()->participant->pending_registration);
    }

    public function test_seminar_choice_is_validated_before_account_is_created(): void
    {
        // Tidak ada tarif USD, jadi peserta luar negeri tidak bisa memilih kombinasi ini.
        $this->postJson('/api/register', $this->payload([], ['country' => 'Japan']))->assertUnprocessable()->assertJsonValidationErrors('seminar');
        $this->postJson('/api/register', $this->payload(['attendance_mode' => 'Daring']))->assertUnprocessable()->assertJsonValidationErrors('seminar');
        $this->postJson('/api/register', $this->payload(['participation_type' => 'Tamu']))->assertUnprocessable()->assertJsonValidationErrors('seminar.participation_type');
        $this->assertFalse(UserAccount::where('email', self::EMAIL)->exists());
    }

    public function test_seminar_part_can_be_skipped(): void
    {
        $payload = $this->payload();
        unset($payload['seminar']);
        $this->postJson('/api/register', $payload)->assertCreated();
        $this->assertSame(0, Registration::count());
        $this->assertNull(Participant::where('id_user', $this->account()->id_user)->sole()->pending_registration);
    }

    public function test_portal_rejects_period_of_another_event(): void
    {
        $other = $this->event->replicate()->fill(['nama_event' => 'Lain']);
        $other->save();
        Participant::create(['id_user' => $this->user(Role::ROLE_PESERTA, 'p')->id_user, 'first_name' => 'Budi', 'country' => 'Indonesia']);
        $this->as(Role::ROLE_PESERTA, 'p')->postJson('/api/registrations', ['id_event' => $other->id_event] + $this->payload()['seminar'])->assertUnprocessable();
    }

    public function test_event_title_stays_english_in_both_languages(): void
    {
        foreach (['id', 'en'] as $locale) {
            foreach ([route('portal.landing'), route('auth.participant.login'), route('auth.participant.register')] as $url) {
                $text = preg_replace('/\s+/', ' ', strip_tags($this->withSession(['locale' => $locale])->get($url)->assertOk()->getContent()));
                $this->assertStringContainsString('Agrifood System International Conference', $text, "$locale $url");
                $this->assertStringNotContainsString('Konferensi Internasional', $text, "$locale $url");
            }
        }
    }

    public function test_field_trip_is_only_for_onsite_participants(): void
    {
        $this->fee(['tujuan_publikasi' => 'Tidak', 'attendance_mode' => 'Daring', 'amount' => 300000, 'discount' => 0]);
        $trip = AddOn::create(['id_event' => $this->event->id_event, 'nama_add_on' => 'Field Trip 11 June 2027', 'harga' => 350000, 'status' => 'Aktif']);
        $items = [['id_add_on' => $trip->id_add_on, 'jumlah' => 1]];

        $this->getJson('/api/public/add-ons')->assertOk()->assertJsonPath('data.0.is_field_trip', true);
        $this->postJson('/api/register', $this->payload(['attendance_mode' => 'Daring', 'add_ons' => $items]))
            ->assertUnprocessable()->assertJsonValidationErrors('seminar');
        $this->assertSame(0, UserAccount::where('email', self::EMAIL)->count());
        $this->postJson('/api/register', $this->payload(['add_ons' => $items]))->assertCreated();
    }

    public function test_landing_shows_field_trip_fee_or_says_it_follows(): void
    {
        $this->withSession(['locale' => 'id'])->get('/')->assertOk()->assertSee(__('asic-landing.v2.fee_trip_soon', [], 'id'));

        AddOn::create(['id_event' => $this->event->id_event, 'nama_add_on' => 'Field trip', 'harga' => 350000, 'harga_usd' => 25, 'status' => 'Aktif']);
        $this->withSession(['locale' => 'id'])->get('/')->assertOk()
            ->assertDontSee(__('asic-landing.v2.fee_trip_soon', [], 'id'))->assertSee('350.000');
    }

    public function test_personal_email_and_missing_institution_are_accepted(): void
    {
        $this->postJson('/api/register', ['seminar' => null, 'affiliation' => null] + $this->payload([], ['email' => 'peserta@gmail.com']))->assertCreated();
        $this->assertNull(UserAccount::where('email', 'peserta@gmail.com')->firstOrFail()->participant->institution);
    }
}
