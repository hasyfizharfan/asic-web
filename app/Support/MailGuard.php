<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Aturan bersama: kapan email sistem boleh dikirim ke sebuah alamat. */
class MailGuard
{
    public static function allows(?string $email): bool
    {
        $email = trim((string) $email);
        if (! config('asic.notify_email', true) || $email === '') {
            return false;
        }

        // Domain cadangan untuk uji (RFC 2606/6761) tidak ada di internet: jangan dikirimi email.
        return ! (config('asic.skip_reserved_email_domains', true)
            && preg_match('/\.(test|example|invalid|localhost)$/i', $email));
    }

    /**
     * Nama untuk sapaan email. Siapa pun bisa mendaftar memakai email orang lain, jadi nama tidak boleh
     * berubah menjadi tautan atau format di email resmi panitia.
     */
    public static function plainName(?string $name): string
    {
        $name = preg_replace(['~\b\w+://\S*~u', '~\bwww\.\S*~iu', '~[\[\]<>`*_|#\\\\]+~u'], ' ', (string) $name) ?? '';

        return Str::limit(Str::squish($name), 100, '');
    }

    /**
     * Bahasa email ke peserta. Permintaan panitia (Des 2026): semua email & dokumen berbahasa Inggris,
     * termasuk untuk peserta dari Indonesia. Parameter negara dipertahankan agar pemanggil tidak berubah.
     */
    public static function localeForCountry(?string $country): string
    {
        return 'en';
    }
}
