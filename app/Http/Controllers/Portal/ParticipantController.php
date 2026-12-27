<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\CommunicationChannel;
use App\Models\Event;
use App\Models\IssuedDocument;
use App\Models\Registration;
use App\Models\RegistrationFee;
use App\Models\UserAccount;
use App\Services\Doku;
use App\Services\OnlinePayments;
use App\Services\PaperFamily;
use App\Services\PublicContent;
use App\Support\DateTimeline;
use App\Support\ParticipantJourney;
use App\Support\Slides;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParticipantController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('portal.participant.dashboard');
    }

    private function page(Request $request, string $view): View
    {
        /** @var UserAccount $user */
        $user = $request->user();
        $user->loadMissing(['role', 'participant']);
        $registrations = Registration::query()
            ->where('id_participant', $user->participant?->id_participant ?? 0)
            ->with(['event', 'registrationPeriod', 'invoice', 'abstractSubmission', 'participantFiles', 'attendance'])
            ->latest('id_registration')->get();
        $papers = ParticipantJourney::papers($registrations);
        $forEvent = in_array($view, ['participant.attendance-qr', 'participant.certificate', 'participant.full-paper'], true);
        // Peserta dengan beberapa abstrak bisa memilih lewat ?id_registration=; hanya miliknya sendiri yang dikenali.
        $registration = $registrations->firstWhere('id_registration', $request->integer('id_registration')) ?? ParticipantJourney::focus($papers, $forEvent);
        $family = app(PaperFamily::class);
        $documents = IssuedDocument::query()->whereIn('id_registration', $registrations->pluck('id_registration'))->get();

        return view($view, [
            'role' => 'participant',
            'roleName' => $user->participant?->full_name ?: __('asic-nav.portal_participant'),
            'userName' => $user->participant?->full_name ?: $user->email,
            'participant' => $user->participant,
            'registrations' => $registrations,
            'registration' => $registration,
            'papers' => $papers,
            'slidesMissing' => Slides::missingFrom($papers),
            'paperBlock' => $registration ? $family->blocker($registration) : 'cancelled',
            'papersLeft' => $registration ? max(0, PaperFamily::MAX_PAPERS - $family->counted($registration)->count()) : 0,
            'documents' => $documents,
            'group' => CommunicationChannel::groupFor($papers->first(fn (Registration $r) => $r->isConfirmed())),
            'events' => $view === 'participant.registration' ? Event::query()->where('status_event', 'Aktif')->get() : collect(),
            'fees' => $view === 'participant.registration' ? RegistrationFee::query()->whereHas('event', fn ($q) => $q->where('status_event', 'Aktif'))->whereHas('registrationPeriod', fn ($q) => $q->where('status_periode', 'Aktif'))->with(['event', 'registrationPeriod'])->get() : collect(),
        ]);
    }

    public function dashboard(Request $request, ParticipantJourney $journey, PublicContent $content): View
    {
        $view = $this->page($request, 'participant.dashboard');
        /** @var Registration|null $current */
        $current = $view->getData()['registration'];
        $event = $current?->event ?? $content->activeEvent();

        return $view->with([
            'journey' => $current ? $journey->evaluate($current) : null,
            'milestones' => $content->importantDates($event)
                ->reject(fn ($d) => DateTimeline::isInternal($d) || ($d->tanggal_selesai ?? $d->tanggal_mulai)?->copy()->endOfDay()->isPast())->take(4),
            'contacts' => $content->contacts($event),
            'showStay' => $current?->attendance_mode === 'Luring' && $content->places($content->activeEvent())->isNotEmpty(),
            'latestNotifications' => NotificationResource::collection($request->user()->notifications()->latest()->take(3)->get())->resolve(),
        ]);
    }

    public function registration(Request $request): View
    {
        return $this->page($request, 'participant.registration');
    }

    public function abstract(Request $request): View
    {
        $view = $this->page($request, 'participant.abstract');
        /** @var Registration|null $current */
        $current = $view->getData()['registration'];
        $adding = $request->boolean('baru') && $view->getData()['paperBlock'] === null;

        // Baru saja mengirim: kabar berhasil + ajakan mengirim abstrak lain. Hilang bila halamannya dimuat ulang.
        $sent = ! $adding && $request->boolean('terkirim') && $current?->abstractSubmission?->status_abstrak === 'Diajukan';
        $offer = $adding || ($sent && $view->getData()['paperBlock'] === null);

        return $view->with(['adding' => $adding, 'sent' => $sent, 'quotes' => $offer ? app(PaperFamily::class)->quotes($current) : []]);
    }

    public function checkout(Request $request): View
    {
        $view = $this->page($request, 'participant.payment.checkout');
        $invoice = $view->getData()['registration']?->invoice;

        $doku = app(Doku::class);

        return $view->with('payFirst', $invoice ? app(PaperFamily::class)->waitsForFull($invoice) : null)
            ->with('online', $doku->availableFor($request->user()) ? app(OnlinePayments::class)->quote($invoice) : null)
            ->with('onlineTest', $doku->sandbox());
    }

    public function paymentStatus(Request $request): View
    {
        return $this->page($request, 'participant.payment.status');
    }

    public function documents(Request $request): View
    {
        return $this->page($request, 'participant.documents');
    }

    public function attendance(Request $request): View
    {
        return $this->page($request, 'participant.attendance-qr');
    }

    public function fullPaper(Request $request): View
    {
        return $this->page($request, 'participant.full-paper');
    }

    public function profile(Request $request): View
    {
        return $this->page($request, 'participant.profile');
    }

    public function refund(Request $request): View
    {
        return $this->page($request, 'participant.refund');
    }

    public function notifications(Request $request): View
    {
        return $this->page($request, 'participant.notifications');
    }

    public function certificate(Request $request): View
    {
        return $this->page($request, 'participant.certificate');
    }
}
