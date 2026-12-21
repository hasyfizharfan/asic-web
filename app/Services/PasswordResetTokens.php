<?php

namespace App\Services;

use App\Models\UserAccount;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Token atur ulang kata sandi: satu per email, disimpan dalam bentuk hash, berlaku 60 menit, sekali pakai. */
class PasswordResetTokens
{
    public const MINUTES = 60;

    private const TABLE = 'password_reset_tokens';

    public function create(UserAccount $user): string
    {
        $token = Str::random(64);
        DB::table(self::TABLE)->updateOrInsert(['email' => $this->key($user->email)], ['token' => Hash::make($token), 'created_at' => now()]);

        return $token;
    }

    public function valid(?string $email, ?string $token): bool
    {
        $record = DB::table(self::TABLE)->where('email', $this->key($email))->first();

        return $record !== null
            && Carbon::parse($record->created_at)->addMinutes(self::MINUTES)->isFuture()
            && Hash::check((string) $token, $record->token);
    }

    public function forget(?string $email): void
    {
        DB::table(self::TABLE)->where('email', $this->key($email))->delete();
    }

    private function key(?string $email): string
    {
        return strtolower(trim((string) $email));
    }
}
