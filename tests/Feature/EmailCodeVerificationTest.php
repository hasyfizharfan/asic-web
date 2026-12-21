<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\UserAccount;
use App\Notifications\WelcomeParticipant;
use App\Services\EmailVerifier;
use App\Support\DateTimeline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Verifikasi email dengan kode 6 angka dan posisi hari ini pada linimasa (permintaan Bang, Des 2026). */
class EmailCodeVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGIN = ['Origin' => 'http://127.0.0.1:8000', 'Referer' => 'http://127.0.0.1:8000/participant/register'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['asic.skip_reserved_email_domains' => false, 'asic.notify_email' => true, 'asic.require_email_verification' => true]);
        Notification::fake();
    }

    private function unverified(string $email = 'kode@example.test', string $role = Role::ROLE_PESERTA): UserAccount
    {
        $user = UserAccount::create(['id_role' => Role::firstOrCreate(['nama_role' => $role])->id_role, 'email' => $email, 'password' => 'QaTest#2026', 'status_akun' => 'Aktif']);
        $user->forceFill(['email_verified_at' => null])->save();

        return $user->load('role');
    }

    private function sendCode(UserAccount $user): string
    {
        $this->assertTrue(app(EmailVerifier::class)->send($user));

        return Notification::sent($user, WelcomeParticipant::class)->last()->code;
    }

    private function submit(string $email, string $code)
    {
        return $this->withHeaders(self::ORIGIN)->postJson('/api/email/verify-code', ['email' => $email, 'code' => $code]);
    }

    private function wrong(string $code): string
    {
        return $code === '111111' ? '222222' : '111111';
    }

    public function test_correct_code_verifies_the_email_and_opens_the_verified_page(): void
    {
        $user = $this->unverified();
        $code = $this->sendCode($user);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertNotSame($code, $user->fresh()->verification_code);
        $this->assertStringContainsString($code, (string) (new WelcomeParticipant($code))->toMail($user)->render());

        $this->submit('KODE@example.test', $code)->assertOk()->assertJsonPath('data.redirect_url', route('auth.email.verified'));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get(route('auth.email.verified'))->assertOk()->assertSee('kode@example.test');
    }

    public function test_code_stops_working_after_five_wrong_attempts(): void
    {
        $user = $this->unverified();
        $code = $this->sendCode($user);
        foreach (range(1, EmailVerifier::MAX_ATTEMPTS) as $n) {
            $this->submit($user->email, $this->wrong($code))->assertStatus(422);
        }
        $this->submit($user->email, $code)->assertStatus(422);
        $this->assertNull($user->fresh()->email_verified_at);

        // Kode baru mengganti yang lama dan mengembalikan jatah percobaan.
        $this->submit($user->email, $this->sendCode($user->fresh()))->assertOk();
    }

    public function test_code_expires_and_a_new_code_replaces_the_old_one(): void
    {
        $user = $this->unverified();
        $old = $this->sendCode($user);
        $new = $this->sendCode($user);
        if ($old !== $new) {
            $this->submit($user->email, $old)->assertStatus(422);
        }
        $this->travel(EmailVerifier::CODE_MINUTES + 1)->minutes();
        $this->submit($user->email, $new)->assertStatus(422);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_failure_message_does_not_reveal_accounts_and_staff_are_not_affected(): void
    {
        $user = $this->unverified();
        $code = $this->sendCode($user);
        $staff = $this->unverified('staf@example.test', Role::ROLE_BENDAHARA);
        $message = $this->submit($user->email, $this->wrong($code))->json('message');
        $this->assertSame($message, $this->submit('tidak.ada@example.test', '123456')->assertStatus(422)->json('message'));
        $this->submit($staff->email, $this->sendCode($staff))->assertStatus(422);
        $this->assertSame($message, $this->submit($staff->email, '123456')->json('message'));
        $this->submit($user->email, '12a456')->assertStatus(422)->assertJsonValidationErrors('code');
    }

    public function test_code_from_one_account_does_not_verify_another(): void
    {
        $first = $this->unverified('satu@example.test');
        $second = $this->unverified('dua@example.test');
        $this->sendCode($second);
        $code = $this->sendCode($first);
        $second->forceFill(['verification_code' => $first->fresh()->verification_code])->save();
        $this->submit($second->email, $code)->assertStatus(422);
        $this->assertNull($second->fresh()->email_verified_at);
    }

    public function test_code_emails_are_limited_per_account(): void
    {
        $user = $this->unverified();
        foreach (range(1, EmailVerifier::MAILS_PER_HOUR) as $n) {
            $this->sendCode($user);
        }
        $this->assertFalse(app(EmailVerifier::class)->send($user));
        Notification::assertSentToTimes($user, WelcomeParticipant::class, EmailVerifier::MAILS_PER_HOUR);
    }

    public function test_login_before_verification_leads_to_the_code_page(): void
    {
        $user = $this->unverified();
        $login = fn () => $this->withHeaders(self::ORIGIN)->postJson('/api/login', ['email' => $user->email, 'password' => 'QaTest#2026'])
            ->assertForbidden()->assertJsonPath('redirect_url', route('auth.email.code'))->assertJsonMissingPath('data');
        $login();
        $login(); // kode pertama masih berlaku: tidak dikirimi email lagi
        Notification::assertSentToTimes($user, WelcomeParticipant::class, 1);
        $this->get(route('auth.email.code'))->assertOk()->assertSee($user->email)->assertSee('data-code-input', false);
        $this->assertArrayNotHasKey('verification_code', $user->fresh()->toArray());
    }

    public function test_code_page_asks_for_the_email_when_opened_directly(): void
    {
        $this->get(route('auth.email.code'))->assertOk()->assertSee('x-model="email"', false);
    }

    public function test_timeline_places_today_between_the_right_dates(): void
    {
        $row = fn (string $start, ?string $end = null) => (object) ['tanggal_mulai' => Carbon::parse($start), 'tanggal_selesai' => $end ? Carbon::parse($end) : null];
        $dates = collect([$row('2027-01-11', '2027-01-15'), $row('2027-01-01', '2027-01-05'), $row('2027-01-21')]);
        $at = fn (string $day) => DateTimeline::build($dates, Carbon::parse($day.' 23:30', DateTimeline::ZONE));

        $current = $at('2027-01-05');
        $this->assertSame(['current', 'future', 'future'], array_column($current['items'], 'state'));
        $this->assertEqualsWithDelta(0.4, $current['items'][0]['marker'], 0.001);
        $this->assertSame(['current', 0], [$current['focus']['state'], $current['focus']['days']]);

        $between = $at('2027-01-08');
        $this->assertSame(['past', 'future', 'future'], array_column($between['items'], 'state'));
        $this->assertSame(['future', 3], [$between['focus']['state'], $between['focus']['days']]);

        $before = $at('2026-12-30');
        $this->assertSame([null, null, null], array_column($before['items'], 'marker'));
        $this->assertSame(2, $before['focus']['days']);

        $after = $at('2027-02-01');
        $this->assertSame([1.0, 1.0, 1.0], array_map('floatval', array_column($after['items'], 'fill')));
        $this->assertNull($after['focus']);
        $this->assertSame([], DateTimeline::build(collect())['items']);
    }
}
