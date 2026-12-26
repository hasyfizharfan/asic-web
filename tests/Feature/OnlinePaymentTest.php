<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\IssuedDocument;
use App\Models\OnlinePayment;
use App\Models\Registration;
use App\Models\RegistrationFee;
use App\Models\Role;
use App\Services\Doku;
use App\Support\PaymentSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsAsicFixtures;
use Tests\TestCase;

/** Pembayaran online DOKU: uang asli menyangkut di sini, jadi setiap jalan pintas diuji. */
class OnlinePaymentTest extends TestCase
{
    use BuildsAsicFixtures, RefreshDatabase;

    private const NOTIFY = '/api/payments/doku/notification';

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootAsic();
        Mail::fake();
        Http::preventStrayRequests();
        config(['services.doku' => ['client_id' => 'BRN-TEST', 'secret_key' => 'SK-rahasia', 'production' => false, 'test_emails' => 'lain@x.test, Peserta1@example.test']]);
    }

    private function invoice(string $suffix = '1', string $country = 'Indonesia'): Invoice
    {
        $currency = $country === 'Indonesia' ? 'IDR' : 'USD';
        $fee = ['id_event' => $this->event->id_event, 'id_period' => $this->period->id_period, 'registration_type' => 'Student', 'attendance_mode' => 'Daring', 'tujuan_publikasi' => 'Tidak', 'mata_uang' => $currency];
        RegistrationFee::where($fee)->exists() || $this->fee($fee + ['amount' => $currency === 'IDR' ? 500000 : 15, 'discount' => 0]);
        $reg = $this->registration($suffix, ['participation_type' => 'Listener', 'registration_type' => 'Student', 'attendance_mode' => 'Daring', 'publication_option' => 'Tidak'], ['country' => $country]);

        return Invoice::where('id_registration', $reg->id_registration)->firstOrFail();
    }

    private function fakeCheckout(): void
    {
        Http::fake(['api-sandbox.doku.com/checkout/v1/payment' => fn () => Http::response(['message' => ['SUCCESS'], 'response' => ['payment' => ['url' => 'https://sandbox.doku.com/checkout-link-v2/abc'.random_int(1, 1e9)]]])]);
    }

    private function start(Invoice $invoice, string $suffix = '1'): OnlinePayment
    {
        $this->fakeCheckout();
        $this->as(Role::ROLE_PESERTA, $suffix)->postJson("/api/invoices/{$invoice->id_invoice}/online-payment")->assertOk();

        return OnlinePayment::where('id_invoice', $invoice->id_invoice)->latest('id_online_payment')->firstOrFail();
    }

    private function dokuSays(OnlinePayment|string $order, mixed $amount = null, string $status = 'SUCCESS', ?string $signature = null, string $client = 'BRN-TEST'): TestResponse
    {
        $body = json_encode(['service' => ['id' => 'VIRTUAL_ACCOUNT'], 'channel' => ['id' => 'VIRTUAL_ACCOUNT_BANK_MANDIRI'], 'transaction' => ['status' => $status, 'date' => '2026-12-26T03:00:00Z'],
            'order' => ['invoice_number' => is_string($order) ? $order : $order->nomor_order, 'amount' => $amount ?? $order->jumlah_idr]]);
        $time = '2026-12-26T03:00:05Z';
        $signature ??= app(Doku::class)->sign('req-1', $time, self::NOTIFY, $body);
        $this->app['auth']->forgetGuards();

        return $this->call('POST', self::NOTIFY, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_CLIENT_ID' => $client, 'HTTP_REQUEST_ID' => 'req-1', 'HTTP_REQUEST_TIMESTAMP' => $time, 'HTTP_SIGNATURE' => $signature], $body);
    }

    private function payStatus(Invoice $invoice): string
    {
        return $invoice->fresh()->status_pembayaran;
    }

    /** Contoh dihitung terpisah dengan Python (hashlib/hmac), bukan dengan kode yang diuji. */
    public function test_signature_follows_the_doku_format(): void
    {
        $this->assertSame('HMACSHA256=9b+8jSY+eUy2UaVwF/jHubv1gTwNO1P1tIr1HXzAjxg=', app(Doku::class)->sign('cc682442-6c22-493e-8121-b9ef6b3fa728', '2020-08-11T08:45:42Z', '/checkout/v1/payment', '{"order":{"amount":20000}}'));
    }

    public function test_checkout_request_is_signed_and_reused(): void
    {
        $invoice = $this->invoice();
        $order = $this->start($invoice);

        Http::assertSent(function (Request $r) use ($order) {
            $sent = json_decode($r->body(), true);

            return $r->url() === 'https://api-sandbox.doku.com/checkout/v1/payment'
                && $r->header('Signature')[0] === app(Doku::class)->sign($r->header('Request-Id')[0], $r->header('Request-Timestamp')[0], '/checkout/v1/payment', $r->body())
                && $sent['order']['amount'] === 500000 && $sent['order']['invoice_number'] === $order->nomor_order && $sent['customer']['name'] === 'Budi Santoso'
                && ! str_contains($r->body(), 'SK-rahasia');
        });
        $this->assertLessThanOrEqual(30, strlen($order->nomor_order));

        // Menekan tombol lagi membuka halaman yang sama, supaya tidak terbayar dua kali.
        $this->as(Role::ROLE_PESERTA, '1')->postJson("/api/invoices/{$invoice->id_invoice}/online-payment")->assertOk()->assertJsonPath('data.url', $order->url_bayar);
        $this->assertSame(1, OnlinePayment::count());
        $this->assertSame('Menunggu Pembayaran', $this->payStatus($invoice));
    }

    public function test_paid_notification_settles_the_invoice_once(): void
    {
        $invoice = $this->invoice();
        $order = $this->start($invoice);

        $this->dokuSays($order)->assertOk();
        $this->dokuSays($order)->assertOk();

        $this->assertSame('Terverifikasi', $this->payStatus($invoice));
        $this->assertSame(1, IssuedDocument::where('jenis_dokumen', 'Receipt')->count());
        $order->refresh();
        $this->assertSame([OnlinePayment::PAID, 'Virtual account Mandiri', '2026-12-26 10:00:00'], [$order->status, $order->kanal_label, $order->dibayar_pada->format('Y-m-d H:i:s')]);
        $this->assertSame(1, $invoice->registration->participant->userAccount->notifications()->where('data->kind', 'payment_valid')->count());

        $this->as(Role::ROLE_BENDAHARA)->getJson("/api/payments/{$invoice->id_invoice}")->assertOk()
            ->assertJsonPath('data.online_payments.0.kanal_label', 'Virtual account Mandiri')->assertJsonMissingPath('data.online_payments.0.url_bayar');
        $this->getJson('/api/payments?status=Terverifikasi')->assertJsonPath('data.0.paid_online.nomor_order', $order->nomor_order);
    }

    public function test_forged_or_failed_notifications_change_nothing(): void
    {
        $invoice = $this->invoice();
        $order = $this->start($invoice);

        $this->dokuSays($order, signature: 'HMACSHA256=palsu')->assertUnauthorized();
        $this->dokuSays($order, client: 'BRN-LAIN')->assertUnauthorized();
        $this->postJson(self::NOTIFY, ['transaction' => ['status' => 'SUCCESS'], 'order' => ['invoice_number' => $order->nomor_order, 'amount' => 500000]])->assertUnauthorized();
        $this->dokuSays($order, status: 'FAILED')->assertOk();
        $this->dokuSays('ASIC-TIDAK-ADA', 500000)->assertOk();
        $this->assertSame('Menunggu Pembayaran', $this->payStatus($invoice));

        // Tanpa kunci, tanda tangan apa pun (termasuk dari kunci kosong) ditolak.
        config(['services.doku.secret_key' => null]);
        $this->dokuSays($order)->assertUnauthorized();
        $this->assertSame('Menunggu Pembayaran', $this->payStatus($invoice));
    }

    public function test_mismatched_payments_wait_for_the_treasurer(): void
    {
        $treasurer = $this->user(Role::ROLE_BENDAHARA);
        $cases = [
            'amount' => fn (Invoice $i) => 1000,
            'invoice_changed' => function (Invoice $i) {
                $i->update(['total_tagihan' => 900000]);
            },
            'already_paid' => function (Invoice $i) {
                $i->update(['status_pembayaran' => 'Terverifikasi']);
            },
            'cancelled' => function (Invoice $i) {
                $i->registration->update(['registration_status' => 'Dibatalkan']);
            },
        ];
        config(['services.doku.test_emails' => 'peserta1@example.test,peserta2@example.test,peserta3@example.test,peserta4@example.test']);
        $n = 0;
        foreach ($cases as $reason => $change) {
            $invoice = $this->invoice((string) ++$n);
            $order = $this->start($invoice, (string) $n);
            $before = null;
            $amount = $change($invoice);
            $before = $this->payStatus($invoice);
            $this->dokuSays($order, $amount)->assertOk();
            $this->assertSame($amount ?? $order->jumlah_idr, $order->fresh()->dibayar_idr);
            $this->assertSame([OnlinePayment::REVIEW, $reason, $before], [$order->fresh()->status, $order->fresh()->catatan, $this->payStatus($invoice)], $reason);
        }
        $this->assertSame(0, IssuedDocument::where('jenis_dokumen', 'Receipt')->count());
        $this->assertSame(4, $treasurer->notifications()->where('data->kind', 'online_payment_review')->count());
    }

    /** Halaman kembali tidak dipercaya; statusnya ditanyakan ke DOKU. */
    public function test_returning_participant_is_checked_with_doku(): void
    {
        $invoice = $this->invoice();
        $order = $this->start($invoice);
        $answer = null;
        Http::fake(['api-sandbox.doku.com/orders/v1/status/*' => function () use (&$answer) {
            return $answer;
        }]);
        $check = fn () => $this->as(Role::ROLE_PESERTA, '1')->postJson("/api/invoices/{$invoice->id_invoice}/online-payment/check")->assertOk();

        $answer = Http::response([], 404);
        $check()->assertJsonPath('data.status_pembayaran', 'Menunggu Pembayaran');
        $answer = Http::response(['message' => 'rusak'], 500);
        $check()->assertJsonPath('data.status_pembayaran', 'Menunggu Pembayaran');
        $answer = Http::response(['order' => ['invoice_number' => $order->nomor_order, 'amount' => 500000], 'transaction' => ['status' => 'PENDING']]);
        $check()->assertJsonPath('data.online_status', OnlinePayment::WAITING);

        // Kartu ditolak: peserta langsung diberi tahu, dan percobaan berikutnya tetap bisa melunasi pesanan yang sama.
        $answer = Http::response(['order' => ['invoice_number' => $order->nomor_order, 'amount' => 500000], 'transaction' => ['status' => 'FAILED'], 'channel' => ['id' => 'CREDIT_CARD']]);
        $check()->assertJsonPath('data.last_attempt_failed', true)->assertJsonPath('data.online_status', OnlinePayment::WAITING)->assertJsonPath('data.status_pembayaran', 'Menunggu Pembayaran');

        $this->as(Role::ROLE_PESERTA, '2')->postJson("/api/invoices/{$invoice->id_invoice}/online-payment/check")->assertForbidden();

        // Pemberitahuan tidak sampai: jadwal lima menitan yang menemukannya.
        $answer = Http::response(['order' => ['invoice_number' => $order->nomor_order, 'amount' => 500000], 'transaction' => ['status' => 'SUCCESS', 'date' => '2026-12-26T03:00:00Z'], 'channel' => ['id' => 'QRIS']]);
        $this->travel(2)->minutes();
        $this->artisan('payments:check-online')->assertSuccessful();
        $this->assertSame('Terverifikasi', $this->payStatus($invoice));
        $this->assertSame('QRIS', $order->fresh()->kanal_label);
    }

    /** DOKU menutup halaman yang pembayarannya ditolak, jadi peserta harus mendapat halaman baru. */
    public function test_a_declined_payment_gets_a_fresh_page(): void
    {
        $invoice = $this->invoice();
        $order = $this->start($invoice);
        $status = 'PENDING';
        Http::fake(['api-sandbox.doku.com/orders/v1/status/*' => function () use (&$status, $order) {
            return $status === null ? Http::response([], 500) : Http::response(['order' => ['invoice_number' => $order->nomor_order, 'amount' => 500000], 'transaction' => ['status' => $status], 'channel' => ['id' => 'QRIS']]);
        }]);
        $open = fn () => $this->as(Role::ROLE_PESERTA, '1')->postJson("/api/invoices/{$invoice->id_invoice}/online-payment")->assertOk()->json('data.url');

        $this->assertSame($order->url_bayar, $open());
        $status = null;
        $this->assertSame($order->url_bayar, $open());

        $status = 'FAILED';
        $fresh = $open();
        $this->assertNotSame($order->url_bayar, $fresh);
        $this->assertSame([$fresh, 2], [OnlinePayment::latest('id_online_payment')->value('url_bayar'), OnlinePayment::count()]);

        // Ternyata sudah dibayar tetapi kabarnya belum sampai: jangan buka halaman bayar lagi.
        OnlinePayment::latest('id_online_payment')->first()->update(['nomor_order' => $order->nomor_order.'B']);
        OnlinePayment::whereKey($order->getKey())->delete();
        OnlinePayment::query()->update(['nomor_order' => $order->nomor_order]);
        $status = 'SUCCESS';
        $this->assertStringContainsString('/participant/payment/checkout', $open());
        $this->assertSame('Terverifikasi', $this->payStatus($invoice));
        $this->assertSame(1, OnlinePayment::count());
    }

    public function test_abandoned_pages_expire(): void
    {
        $order = $this->start($this->invoice());
        Http::fake(['api-sandbox.doku.com/orders/v1/status/*' => Http::response([], 404)]);
        $this->travel(27)->hours();
        $this->artisan('payments:check-online')->assertSuccessful();
        $this->assertSame(OnlinePayment::EXPIRED, $order->fresh()->status);

        // Kabar yang datang terlambat tetap dihitung.
        $this->dokuSays($order)->assertOk();
        $this->assertSame(OnlinePayment::PAID, $order->fresh()->status);
    }

    /** Mode uji memakai uang bohongan: peserta biasa tidak boleh bisa "melunasi" invoice lewat simulator. */
    public function test_sandbox_is_only_for_listed_accounts(): void
    {
        $listed = $this->invoice('1');
        $other = $this->invoice('2');
        $url = fn (Invoice $i) => route('portal.participant.payment.checkout', ['id_registration' => $i->id_registration]);

        $this->as(Role::ROLE_PESERTA, '2')->postJson("/api/invoices/{$other->id_invoice}/online-payment")->assertUnprocessable();
        $this->get($url($other))->assertOk()->assertDontSee('payOnline()"', false);
        $this->postJson("/api/invoices/{$listed->id_invoice}/online-payment")->assertForbidden();
        $this->as(Role::ROLE_PESERTA, '1')->get($url($listed))->assertOk()->assertSee('payOnline()"', false)->assertSee('>'.__('asic-participant.portal.checkout.online_test').'</p>', false);

        // Pesanan uji tidak melunasi apa pun setelah pindah ke mode asli.
        $order = $this->start($listed);
        config(['services.doku.production' => true]);
        $this->dokuSays($order)->assertOk();
        $this->assertSame('Menunggu Pembayaran', $this->payStatus($listed));
        $this->as(Role::ROLE_PESERTA, '2')->get($url($other))->assertSee('payOnline()"', false)->assertDontSee('>'.__('asic-participant.portal.checkout.online_test').'</p>', false);

        config(['services.doku.client_id' => null]);
        $this->get($url($other))->assertDontSee('payOnline()"', false);
    }

    public function test_dollar_invoices_need_the_committee_rate(): void
    {
        $invoice = $this->invoice('1', 'Japan');
        $this->assertSame('USD', $invoice->mata_uang);
        $this->as(Role::ROLE_PESERTA, '1')->postJson("/api/invoices/{$invoice->id_invoice}/online-payment")->assertUnprocessable();

        PaymentSettings::save(['usd_idr_rate' => '16250.5']);
        $order = $this->start($invoice);
        $this->assertSame(243758, $order->jumlah_idr);
        $this->dokuSays($order)->assertOk();
        $this->assertSame('Terverifikasi', $this->payStatus($invoice));
    }

    public function test_closed_invoices_and_gateway_errors_are_refused(): void
    {
        $invoice = $this->invoice();
        Http::fake(['api-sandbox.doku.com/*' => Http::sequence()->push(['error_messages' => ['Invalid Client']], 400)->push(['response' => ['payment' => ['url' => 'https://doku.com.evil.test/bayar']]])]);
        $this->as(Role::ROLE_PESERTA, '1');
        $this->postJson("/api/invoices/{$invoice->id_invoice}/online-payment")->assertStatus(502)->assertDontSee('Invalid Client');
        $this->postJson("/api/invoices/{$invoice->id_invoice}/online-payment")->assertStatus(502);
        $this->assertSame(0, OnlinePayment::count());

        $invoice->update(['status_pembayaran' => 'Menunggu Verifikasi']);
        $this->postJson("/api/invoices/{$invoice->id_invoice}/online-payment")->assertConflict();
        $invoice->update(['status_pembayaran' => 'Menunggu Pembayaran', 'tanggal_jatuh_tempo' => now()->subDay()->toDateString()]);
        $this->postJson("/api/invoices/{$invoice->id_invoice}/online-payment")->assertConflict();

        $presenter = $this->registration('1', ['participation_type' => 'Oral Presenter']);
        $early = Invoice::create(['id_registration' => $presenter->id_registration, 'id_fee' => $invoice->id_fee, 'nomor_invoice' => 'INV-X', 'total_tagihan' => 100000, 'mata_uang' => 'IDR', 'tanggal_invoice' => now(), 'tanggal_jatuh_tempo' => now()->addDays(7), 'status_pembayaran' => 'Menunggu Pembayaran']);
        $this->postJson("/api/invoices/{$early->id_invoice}/online-payment")->assertUnprocessable();
        $this->assertInstanceOf(Registration::class, $presenter);
    }
}
