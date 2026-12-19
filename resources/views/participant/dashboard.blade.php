@extends('layouts.portal', ['role' => 'participant', 'roleName' => $participant?->full_name ?: __('asic-nav.portal_participant'), 'userName' => $participant?->full_name ?: auth()->user()->email])

@php
    $t = trans('asic-participant.portal.dashboard');
    $reg = $registration;
    $abstract = $reg?->abstractSubmission;
    $invoice = $reg?->invoice;
    $current = $journey['current'] ?? null;
    $q = $reg ? ['id_registration' => $reg->id_registration] : [];
    $trackLabel = match ($reg?->participation_type) {
        'Oral Presenter' => __('asic-participant.role_oral'),
        'Poster Presenter' => __('asic-participant.role_poster'),
        'Listener' => __('asic-participant.role_listener'),
        default => $reg?->participation_type,
    };
    $event = $reg?->event;
    $eventDate = $event?->tanggal_mulai ? \App\Support\DateRange::format($event->tanggal_mulai, $event->tanggal_selesai) : __('asic-landing.hero_info.tba');
    $due = $invoice?->tanggal_jatuh_tempo_baru ?? $invoice?->tanggal_jatuh_tempo;
    $actionKey = match (true) {
        $journey === null => null,
        $current === null => 'done',
        $current === 'selection' && $abstract?->status_abstrak === 'Ditolak' => 'selection_failed',
        $current === 'payment' && $invoice?->status_pembayaran === 'Ditolak' => 'payment_rejected',
        $current === 'payment' && in_array($invoice?->status_pembayaran, ['Kedaluwarsa', 'Kadaluwarsa'], true) => 'payment_failed',
        default => $current,
    };
    $actionRoute = match ($actionKey) {
        'abstract', 'selection' => 'portal.participant.abstract',
        'payment', 'payment_rejected', 'payment_failed', 'verification' => 'portal.participant.payment.checkout',
        'reregistration', 'seminar' => 'portal.participant.attendance',
        'certificate', 'done' => 'portal.participant.certificate',
        default => 'portal.participant.documents',
    };
    $actionParams = [
        'title' => $abstract?->judul_abstrak ?? '-',
        'invoice' => $invoice?->nomor_invoice ?? '',
        'due' => $due ? \Illuminate\Support\Carbon::parse($due)->translatedFormat('j F Y') : '-',
    ];
    $quick = collect($participantNav ?? [])->reject(fn ($item) => ($item['route'] ?? '') === 'portal.participant.dashboard');
    $stepIcons = ['account' => 'person', 'registration' => 'how_to_reg', 'abstract' => 'description', 'selection' => 'rule', 'loa_invoice' => 'receipt_long', 'payment' => 'payments', 'verification' => 'verified', 'reregistration' => 'qr_code_scanner', 'seminar' => 'groups', 'certificate' => 'workspace_premium'];
    $statusTone = fn (?string $s) => match ($s) {
        'Diterima', 'Terverifikasi', 'Terdaftar' => 'bg-[#E6F4EA] text-primary',
        'Ditolak', 'Kedaluwarsa', 'Kadaluwarsa', 'Dibatalkan' => 'bg-error-container text-on-error-container',
        'Diajukan', 'Menunggu Verifikasi' => 'bg-[#E8F0FE] text-[#1a4fa0]',
        default => 'bg-[#FEF6D8] text-[#7a5d00]',
    };
    $stepKeys = collect($journey['steps'] ?? []);
    $stepTotal = $stepKeys->count();
    $stepNow = $current ? $stepKeys->search(fn ($s) => $s['key'] === $current) + 1 : $stepTotal;
    $mustPay = in_array($actionKey, ['payment', 'payment_rejected'], true) && $invoice;
    $alert = in_array($actionKey, ['selection_failed', 'payment_rejected', 'payment_failed'], true);
    $h2 = 'flex items-center gap-2.5 text-xl font-bold text-on-surface';
@endphp

