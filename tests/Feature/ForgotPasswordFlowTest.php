<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Notifications\PasswordResetLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Lupa kata sandi dari halaman masuk sampai masuk dengan kata sandi baru. */
class ForgotPasswordFlowTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    private const NEW = 'SandiBaru#2027';

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
        Notification::fake();
    }

    public function test_every_login_page_links_to_the_forgot_password_page(): void
    {
        foreach (['participant', 'secretariat', 'treasurer', 'reviewer', 'admin'] as $portal) {
            $this->get("/$portal/login")->assertOk()->assertSee(route('password.request', ['portal' => $portal]))->assertDontSee('subject=Reset', false);
            $this->get("/password/forgot?portal=$portal")->assertOk()->assertSee(route("auth.$portal.login"));
        }
        $this->get('/password/forgot?portal=../x')->assertOk()->assertSee(route('auth.participant.login'));
    }

    public function test_full_flow_from_request_to_new_password(): void
    {
        $user = $this->user(Role::ROLE_SEKRETARIAT, 'lupa');
        $unknown = $this->postJson('/api/password/forgot', ['email' => 'tidak.ada@example.test'])->assertOk()->json();
        Notification::assertNothingSent();
        $known = $this->postJson('/api/password/forgot', ['email' => Str::upper($user->email)])->assertOk()->json();
        $this->assertSame($known, $unknown);
        Notification::assertSentTimes(PasswordResetLink::class, 1);

        $link = null;
        Notification::assertSentTo($user, PasswordResetLink::class, function (PasswordResetLink $n) use (&$link, $user) {
            $link = $n;

            return $n->locale === 'en' && str_contains((string) $n->locale('en')->toMail($user)->render(), e($n->url($user)));
        });

        $this->get($link->url($user))->assertOk()->assertSee('name="token"', false)->assertSee($user->email);
        $payload = ['email' => $user->email, 'token' => $link->token];
        $this->postJson('/api/password/reset', $payload + ['password' => 'lemah123', 'password_confirmation' => 'lemah123'])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/password/reset', $payload + ['password' => self::NEW, 'password_confirmation' => self::NEW])
            ->assertOk()->assertJsonPath('data.redirect_url', route('auth.secretariat.login'));
        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));

        // Sekali pakai.
        $this->get($link->url($user))->assertOk()->assertDontSee('name="token"', false)->assertSee(route('password.request', ['email' => $user->email]));
        $this->postJson('/api/password/reset', $payload + ['password' => self::NEW, 'password_confirmation' => self::NEW])->assertUnprocessable();
        $this->withHeaders(['Origin' => config('app.url')])->postJson('/api/login', ['email' => $user->email, 'password' => self::NEW])->assertOk();
    }

    public function test_expired_or_wrong_links_and_inactive_accounts_are_refused(): void
    {
        $user = $this->user(Role::ROLE_PESERTA, 'lewat');
        $this->postJson('/api/password/forgot', ['email' => $user->email])->assertOk();
        $token = null;
        Notification::assertSentTo($user, PasswordResetLink::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $data = ['email' => $user->email, 'password' => self::NEW, 'password_confirmation' => self::NEW];

        $this->postJson('/api/password/reset', $data + ['token' => 'salah'])->assertUnprocessable();
        DB::table('password_reset_tokens')->update(['created_at' => now()->subMinutes(61)]);
        $this->postJson('/api/password/reset', $data + ['token' => $token])->assertUnprocessable();
        $this->assertFalse(Hash::check(self::NEW, $user->fresh()->password));

        $off = $this->user(Role::ROLE_PESERTA, 'mati');
        $off->update(['status_akun' => 'Nonaktif']);
        $this->postJson('/api/password/forgot', ['email' => $off->email])->assertOk();
        Notification::assertNotSentTo($off, PasswordResetLink::class);
    }
}
