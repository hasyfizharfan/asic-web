<?php

namespace App\Http\Requests;

use App\Services\SeminarRegistrar;
use App\Support\Countries;
use App\Support\Currency;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diizinkan membuat permintaan ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** Alias lama 'terms' disamakan ke 'agree_terms' agar klien lama tetap jalan. */
    protected function prepareForValidation(): void
    {
        if (! $this->has('agree_terms') && $this->has('terms')) {
            $this->merge(['agree_terms' => $this->input('terms')]);
        }
    }

    /**
     * Aturan validasi untuk registrasi akun awal delegate/author (KF-08).
     *
     * Disesuaikan dengan elemen visual pada UI:
     * - Kategori & Kewarganegaraan (Indonesian Domestic vs International)
     * - Nama Lengkap dengan Gelar Akademik
     * - Email (institusi atau pribadi)
     * - Afiliasi / Departemen & Institusi
     * - Kata Sandi dengan indikator keamanan (8+ chars, Uppercase, Number, Symbol)
     * - Konfirmasi Kata Sandi
     * - Persetujuan Syarat & Ketentuan (Terms & Conditions)
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Kategori delegasi & kewarganegaraan dari radio button UI
            'delegate_category' => ['nullable', 'string', 'max:50'],
            'nationality' => ['nullable', 'string', 'max:50'],
            // Negara dari daftar baku (permintaan panitia Des 2026); menentukan mata uang tagihan.
            'country' => ['nullable', 'string', Rule::in(Countries::names())],

            // Nama: Mendukung input single 'full_name' / 'name' dari UI maupun 'first_name' / 'last_name' terpisah
            'full_name' => ['required', 'string', 'max:150'],
            'name' => ['nullable', 'string', 'max:150'],
            'first_name' => ['nullable', 'string', 'max:50'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'prefix' => ['nullable', 'string', 'max:50'],
            // Hasil pemisahan nama yang sudah dikonfirmasi peserta di formulir (gelar depan / nama / gelar belakang).
            'name_given' => ['nullable', 'string', 'max:150'],
            'suffix' => ['nullable', 'string', 'max:100'],
            'name_confirmed' => ['exclude_without:name_given', 'accepted'],

            // Email institusi atau pribadi
            'email' => ['required', 'string', 'email', 'max:100', 'unique:user_account,email'],

            // Afiliasi / Departemen & Institusi (mendukung key 'affiliation' dan 'institution')
            'affiliation' => ['nullable', 'string', 'max:150'],
            'institution' => ['nullable', 'string', 'max:150'],

            // Kata sandi dengan 4 syarat keamanan sesuai indikator UI:
            // 8+ chars, Uppercase/Lowercase (mixedCase), Number, Symbol
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],

            // KF-35: persetujuan syarat & ketentuan, privasi, dan etika publikasi WAJIB (web dan API).
            'agree_terms' => ['required', 'accepted'],

            // Atribut opsional tambahan
            'phone' => ['nullable', 'string', 'max:20'],

            // Registrasi Seminar dalam formulir yang sama (opsional; bisa diisi nanti lewat portal).
            'seminar' => ['nullable', 'array'],
        ] + ($this->filled('seminar') ? SeminarRegistrar::rules('seminar.') : []);
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->filled('seminar') || $validator->errors()->isNotEmpty()) {
                    return;
                }
                $registrar = app(SeminarRegistrar::class);
                $currency = Currency::forCountry($this->input('country') ?: 'Indonesia');
                $seminar = $this->input('seminar');
                if (SeminarRegistrar::posterNeedsOnsite($seminar['participation_type'] ?? null, $seminar['attendance_mode'] ?? null)) {
                    $validator->errors()->add('seminar', __('asic-api.messages.poster_onsite_only'));
                } elseif (! $registrar->isOpen($seminar, $currency)) {
                    $validator->errors()->add('seminar', __('asic-auth.wizard.seminar_unavailable'));
                }
                foreach ($registrar->addOnProblems($seminar['add_ons'] ?? [], (int) $seminar['id_event'], $currency, $seminar['attendance_mode'] ?? null) as $message) {
                    $validator->errors()->add('seminar', $message);
                }
            },
        ];
    }

    /**
     * Pesan kustom validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Alamat email wajib diisi.',
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Panjang alamat email maksimal 100 karakter.',
            'email.unique' => 'Alamat email ini sudah terdaftar dalam sistem.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal harus terdiri dari 8 karakter.',
            'full_name.max' => 'Nama lengkap maksimal 150 karakter.',
            'name.max' => 'Nama lengkap maksimal 150 karakter.',
            'first_name.max' => 'Nama depan maksimal 50 karakter.',
            'last_name.max' => 'Nama belakang maksimal 100 karakter.',
            'prefix.max' => 'Gelar depan maksimal 50 karakter.',
            'affiliation.max' => 'Nama afiliasi/institusi maksimal 150 karakter.',
            'institution.max' => 'Nama institusi maksimal 150 karakter.',
            'agree_terms.required' => __('asic-content.validation.agree_terms', ['edition' => config('asic.edition').' ASIC']),
            'agree_terms.accepted' => __('asic-content.validation.agree_terms', ['edition' => config('asic.edition').' ASIC']),
        ];
    }
}
