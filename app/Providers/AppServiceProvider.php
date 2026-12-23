<?php

namespace App\Providers;

use App\Http\Requests\LoginRequest;
use App\Models\Registration;
use App\Models\Role;
use App\Observers\RegistrationObserver;
use App\Services\PublicContent;
use App\Support\ParticipantJourney;
use App\Support\PermissionMatrix;
use App\Support\PortalNav;
use App\Support\Slides;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Registration::observe(RegistrationObserver::class);

        // Audit QA 18 Nov 2026: batasi tebakan kata sandi & spam pendaftaran. Per IP dibuat longgar
        // karena peserta satu kampus bisa berbagi IP yang sama (NAT).
        RateLimiter::for('login', fn (Request $r) => [
            // Isian yang sama dengan yang dipakai LoginRequest, supaya batasnya tidak bisa diakali lewat nama kolom lain.
            Limit::perMinute(5)->by('login|'.LoginRequest::identifierOf($r).'|'.$r->ip()),
            Limit::perMinute(60)->by('login-ip|'.$r->ip()),
        ]);
        RateLimiter::for('register', fn (Request $r) => Limit::perMinute(10)->by('register|'.$r->ip()));
        RateLimiter::for('verify-code', fn (Request $r) => [
            Limit::perMinute(10)->by('verify-code|'.strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perMinute(40)->by('verify-code-ip|'.$r->ip()),
        ]);
        RateLimiter::for('password', fn (Request $r) => [
            Limit::perMinute(6)->by('password|'.strtolower((string) ($r->input('email') ?? $r->input('query'))).'|'.$r->ip()),
            Limit::perMinute(20)->by('password-ip|'.$r->ip()),
        ]);

        // Nav/footer publik: tautan halaman hanya untuk halaman yang punya isi terpublikasi.
        View::composer(['layouts.public', 'layouts.info', 'public.partials.navbar'], function ($view): void {
            if (! array_key_exists('publicPages', $view->getData())) {
                $content = app(PublicContent::class);
                $view->with('publicPages', $content->availablePages($content->activeEvent()));
            }
        });

        View::composer('participant.*', function ($view): void {
            $user = auth()->user();
            $user?->loadMissing('role');
            $roleKey = match ($user?->role?->nama_role) {
                Role::ROLE_PESERTA => 'participant', Role::ROLE_SEKRETARIAT => 'secretariat',
                Role::ROLE_BENDAHARA => 'treasurer', Role::ROLE_TIM_ABSTRAK => 'reviewer', Role::ROLE_ADMIN => 'admin', default => null,
            };
            $hasPresenter = $roleKey === 'participant' && $user?->participant
                && Registration::where('id_participant', $user->participant->id_participant)->whereIn('participation_type', ['Oral Presenter', 'Poster Presenter'])->exists();
            $nav = collect(config('portal-nav.'.$roleKey, []))->filter(fn (array $item) => $roleKey !== 'participant' || app(PermissionMatrix::class)->allows($user, $item['permission'], 'view_only'))
                ->reject(fn (array $item) => $roleKey === 'participant' && ! $hasPresenter && in_array($item['route'] ?? '', ['portal.participant.full-paper', 'portal.participant.abstract'], true))
                ->map(fn (array $item) => [...$item, 'label' => __($item['label'])])->values()->all();
            $done = $roleKey === 'participant' ? ParticipantJourney::doneMenus($user?->participant) : [];
            $slidesDue = $hasPresenter && Slides::missingFrom(Registration::with(['abstractSubmission', 'invoice', 'participantFiles', 'event'])->where('id_participant', $user->participant->id_participant)->where('registration_status', 'Terdaftar')->get())->isNotEmpty();
            $nav = array_map(fn (array $item) => [...$item, 'done' => in_array($item['route'] ?? '', $done, true), 'badge' => $slidesDue && ($item['route'] ?? '') === 'portal.participant.full-paper' ? __('asic-nav.todo') : null], $nav);
            $view->with(['participantNav' => $nav, 'nav' => $nav]);
        });
        View::composer('reviewer.*', function ($view): void {
            $user = auth()->user();
            $nav = collect(config('portal-nav.reviewer', []))
                ->filter(fn (array $item) => app(PermissionMatrix::class)->allows($user, $item['permission'], 'view_only'))
                ->map(fn (array $item) => [...$item, 'label' => __($item['label'])])->values()->all();
            $view->with([
                'role' => 'reviewer',
                'roleName' => __('asic-reviewer.portal_title') ?? 'Abstract Reviewer',
                'nav' => $nav,
            ]);
        });
        View::composer('secretariat.*', function ($view): void {
            $user = auth()->user();
            $nav = collect(config('portal-nav.secretariat', []))
                ->filter(fn (array $item) => app(PermissionMatrix::class)->allows($user, $item['permission'], 'view_only'))
                ->map(fn (array $item) => [...$item, 'label' => __($item['label'])])->values()->all();
            $view->with(['secNav' => $nav, 'nav' => $nav, 'role' => 'secretariat', 'roleName' => 'Sekretariat']);
        });
        View::composer('treasurer.*', function ($view): void {
            $view->with('treasurerNav', PortalNav::for('treasurer', auth()->user()));
        });
        View::composer('directory.*', function ($view): void {
            $view->with('nav', PortalNav::for($view->getData()['portal'], auth()->user()));
        });
        View::composer('admin.*', function ($view): void {
            $user = auth()->user();
            $nav = collect(config('portal-nav.admin', []))
                ->filter(fn (array $item) => app(PermissionMatrix::class)->allows($user, $item['permission'], 'view_only'))
                ->map(fn (array $item) => [...$item, 'label' => __($item['label'])])->values()->all();
            $view->with(['adminNav' => $nav, 'nav' => $nav]);
        });
    }
}
