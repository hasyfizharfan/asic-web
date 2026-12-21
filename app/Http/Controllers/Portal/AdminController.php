<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DigitalSignatureController;
use App\Http\Controllers\DocumentTemplateController;
use App\Models\AbstractReview;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\Role;
use App\Services\ArchiveService;
use App\Services\DocumentRenderer;
use App\Services\ReportService;
use App\Support\CertificateLayout;
use App\Support\PermissionMatrix;
use App\Support\SignatureLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing('role');
        $reports = app(ReportService::class);
        $canSeePayments = app(PermissionMatrix::class)->allows($user, 'verify_payment', 'view_only');
        $payments = $canSeePayments ? $reports->payments([]) : null;

        $activity = collect()
            ->merge(Registration::query()->with('participant.userAccount')->latest('registration_date')->limit(5)->get()->map(fn (Registration $registration) => [
                'type' => 'Registrasi', 'description' => $registration->participant?->userAccount?->email ?? 'Registrasi',
                'timestamp' => $registration->registration_date, 'url' => null,
            ]))
            ->merge($canSeePayments ? DB::table('payment_verification as pv')->join('payment_proof as pp', 'pp.id_payment_proof', '=', 'pv.id_payment_proof')
                ->join('invoice as i', 'i.id_invoice', '=', 'pp.id_invoice')->join('registration as r', 'r.id_registration', '=', 'i.id_registration')
                ->join('participant as p', 'p.id_participant', '=', 'r.id_participant')->join('user_account as u', 'u.id_user', '=', 'p.id_user')
                ->orderByDesc('pv.tanggal_verifikasi')->limit(5)->get(['pv.hasil_verifikasi', 'pv.tanggal_verifikasi', 'u.email'])
                ->map(fn ($payment) => ['type' => 'Verifikasi pembayaran', 'description' => $payment->hasil_verifikasi.' · '.$payment->email, 'timestamp' => Carbon::parse($payment->tanggal_verifikasi), 'url' => null]) : collect())
            ->merge(AbstractReview::query()->with('abstractSubmission')->latest('tanggal_review')->limit(5)->get()->map(fn (AbstractReview $review) => [
                'type' => 'Review abstrak', 'description' => $review->abstractSubmission?->judul_abstrak ?? 'Review abstrak',
                'timestamp' => $review->tanggal_review, 'url' => null,
            ]))
            ->sortByDesc(fn (array $row) => $row['timestamp'] ? (string) $row['timestamp'] : '')
            ->take(10)->values();

        $activePeriod = RegistrationPeriod::query()->with('event')->where('status_periode', 'Aktif')->orderBy('tanggal_mulai')->first();

        return view('admin.overview', [
            'role' => 'admin', 'roleName' => $user->role?->nama_role ?? Role::ROLE_ADMIN,
            'registrations' => $reports->registrations([]), 'abstracts' => $reports->abstracts([]),
            'payments' => $payments, 'canSeePayments' => $canSeePayments,
            'activePeriod' => $activePeriod, 'activity' => $activity,
        ]);
    }

    public function overview(): RedirectResponse
    {
        return redirect()->route('portal.admin.dashboard');
    }

    public function users(): View
    {
        return view('admin.users');
    }

    public function permissions(): View
    {
        return view('admin.permissions');
    }

    public function signatures(Request $request): View
    {
        return view('admin.signatures', [
            'canManageSignatures' => app(PermissionMatrix::class)->allows($request->user(), 'manage_digital_signatures'),
            'signers' => DigitalSignatureController::cards(),
        ]);
    }

    /** Papan desain sertifikat; contoh isinya bukan data peserta mana pun. */
    public function certificate(DocumentRenderer $renderer): View
    {
        $context = DocumentTemplateController::sampleContext('001/CERT/4th ASIC/2027') + ['signer' => $renderer->signer('Sertifikat')];

        return view('admin.certificate', [
            'layout' => CertificateLayout::current(),
            'original' => CertificateLayout::default(),
            'samples' => ['presenter' => CertificateLayout::values($context), 'listener' => CertificateLayout::values(['participation_type' => 'Listener', 'is_presenter' => false] + $context)],
            'signers' => CertificateLayout::signers(),
            'urls' => ['save' => '/api/certificate-layout', 'draft' => '/api/certificate-layout/draft', 'upload' => '/api/certificate-layout/assets', 'asset' => '/api/certificate-layout/assets'],
        ]);
    }

    /** Papan letak tanda tangan dan stempel di LoA, surat penolakan, invoice, dan receipt. */
    public function letters(Request $request): View
    {
        $doc = (string) $request->query('doc', 'LOA');

        return view('admin.letters', [
            'doc' => in_array($doc, SignatureLayout::DOCUMENTS, true) ? $doc : 'LOA',
            'layouts' => SignatureLayout::all(), 'defaults' => SignatureLayout::clean([]),
            'urls' => ['save' => '/api/signature-layout', 'draft' => '/api/signature-layout/draft', 'asset' => '/api/signature-layout/assets'],
        ]);
    }

    public function templates(): View
    {
        return view('admin.templates');
    }

    public function settings(): View
    {
        return view('admin.settings');
    }

    /** Fase 1: pengelolaan konten publik (permission manage_website_content). */
    public function content(): View
    {
        return view('admin.content');
    }

    public function archive(ArchiveService $archive): View
    {
        $editions = $archive->query()->get()->map(fn ($event) => ['event' => $event, 'stats' => $archive->stats($event)]);

        return view('admin.archive', ['editions' => $editions]);
    }
}
