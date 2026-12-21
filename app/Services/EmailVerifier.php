<?php

namespace App\Services;

use App\Models\UserAccount;
use App\Notifications\WelcomeParticipant;
use App\Support\MailGuard;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/** Kode verifikasi email 6 angka: dibuat, dikirim, dan diperiksa di sini. Kode asli tidak pernah disimpan. */
class EmailVerifier
{
    public const CODE_MINUTES = 30;

    public const MAX_ATTEMPTS = 5;

    public const MAILS_PER_HOUR = 6;

    /** Buat kode baru (kode lama hangus) dan kirim emailnya. False bila batas per jam tercapai atau email gagal dikirim. */
    public function send(UserAccount $user): bool
    {
        $key = 'verify-mail:'.$user->id_user;
        if (! MailGuard::allows($user->email) || RateLimiter::tooManyAttempts($key, self::MAILS_PER_HOUR)) {
            return false;
        }
        RateLimiter::hit($key, 3600);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $user->forceFill([
            'verification_code' => $this->hash($user, $code),
            'verification_code_expires_at' => now()->addMinutes(self::CODE_MINUTES),
            'verification_code_attempts' => 0,
        ])->save();

        try {
            $user->notifyNow((new WelcomeParticipant($code))->locale(MailGuard::localeForCountry($user->participant?->country)));

            return true;
        } catch (Throwable $e) {
            Log::warning('verify.mail_failed', ['id_user' => $user->id_user, 'error' => $e->getMessage()]);

            return false;
        }
    }

    public function hasUsableCode(UserAccount $user): bool
    {
        return $user->verification_code !== null
            && $user->verification_code_expires_at?->isFuture()
            && $user->verification_code_attempts < self::MAX_ATTEMPTS;
    }

    /** Percobaan dihitung lewat satu perintah database, jadi permintaan bersamaan tidak bisa melewati batas. */
    public function check(UserAccount $user, string $code): bool
    {
        if (! $this->hasUsableCode($user)) {
            return false;
        }
        $counted = UserAccount::whereKey($user->id_user)->where('verification_code', $user->verification_code)
            ->where('verification_code_attempts', '<', self::MAX_ATTEMPTS)->increment('verification_code_attempts');

        return $counted === 1 && hash_equals($user->verification_code, $this->hash($user, $code));
    }

    private function hash(UserAccount $user, string $code): string
    {
        return hash_hmac('sha256', $user->id_user.'|'.$code, (string) config('app.key'));
    }
}
