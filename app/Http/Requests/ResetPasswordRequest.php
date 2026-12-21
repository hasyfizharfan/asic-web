<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diizinkan membuat permintaan ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi untuk submit reset kata sandi baru.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ];
    }

    /**
     * Pesan kustom untuk validasi reset password.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.required' => __('asic-auth.forgot.invalid_body'),
            'password.required' => __('asic-auth.forgot.weak'),
            'password.min' => __('asic-auth.forgot.weak'),
            'password.mixed' => __('asic-auth.forgot.weak'),
            'password.letters' => __('asic-auth.forgot.weak'),
            'password.numbers' => __('asic-auth.forgot.weak'),
            'password.symbols' => __('asic-auth.forgot.weak'),
            'password.confirmed' => __('asic-auth.forgot.mismatch'),
        ];
    }
}
