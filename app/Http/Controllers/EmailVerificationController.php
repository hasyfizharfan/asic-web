<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\UserAccount;
use App\Services\EmailVerifier;
use App\Services\SeminarRegistrar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Verifikasi email peserta yang mendaftar sendiri: kode 6 angka, dengan tautan bertanda tangan sebagai cadangan. */
class EmailVerificationController extends Controller
{
    /** Tautan dari email: tidak perlu login; keabsahan dijamin tanda tangan URL + hash email. */
    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = UserAccount::find($id);
        if (! $user || ! hash_equals(sha1(strtolower($user->email)), $hash)) {
            return redirect()->route('auth.participant.login')->with('verify_status', 'invalid');
        }

        // Halaman khusus "email terverifikasi" (permintaan panitia Des 2026), bukan sekadar pesan di halaman masuk.
        return redirect()->route('auth.email.verified')->with($this->complete($user));
    }

    /** Kode 6 angka. Jawaban gagal selalu sama, jadi tidak bisa dipakai menebak email terdaftar. */
    public function verifyCode(Request $request, EmailVerifier $verifier): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:100'], 'code' => ['required', 'digits:6']]);
        $user = UserAccount::with(['role', 'participant'])->where('email', strtolower(trim($data['email'])))->first();

        if (! $user || ! self::isParticipant($user) || ! $verifier->check($user, $data['code'])) {
            return response()->json(['success' => false, 'message' => __('asic-auth.code.wrong')], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $status = $this->complete($user);
        if ($request->hasSession()) {
            foreach ($status as $key => $value) {
                $request->session()->flash($key, $value);
            }
            $request->session()->forget('verify_email');
        }

        return response()->json(['success' => true, 'message' => __('asic-auth.verify.verified_title'), 'data' => ['redirect_url' => route('auth.email.verified')]]);
    }

    /** Kirim ulang kode. Jawaban selalu sama agar tidak bisa dipakai menebak email terdaftar. */
    public function resend(Request $request, EmailVerifier $verifier): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:100']]);
        $user = UserAccount::with(['role', 'participant'])->where('email', strtolower(trim($data['email'])))->first();
        if ($user && $user->needsEmailVerification()) {
            $verifier->send($user);
        }

        return response()->json(['success' => true, 'message' => __('asic-auth.verify.resent')]);
    }

    /** @return array<string, mixed> isi sesi untuk halaman "email terverifikasi" */
    private function complete(UserAccount $user): array
    {
        $alreadyVerified = $user->email_verified_at !== null;
        $hadChoice = (bool) $user->participant?->pending_registration;
        if (! $alreadyVerified) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
        // Pilihan seminar dari formulir daftar baru dijadikan registrasi setelah email terbukti benar.
        $registration = app(SeminarRegistrar::class)->completePending($user->participant);

        return [
            'verify_status' => $alreadyVerified ? 'already' : 'verified', 'registered_email' => $user->email,
            'seminar_type' => $registration?->participation_type, 'seminar_failed' => $hadChoice && ! $registration,
            'seminar_free' => $registration && (float) ($registration->invoice()->value('total_tagihan') ?? 1) <= 0,
        ];
    }

    public static function isParticipant(UserAccount $user): bool
    {
        return $user->role?->nama_role === Role::ROLE_PESERTA;
    }
}
