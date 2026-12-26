<?php

namespace App\Services;

use App\Models\UserAccount;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Penghubung ke DOKU Checkout (https://docs.doku.com/developers/accept-payments/doku-checkout).
 * Kunci hanya di .env server. Mode uji memakai uang bohongan, jadi hanya boleh dipakai akun di DOKU_TEST_EMAILS.
 */
class Doku
{
    public function configured(): bool
    {
        return filled(config('services.doku.client_id')) && filled(config('services.doku.secret_key'));
    }

    public function sandbox(): bool
    {
        return ! config('services.doku.production');
    }

    public function availableFor(?UserAccount $user): bool
    {
        if (! $user || ! $this->configured()) {
            return false;
        }

        return ! $this->sandbox() || in_array(mb_strtolower($user->email), $this->testEmails(), true);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return string alamat halaman bayar DOKU
     */
    public function createCheckout(array $body): string
    {
        $path = '/checkout/v1/payment';
        $json = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $response = Http::timeout(20)->withHeaders($this->headers($path, $json))->withBody($json, 'application/json')->post($this->baseUrl().$path);
        $url = (string) $response->json('response.payment.url');

        if (! $response->successful() || ! $this->isDokuUrl($url)) {
            throw new RuntimeException('DOKU HTTP '.$response->status().': '.$this->errorOf($response));
        }

        return $url;
    }

    /** @return array<string, mixed>|null null bila pesanan belum dikenal DOKU (peserta belum memilih cara bayar) */
    public function status(string $orderNumber): ?array
    {
        $path = '/orders/v1/status/'.$orderNumber;
        $response = Http::timeout(15)->withHeaders($this->headers($path))->get($this->baseUrl().$path);
        if ($response->status() === 404) {
            return null;
        }
        if (! $response->successful()) {
            throw new RuntimeException('DOKU HTTP '.$response->status().': '.$this->errorOf($response));
        }

        return (array) $response->json();
    }

    /** Pemberitahuan hanya sah bila ditandatangani dengan secret key kita. */
    public function signatureIsValid(string $path, string $rawBody, ?string $clientId, ?string $requestId, ?string $timestamp, ?string $signature): bool
    {
        if (! $this->configured() || $clientId !== config('services.doku.client_id') || blank($requestId) || blank($timestamp) || blank($signature)) {
            return false;
        }

        return hash_equals($this->sign($requestId, $timestamp, $path, $rawBody), $signature);
    }

    public function sign(string $requestId, string $timestamp, string $path, ?string $body = null): string
    {
        $parts = ['Client-Id:'.config('services.doku.client_id'), 'Request-Id:'.$requestId, 'Request-Timestamp:'.$timestamp, 'Request-Target:'.$path];
        if ($body !== null) {
            $parts[] = 'Digest:'.base64_encode(hash('sha256', $body, true));
        }

        return 'HMACSHA256='.base64_encode(hash_hmac('sha256', implode("\n", $parts), (string) config('services.doku.secret_key'), true));
    }

    /** @return array<string, string> */
    private function headers(string $path, ?string $body = null): array
    {
        $id = (string) Str::uuid();
        $timestamp = now()->utc()->format('Y-m-d\TH:i:s\Z');

        return ['Client-Id' => (string) config('services.doku.client_id'), 'Request-Id' => $id, 'Request-Timestamp' => $timestamp, 'Signature' => $this->sign($id, $timestamp, $path, $body)];
    }

    private function baseUrl(): string
    {
        return $this->sandbox() ? 'https://api-sandbox.doku.com' : 'https://api.doku.com';
    }

    private function isDokuUrl(string $url): bool
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        return parse_url($url, PHP_URL_SCHEME) === 'https' && ($host === 'doku.com' || str_ends_with($host, '.doku.com'));
    }

    private function errorOf(Response $response): string
    {
        $error = $response->json('error_messages') ?? $response->json('error.message') ?? $response->json('message') ?? 'tanpa keterangan';

        return Str::limit(is_array($error) ? implode('; ', array_map(fn ($e) => is_scalar($e) ? (string) $e : json_encode($e), $error)) : (string) $error, 300);
    }

    /** @return list<string> */
    private function testEmails(): array
    {
        return array_values(array_filter(array_map(fn ($e) => mb_strtolower(trim($e)), explode(',', (string) config('services.doku.test_emails')))));
    }
}
