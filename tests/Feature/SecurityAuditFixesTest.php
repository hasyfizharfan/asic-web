<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Notifications\WelcomeParticipant;
use App\Support\MailGuard;
use App\Support\StatusLabel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Temuan audit QA 18 Nov 2026 (BUG-028 s.d. BUG-034 di Log Bug). */
class SecurityAuditFixesTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
        Mail::fake();
    }

    public function test_login_is_rate_limited_per_email(): void
    {
        $this->user(Role::ROLE_PESERTA, '.target');
        for ($i = 0; $i < 5; $i++) {
            $this->assertNotSame(429, $this->postJson('/api/login', ['email' => 'peserta.target@example.test', 'password' => 'salah-'.$i])->status());
        }
        $this->postJson('/api/login', ['email' => 'peserta.target@example.test', 'password' => 'salah-lagi'])
            ->assertStatus(429)->assertJsonPath('success', false)->assertHeader('Retry-After');
    }

    public function test_forgot_username_does_not_reveal_whether_accounts_exist(): void
    {
        $this->user(Role::ROLE_PESERTA, '.ada');
        $found = $this->postJson('/api/password/forgot-username', ['query' => 'peserta.ada'])->assertOk()->json();
        $none = $this->postJson('/api/password/forgot-username', ['query' => 'tidak-ada-sama-sekali'])->assertOk()->json();
        $this->assertSame($found, $none);
        $this->assertArrayNotHasKey('count', $found);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('camera=(self)', $this->get('/')->headers->get('Permissions-Policy'));
    }

    public function test_participant_cannot_read_attendance_recap(): void
    {
        $this->as(Role::ROLE_PESERTA, '1')->getJson('/api/recap/attendance')->assertForbidden();
        $this->as(Role::ROLE_SEKRETARIAT)->getJson('/api/recap/attendance')->assertOk();
    }

    public function test_api_docs_hidden_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->get('/api/documentation')->assertNotFound();
        $this->get('/docs')->assertNotFound();
    }

    public function test_database_statuses_are_translated_for_english(): void
    {
        app()->setLocale('en');
        $this->assertSame('Awaiting payment', StatusLabel::of('Menunggu Pembayaran'));
        $this->assertSame('Accepted', StatusLabel::of('Diterima'));
        $this->assertSame('Sesuatu Lain', StatusLabel::of('Sesuatu Lain'));
        app()->setLocale('id');
        $this->assertSame('Menunggu Pembayaran', StatusLabel::of('Menunggu Pembayaran'));
    }

    public function test_deactivated_account_loses_access_immediately(): void
    {
        $user = $this->user(Role::ROLE_SEKRETARIAT);
        $this->as(Role::ROLE_SEKRETARIAT)->getJson('/api/me')->assertOk();
        $user->update(['status_akun' => 'Nonaktif']);
        $this->actingAs($user->fresh(), 'sanctum')->getJson('/api/me')->assertUnauthorized();
        $this->actingAs($user->fresh(), 'web')->get('/secretariat/dashboard')->assertRedirect(route('login'));
    }

    public function test_changing_the_password_signs_out_other_devices(): void
    {
        $user = $this->user(Role::ROLE_SEKRETARIAT);
        $session = [Auth::guard('web')->getName() => $user->id_user];
        $this->withSession($session)->get('/secretariat/dashboard')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withSession($session + ['password_hash_web' => 'sandi-lama'])->get('/secretariat/dashboard')->assertRedirect();
    }

    public function test_login_limit_cannot_be_bypassed_with_other_identifiers(): void
    {
        $user = $this->user(Role::ROLE_PESERTA, '.target');
        // Kolom "email" diganti-ganti, akun yang dituju tetap sama.
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => "acak$i@example.test", 'email_or_username' => 'peserta.target@example.test', 'password' => 'salah'])->assertUnprocessable();
        }
        $this->postJson('/api/login', ['email' => 'acak9@example.test', 'email_or_username' => 'peserta.target@example.test', 'password' => 'salah'])->assertStatus(429);

        // Isian lain untuk akun yang sama ikut dihitung (10 per 15 menit).
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['username' => (string) $user->id_user, 'password' => 'salah'])->assertUnprocessable();
        }
        $this->postJson('/api/login', ['username' => 'peserta.target', 'password' => 'salah'])->assertStatus(429)->assertHeader('Retry-After');
        $this->postJson('/api/login', ['email' => ['x'], 'password' => 'salah'])->assertUnprocessable();
    }

    public function test_names_cannot_become_links_in_official_emails(): void
    {
        $this->assertSame('Prof. Dr. Siti O\'Neil-Rahmah, M.Si. (Hons)', MailGuard::plainName("Prof. Dr. Siti O'Neil-Rahmah, M.Si. (Hons)"));
        $user = $this->registration('1', [], ['first_name' => 'Menang [klik](https://jahat.test)', 'last_name' => '<b>x</b> www.jahat.test'])->participant->userAccount;
        $html = (string) (new WelcomeParticipant('123456'))->toMail($user->load('participant'))->render();
        $this->assertStringNotContainsString('jahat.test', $html);
        $this->assertStringContainsString('Menang', $html);
    }

    public function test_user_export_neutralizes_spreadsheet_formulas(): void
    {
        $this->registration('1', [], ['first_name' => '=HYPERLINK("https://jahat.test")', 'institution' => '+62 Universitas']);
        $csv = $this->as(Role::ROLE_ADMIN)->get('/api/admin/users/export-csv');
        $csv = $csv->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+62", $csv);
    }

    public function test_signature_upload_refuses_svg(): void
    {
        $this->as(Role::ROLE_ADMIN)->postJson('/api/digital-signatures', [
            'id_role' => Role::where('nama_role', Role::ROLE_ADMIN)->value('id_role'),
            'file_ttd' => UploadedFile::fake()->createWithContent('t.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>'),
        ])->assertUnprocessable()->assertJsonValidationErrors('file_ttd');
    }

    public function test_only_the_configured_host_is_trusted(): void
    {
        $this->assertTrue($this->app->make(Kernel::class)->hasMiddleware(TrustHosts::class));
        config(['app.url' => 'https://asic.contoh.id']);
        $pattern = '{'.array_values(array_filter($this->app->make(TrustHosts::class)->hosts()))[0].'}i';
        $this->assertMatchesRegularExpression($pattern, 'asic.contoh.id');
        $this->assertDoesNotMatchRegularExpression($pattern, 'jahat.test');
        $this->assertDoesNotMatchRegularExpression($pattern, 'asic.contoh.id.jahat.test');
    }

    public function test_pages_send_a_content_security_policy(): void
    {
        $this->assertStringContainsString("object-src 'none'", (string) $this->get('/faq')->headers->get('Content-Security-Policy'));
    }
}
