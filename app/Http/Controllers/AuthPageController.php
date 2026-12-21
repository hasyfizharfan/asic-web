<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Services\PasswordResetTokens;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AuthPageController extends Controller
{
    private const PORTAL_VIEWS = [
        'participant' => 'participant',
        'secretariat' => 'secretariat',
        'treasurer' => 'treasurer',
        'reviewer' => 'reviewer',
        'admin' => 'admin',
    ];

    public function login(string $portal = 'participant'): View|RedirectResponse
    {
        abort_unless(isset(self::PORTAL_VIEWS[$portal]), 404);

        if (auth()->check()) {
            return redirect()->to($this->redirectForRole(auth()->user()->role?->nama_role));
        }

        return view('auth.'.self::PORTAL_VIEWS[$portal], ['asic' => $this->asicDetails()]);
    }

    /** Halaman setelah tautan verifikasi email diklik. Tanpa status verifikasi di sesi, kembali ke halaman masuk. */
    public function emailVerified(): View|RedirectResponse
    {
        $status = session('verify_status');
        if (! in_array($status, ['verified', 'already'], true)) {
            return redirect()->route('auth.participant.login');
        }
        // Email tetap terisi di halaman masuk berikutnya.
        session()->keep(['registered_email']);

        return view('auth.email-verified', [
            'status' => $status, 'email' => session('registered_email'),
            'seminarType' => session('seminar_type'), 'seminarFailed' => (bool) session('seminar_failed'),
            'seminarFree' => (bool) session('seminar_free'),
        ]);
    }

    /** Isian kode verifikasi 6 angka. Email diambil dari sesi (baru daftar / baru mencoba masuk); bila kosong, diketik peserta. */
    public function emailCode(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->to($this->redirectForRole(auth()->user()->role?->nama_role));
        }

        return view('auth.email-code', ['email' => (string) session('verify_email', '')]);
    }

    public function registerParticipant(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->to($this->redirectForRole(auth()->user()->role?->nama_role));
        }

        return view('auth.participant-register', ['asic' => $this->asicDetails()]);
    }

    /** Lupa kata sandi. ?portal= menentukan halaman masuk tujuan tombol kembali. */
    public function passwordForgot(): View
    {
        $portal = (string) request()->query('portal', 'participant');

        return view('auth.password-forgot', [
            'email' => (string) request()->string('email')->limit(150, ''),
            'loginUrl' => route('auth.'.(isset(self::PORTAL_VIEWS[$portal]) ? $portal : 'participant').'.login'),
        ]);
    }

    public static function loginUrlForRole(?string $role): string
    {
        return route('auth.'.([
            Role::ROLE_SEKRETARIAT => 'secretariat', Role::ROLE_BENDAHARA => 'treasurer', Role::ROLE_TIM_ABSTRAK => 'reviewer', Role::ROLE_ADMIN => 'admin',
        ][$role] ?? 'participant').'.login');
    }

    public function passwordReset(string $token, PasswordResetTokens $tokens): View
    {
        $email = (string) request()->string('email');

        return view('auth.password-reset', [
            'token' => $token,
            'email' => $email,
            'valid' => $tokens->valid($email, $token),
            'asic' => $this->asicDetails(),
        ]);
    }

    public function redirectForRole(?string $role): string
    {
        return match ($role) {
            Role::ROLE_PESERTA => route('portal.participant.dashboard'),
            Role::ROLE_SEKRETARIAT => route('portal.secretariat.dashboard'),
            Role::ROLE_BENDAHARA => route('portal.treasurer.dashboard'),
            Role::ROLE_TIM_ABSTRAK => route('portal.reviewer.dashboard'),
            Role::ROLE_ADMIN => route('portal.admin.dashboard'),
            default => route('login'),
        };
    }

    private function asicDetails(): array
    {
        return [
            'email' => config('mail.from.address', 'asic@agr.unand.ac.id'),
            'short_title' => 'Agrifood System International Conference',
            'dates' => '3–4 August 2027',
            'venue' => 'Hotel Santika Premiere Padang',
            'organizer' => 'Faculty of Agriculture, Universitas Andalas',
        ];
    }
}
