<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\UserAccount;
use App\Notifications\PasswordResetLink;
use App\Services\PasswordResetTokens;
use App\Services\SeminarRegistrar;
use App\Support\MailGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PasswordResetController extends Controller
{
    public function __construct(private readonly PasswordResetTokens $tokens) {}

    /**
     * Kontak bantuan sekretariat seminar sesuai petunjuk di UI.
     */
    protected string $supportContact = 'asic@agr.unand.ac.id';

    /**
     * Mengirimkan link reset kata sandi (KF-08).
     */
    #[OA\Post(
        path: '/api/password/email',
        summary: 'Kirim Tautan Pemulihan Kata Sandi',
        description: 'Menghasilkan token reset kata sandi unik dan mengirimkannya ke alamat email pengguna terdaftar.',
        tags: ['Reset Kata Sandi'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'author@univ.ac.id'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Tautan reset kata sandi berhasil dikirim',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string'),
                        new OA\Property(property: 'dispatch_status', type: 'string', example: 'sent'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 422, description: 'Format email tidak valid'),
        ]
    )]
    #[OA\Post(
        path: '/api/password/forgot',
        summary: 'Kirim Tautan Pemulihan Kata Sandi (Alias)',
        description: 'Endpoint alternatif pengiriman token reset kata sandi.',
        tags: ['Reset Kata Sandi'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'author@univ.ac.id'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Tautan reset kata sandi berhasil dikirim'),
        ]
    )]
    public function sendResetLinkEmail(ForgotPasswordRequest $request): JsonResponse|RedirectResponse
    {
        $email = strtolower(trim($request->validated('email')));

        $user = UserAccount::where('email', $email)->where('status_akun', 'Aktif')->first();
        if ($user) {
            $link = new PasswordResetLink($this->tokens->create($user));
            // Dikirim setelah respons: jawaban sama cepat untuk email terdaftar maupun tidak, dan gangguan server email tidak menjadi error 500.
            dispatch(function () use ($user, $link): void {
                try {
                    $user->notifyNow($link->locale(MailGuard::localeForCountry($user->participant?->country)));
                } catch (Throwable $e) {
                    Log::error('password_reset.mail_failed', ['id_user' => $user->id_user, 'error' => $e->getMessage()]);
                }
            })->afterResponse();
        }

        $message = __('asic-api.messages.jika_alamat_email_terdaftar_instruksi_reset_kata_s');

        return $request->expectsJson() ? response()->json(['success' => true, 'message' => $message]) : back()->with('status', $message);
    }

    /**
     * Memproses reset kata sandi baru pengguna (KF-08).
     */
    #[OA\Post(
        path: '/api/password/reset',
        summary: 'Eksekusi Pembaruan Kata Sandi Baru',
        description: 'Memvalidasi token reset dan memperbarui kata sandi akun pengguna.',
        tags: ['Reset Kata Sandi'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'token', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'author@univ.ac.id'),
                    new OA\Property(property: 'token', type: 'string', example: 'abcdef123456...'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'NewSecret123#'),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'NewSecret123#'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Kata sandi berhasil diperbarui',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Kata sandi berhasil diperbarui.'),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Pengguna tidak ditemukan'),
            new OA\Response(response: 422, description: 'Token tidak valid atau kedaluwarsa'),
        ]
    )]
    public function resetPassword(ResetPasswordRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $email = strtolower(trim($validated['email']));

        $user = UserAccount::where('email', $email)->with('role')->first();
        if (! $user || ! $this->tokens->valid($email, $validated['token'])) {
            return $this->responseError($request, __('asic-auth.forgot.invalid_body'));
        }

        // Update kata sandi baru pada tabel user_account
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);
        // Tautan reset dikirim ke email ini, jadi email terbukti milik pengguna.
        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
            app(SeminarRegistrar::class)->completePending($user->participant);
        }

        // Hapus token yang telah berhasil digunakan
        $this->tokens->forget($email);
        // Keluarkan akun dari semua perangkat lain.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id_user)->delete();
        }

        $message = __('asic-api.messages.kata_sandi_berhasil_diperbarui_silakan_masuk_mengg');
        $login = AuthPageController::loginUrlForRole($user->role?->nama_role);
        if ($request->hasSession()) {
            $request->session()->flash('password_reset_email', $email);
        }

        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $message, 'data' => ['redirect_url' => $login]])
            : redirect()->to($login);
    }

    /**
     * Helper untuk mengembalikan respons error baik JSON maupun Web Redirect.
     */
    protected function responseError(
        Request $request,
        string $message,
        int $status = Response::HTTP_UNPROCESSABLE_ENTITY
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'support_contact' => $this->supportContact,
            ], $status);
        }

        return back()->withErrors(['email' => $message]);
    }
}