@section('content')
<main class="space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
        <div>
            <h1 class="text-[30px] font-bold leading-tight sm:text-[36px]">{{ str_replace(':name', $participant?->full_name ?: auth()->user()->email, $t['hello']) }}</h1>
            <p class="mt-1 text-[17px] text-on-surface-variant">
                @if($reg)<b class="text-primary">{{ $trackLabel }}</b> · {{ \App\Support\StatusLabel::of($reg->attendance_mode) }} · {{ $eventDate }}@else{{ $participant?->institution ?: 'ASIC 2027' }}@endif
            </p>
        </div>
        @if($reg)<p class="text-[17px] font-bold text-on-surface-variant">{{ $t['paper_id'] }} <span class="text-on-surface">#{{ $reg->id_registration }}</span></p>@endif
    </header>

    @if(! $reg)
        <section class="flex flex-col gap-5 rounded-2xl bg-primary p-6 text-white sm:p-8 lg:flex-row lg:items-center lg:justify-between">
            <div><h2 class="text-[26px] font-bold leading-tight sm:text-[30px]">{{ $t['start_title'] }}</h2><p class="mt-2 text-lg text-white/95">{{ $t['start_body'] }}</p></div>
            <a href="{{ route('portal.participant.registration') }}" class="inline-flex min-h-12 w-fit shrink-0 items-center gap-2 rounded-xl bg-[#F5C518] px-6 text-[17px] font-bold text-[#182820] hover:bg-[#fed649]">{{ $t['start_registration'] }} <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_forward</span></a>
        </section>
    @else
        @if($journey['cancelled'])
            <div role="alert" class="rounded-2xl bg-error-container p-5 text-[17px] font-bold text-on-error-container">{{ $t['cancelled'] }}</div>
        @endif

        {{-- Langkah berikutnya: hal terpenting di halaman ini --}}
        @php $action = $t['actions'][$actionKey] ?? $t['actions']['loa_invoice']; @endphp
        <section class="rounded-2xl p-6 text-white sm:p-8 {{ $alert ? 'bg-[#8c1d18]' : 'bg-primary' }}">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <p class="flex items-center gap-2 text-[17px] font-bold text-[#F5C518]"><span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ $stepIcons[$current] ?? 'flag' }}</span>{{ $t['next_action'] }}</p>
                    <h2 class="mt-1.5 text-[26px] font-bold leading-tight sm:text-[32px]">{{ __('asic-participant.portal.dashboard.actions.'.$actionKey.'.title', $actionParams) }}</h2>
                    <p class="mt-2 text-lg leading-snug text-white/95">{{ __('asic-participant.portal.dashboard.actions.'.$actionKey.'.body', $actionParams) }}</p>
                    @if($mustPay)
                        <dl class="mt-5 flex flex-wrap gap-x-10 gap-y-3">
                            <div><dt class="text-[15px] text-white/85">{{ $t['total'] }}</dt><dd class="text-3xl font-bold tabular-nums">{{ \App\Support\Currency::format($invoice->total_tagihan, $invoice->mata_uang) }}</dd></div>
                            @if($due)<div><dt class="text-[15px] text-white/85">{{ $t['due'] }}</dt><dd class="text-3xl font-bold">{{ \Illuminate\Support\Carbon::parse($due)->translatedFormat('j F Y') }}</dd></div>@endif
                        </dl>
                    @endif
                </div>
                <a href="{{ route($actionRoute, $q) }}" class="inline-flex min-h-12 w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-[#F5C518] px-6 text-[17px] font-bold text-[#182820] hover:bg-[#fed649] sm:w-fit">{{ $action['cta'] }} <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_forward</span></a>
            </div>
            <div class="mt-6">
                <div class="h-2 overflow-hidden rounded-full bg-white/25"><div class="h-full rounded-full bg-[#F5C518]" style="width: {{ $stepTotal ? round(100 * ($current ? $stepNow - 1 : $stepTotal) / $stepTotal) : 0 }}%"></div></div>
                <p class="mt-2 text-[16px] font-bold">{{ str_replace([':n', ':total'], [$stepNow, $stepTotal], $t['step_of']) }}</p>
            </div>
        </section>

        <details class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5 sm:hidden">
            <summary class="cursor-pointer text-[17px] font-bold text-primary">{{ $t['all_steps'] }}</summary>
            <ol class="mt-4 space-y-3">
                @foreach($journey['steps'] as $i => $step)
                    <li class="flex items-center gap-3 text-[17px]">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[15px] font-bold {{ match ($step['state']) { 'done' => 'bg-primary text-white', 'current' => 'bg-[#F5C518] text-[#182820]', 'failed' => 'bg-error text-white', default => 'bg-surface-container text-on-surface-variant' } }}">@if($step['state'] === 'done')<span class="material-symbols-outlined text-[18px]">check</span>@else{{ $i + 1 }}@endif</span>
                        <span class="flex-1 {{ $step['state'] === 'upcoming' ? 'text-on-surface-variant' : 'font-bold' }}">{{ $t['steps'][$step['key']] }}</span>
                    </li>
                @endforeach
            </ol>
        </details>

        {{-- Stepper tahapan --}}
        <section aria-label="{{ $t['progress'] }}" class="hidden overflow-x-auto rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6 sm:block">
            <h2 class="{{ $h2 }} mb-5">{{ $t['progress'] }}</h2>
            <ol class="flex min-w-[780px] items-start">
                @foreach($journey['steps'] as $i => $step)
                    @php $state = $step['state']; @endphp
                    <li class="relative flex flex-1 flex-col items-center text-center" @if($state === 'current' || $state === 'failed') aria-current="step" @endif>
                        @if(! $loop->last)
                            <span class="absolute left-1/2 top-[19px] h-[3px] w-full {{ $state === 'done' ? 'bg-primary' : 'bg-surface-container-highest' }}" aria-hidden="true"></span>
                        @endif
                        <span class="relative z-10 flex h-10 w-10 items-center justify-center rounded-full text-[17px] font-bold
                            {{ match ($state) { 'done' => 'bg-primary text-white', 'current' => 'bg-[#F5C518] text-[#182820] ring-4 ring-[#FEF6D8]', 'failed' => 'bg-error text-white ring-4 ring-error-container', default => 'bg-surface-container text-on-surface-variant' } }}">
                            @if($state === 'done')<span class="material-symbols-outlined text-[18px]">check</span>
                            @elseif($state === 'failed')<span class="material-symbols-outlined text-[18px]">priority_high</span>
                            @else{{ $i + 1 }}@endif
                        </span>
                        <span class="mt-2 px-1 text-[15px] leading-tight {{ $state === 'upcoming' ? 'text-on-surface-variant' : 'font-bold text-on-surface' }}">{{ $t['steps'][$step['key']] }}</span>
                        @if(in_array($state, ['current', 'failed'], true))<span class="mt-1 text-sm font-bold {{ $state === 'failed' ? 'text-error' : 'text-[#7a5d00]' }}">{{ $t['states'][$state] }}</span>@endif
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                {{-- Ringkasan --}}
                <section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6">
                    @php $badge = $reg->isPresenter() ? ($abstract?->status_abstrak ?? $t['not_submitted']) : ($invoice?->status_pembayaran ?? $reg->registration_status); @endphp
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="{{ $h2 }}"><span class="material-symbols-outlined text-primary" aria-hidden="true">assignment</span>{{ $reg->isPresenter() ? $t['summary'] : $t['registration_summary'] }}</h2>
                        <span class="rounded-full px-4 py-1.5 text-[16px] font-bold {{ $statusTone($badge) }}">{{ \App\Support\StatusLabel::of($badge) }}</span>
                    </div>
                    @if($reg->isPresenter() && $abstract)
                        <p class="mt-4 text-[20px] font-bold leading-snug">{{ $abstract->judul_abstrak }}</p>
                    @endif
                    @php
                        $facts = $reg->isPresenter()
                            ? [[$t['scope'], config('abstract-scopes.'.$abstract?->scope, $abstract?->scope ?? '-')], [$t['mode'], $abstract?->metode_presentasi ?? '-'], [$t['submitted_at'], $abstract?->tanggal_submit ? \Illuminate\Support\Carbon::parse($abstract->tanggal_submit)->translatedFormat('j M Y') : '-']]
                            : [[$t['attendance_mode'], \App\Support\StatusLabel::of($reg->attendance_mode)], ['Invoice', $invoice?->nomor_invoice ?? '-'], [$t['total'], $invoice ? \App\Support\Currency::format($invoice->total_tagihan, $invoice->mata_uang) : '-']];
                    @endphp
                    <dl class="mt-5 grid gap-x-6 gap-y-4 border-t border-surface-container-highest pt-5 sm:grid-cols-3">
                        @foreach($facts as [$label, $value])
                            <div><dt class="text-[15px] text-on-surface-variant">{{ $label }}</dt><dd class="mt-0.5 text-[18px] font-bold leading-snug">{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                    <div class="mt-6 flex flex-wrap gap-3">
                        @if($reg->isPresenter())<a href="{{ route('portal.participant.abstract', $q) }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border-2 border-primary px-5 text-[16px] font-bold text-primary hover:bg-[#E6F4EA]">{{ $t['manage_abstract'] }}</a>@endif
                        <a href="{{ route('portal.participant.documents', $q) }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border-2 border-primary px-5 text-[16px] font-bold text-primary hover:bg-[#E6F4EA]"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">folder</span>{{ $t['documents'] }} ({{ $documents->where('id_registration', $reg->id_registration)->count() }})</a>
                    </div>
                </section>

                @if($channel)
                    <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#E6F4EA] text-primary"><span class="material-symbols-outlined">forum</span></span>
                            <div><h2 class="font-bold">{{ $t['community'] }}</h2><p class="text-xs text-on-surface-variant">{{ $t['community_body'] }}</p></div>
                        </div>
                        <a href="{{ $channel->url }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center gap-2 rounded-[9px] bg-primary px-5 py-2 text-sm font-bold text-white hover:bg-primary-container"><span class="material-symbols-outlined text-[18px]">group</span>{{ $t['join'] }} ({{ $channel->nama_kanal }})</a>
                    </section>
                @endif

                @if($registrations->count() > 1)
                    <section class="space-y-3">
                        <h2 class="{{ $h2 }}">{{ $t['my_registrations'] }}</h2>
                        @foreach($registrations as $item)
                            <article class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-4">
                                <div><h3 class="font-bold">{{ $item->event?->nama_event ?? 'ASIC 2027' }}</h3><p class="text-xs text-on-surface-variant">#{{ $item->id_registration }} · {{ $item->participation_type }} · {{ \App\Support\StatusLabel::of($item->registration_status) }}</p></div>
                                <div class="flex flex-wrap gap-3 text-sm">
                                    @if($item->invoice)<a class="font-semibold text-primary" href="{{ route('portal.participant.payment.checkout', ['id_registration' => $item->id_registration]) }}">Invoice {{ $item->invoice->nomor_invoice }}</a>@endif
                                    <a class="font-semibold text-primary" href="{{ route('portal.participant.documents', ['id_registration' => $item->id_registration]) }}">{{ $t['documents'] }}</a>
                                </div>
                            </article>
                        @endforeach
                    </section>
                @endif

                <section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6">
                    <h2 class="{{ $h2 }}"><span class="material-symbols-outlined text-primary">notifications</span>{{ $t['latest_notifications'] }}</h2>
                    <x-ui.spam-note class="mt-3" />
                    <ul class="mt-3 space-y-3">
                        @forelse($latestNotifications as $note)
                            <li class="border-b border-surface-container-highest pb-3 last:border-0 last:pb-0">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-[17px] font-bold {{ $note['read_at'] ? '' : 'text-primary' }}">{{ $note['title'] }}</p>
                                    <span class="shrink-0 text-[11px] text-on-surface-variant">{{ $note['created_at'] ? \Illuminate\Support\Carbon::parse($note['created_at'])->diffForHumans() : '' }}</span>
                                </div>
                                <p class="mt-0.5 text-sm text-on-surface-variant">{{ $note['body'] }}</p>
                            </li>
                        @empty
                            <li class="text-sm text-on-surface-variant">{{ $t['no_notifications'] }}</li>
                        @endforelse
                    </ul>
                    <a href="{{ route('portal.participant.notifications') }}" class="mt-3 block text-center text-sm font-semibold text-primary">{{ $t['all_notifications'] }}</a>
                </section>
            </div>

            <aside class="space-y-6">
                <section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6">
                    <h2 class="{{ $h2 }}"><span class="material-symbols-outlined text-primary">calendar_month</span>{{ $t['milestones'] }}</h2>
                    <ul class="mt-4 space-y-4">
                        @forelse($milestones as $date)
                            @php $past = \Illuminate\Support\Carbon::parse($date->tanggal_selesai ?? $date->tanggal_mulai)->endOfDay()->isPast(); @endphp
                            <li class="border-l-4 py-0.5 pl-3 {{ $past ? 'border-surface-container-highest opacity-70' : 'border-[#F5C518]' }}">
                                <p class="text-[17px] font-bold leading-snug">{{ app()->getLocale() === 'en' ? ($date->label_en ?: $date->label_id) : ($date->label_id ?: $date->label_en) }}</p>
                                <p class="text-[16px] text-on-surface-variant">{{ $date->tanggal_mulai->translatedFormat('j M Y') }}@if($date->tanggal_selesai) – {{ $date->tanggal_selesai->translatedFormat('j M Y') }}@endif</p>
                            </li>
                        @empty
                            <li class="text-sm text-on-surface-variant">{{ $t['no_milestones'] }}</li>
                        @endforelse
                    </ul>
                </section>

                <section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6">
                    <h2 class="{{ $h2 }}"><span class="material-symbols-outlined text-primary">support_agent</span>{{ $t['helpdesk'] }}</h2>
                    <ul class="mt-3 space-y-2">
                        @forelse($contacts as $contact)
                            <li class="rounded-xl bg-surface-container-low p-3 text-sm">
                                <p class="font-semibold">{{ $contact->nama }}</p>
                                <p class="text-xs text-on-surface-variant">{{ app()->getLocale() === 'en' ? ($contact->peran_en ?: $contact->peran_id) : ($contact->peran_id ?: $contact->peran_en) }}</p>
                                @if($contact->email)<a href="mailto:{{ $contact->email }}" class="mt-1 block font-mono text-xs text-primary">{{ $contact->email }}</a>@endif
                                @if($contact->whatsapp)<a href="https://wa.me/{{ preg_replace('/\D+/', '', $contact->whatsapp) }}" target="_blank" rel="noopener" class="block font-mono text-xs text-primary">WhatsApp {{ $contact->whatsapp }}</a>@endif
                            </li>
                        @empty
                            <li class="text-sm text-on-surface-variant">{{ $t['helpdesk_empty'] }}</li>
                        @endforelse
                    </ul>
                </section>
            </aside>
        </div>
    @endif

    {{-- Di HP menu samping tersembunyi, jadi semua halaman disediakan di sini --}}
    <nav aria-label="{{ $t['menu'] }}" class="lg:hidden">
        <h2 class="{{ $h2 }}">{{ $t['menu'] }}</h2>
        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
            @foreach($quick as $item)
                <a href="{{ \Illuminate\Support\Facades\Route::has($item['route'] ?? '') ? route($item['route'], $q) : '#' }}" class="flex min-h-14 items-center gap-2.5 rounded-xl border border-surface-container-highest bg-surface-container-lowest px-3 py-2 text-[16px] font-bold leading-tight hover:border-primary"><span class="material-symbols-outlined text-[22px] text-primary" aria-hidden="true">{{ $item['icon'] ?? 'circle' }}</span>{{ $item['label'] }}</a>
            @endforeach
        </div>
    </nav>
</main>
@endsection
