{{-- Dasbor peserta: satu langkah berikutnya, empat tahap ringkas, lalu notifikasi. Teks sengaja sedikit (permintaan Bang, Des 2026). --}}
@extends('layouts.portal', ['role' => 'participant', 'roleName' => __('asic-nav.dashboard'), 'userName' => $participant?->full_name ?: auth()->user()->email])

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
    $eventDate = $event?->tanggal_mulai ? \App\Support\DateRange::short($event->tanggal_mulai, $event->tanggal_selesai) : __('asic-landing.hero_info.tba');
    $free = $invoice && (float) $invoice->total_tagihan <= 0;
    $amount = $invoice ? ($free ? $t['free'] : \App\Support\Currency::format($invoice->total_tagihan, $invoice->mata_uang)) : null;
    $due = $invoice?->tanggal_jatuh_tempo_baru ?? $invoice?->tanggal_jatuh_tempo;
    $actionKey = match (true) {
        $journey === null => null,
        $current === null => 'done',
        $current === 'selection' && $abstract?->status_abstrak === 'Ditolak' => 'selection_failed',
        $current === 'selection' && $abstract?->status_abstrak === 'Revisi' => $abstract->revisionExpired() ? 'selection' : 'revision',
        $current === 'payment' && $invoice?->status_pembayaran === 'Ditolak' => 'payment_rejected',
        $current === 'payment' && in_array($invoice?->status_pembayaran, ['Kedaluwarsa', 'Kadaluwarsa'], true) => 'payment_failed',
        $journey['awaiting_release'] => 'certificate_wait',
        default => $current,
    };
    $actionRoute = match ($actionKey) {
        'abstract', 'selection', 'revision' => 'portal.participant.abstract',
        'payment', 'payment_rejected', 'payment_failed', 'verification' => 'portal.participant.payment.checkout',
        'slides' => 'portal.participant.full-paper',
        'reregistration', 'seminar' => 'portal.participant.attendance',
        'certificate', 'certificate_wait', 'done' => 'portal.participant.certificate',
        default => 'portal.participant.documents',
    };
    $actionParams = [
        'title' => $abstract?->judul_abstrak ?? '-',
        'invoice' => $invoice?->nomor_invoice ?? '',
        'amount' => $amount ?? '-',
        'due' => $due ? \App\Support\DateRange::short($due) : '-',
        'revision_due' => $abstract?->batas_revisi ? \App\Support\DateRange::short($abstract->batas_revisi) : '-',
        'date' => $eventDate,
        'release' => $event?->certificateReleaseLabel() ?? '-',
        'slides_due' => ($slidesDue = \App\Support\Slides::due($event)) ? \App\Support\DateRange::short($slidesDue) : '-',
    ];
    $alert = in_array($actionKey, ['selection_failed', 'payment_rejected', 'payment_failed'], true);
    // Masalah yang biasanya butuh jawaban panitia: tombol tanya langsung di samping tombol utama.
    $askTopic = match (true) {
        (bool) ($journey['cancelled'] ?? false) => 'cancelled',
        $actionKey === 'selection_failed' => 'abstract_rejected',
        $actionKey === 'revision' => 'abstract_revision',
        $actionKey === 'loa_invoice' && $reg->isPresenter() => 'invoice_waiting',
        $actionKey === 'payment_rejected' => 'payment_rejected',
        $actionKey === 'payment_failed' => 'payment_expired',
        $actionKey === 'certificate' => 'certificate',
        default => null,
    };
    $docs = $documents->where('id_registration', $reg?->id_registration)->keyBy('jenis_dokumen');
    $docButton = fn (string $type) => $docs->has($type) ? ['url' => '/api/documents/'.$docs[$type]->id_document.'/download', 'label' => $t['view_doc'][$type] ?? $type, 'title' => __('asic-documents.types.'.$type).' '.$docs[$type]->nomor_dokumen] : null;

    // Empat tahap: gabungan dari sembilan langkah ParticipantJourney.
    $steps = collect($journey['steps'] ?? [])->keyBy('key');
    $phaseState = function (array $keys) use ($steps): string {
        $states = collect($keys)->map(fn ($k) => $steps[$k]['state'] ?? null)->filter();

        return match (true) {
            $states->contains('failed') => 'failed',
            $states->every(fn ($s) => $s === 'done') => 'done',
            $states->contains('current') => 'current',
            default => 'upcoming',
        };
    };
    $phases = $reg ? array_filter([
        'register' => ['icon' => 'how_to_reg', 'state' => 'done', 'main' => $trackLabel, 'sub' => \App\Support\StatusLabel::of($reg->attendance_mode), 'links' => [[$t['view_registration'], route('portal.participant.registration')]], 'docs' => []],
        'abstract' => $reg->isPresenter() ? ['icon' => 'description', 'state' => $phaseState(['abstract', 'selection']), 'main' => $abstract ? \App\Support\StatusLabel::of($abstract->status_abstrak) : $t['not_submitted'], 'sub' => $abstract?->judul_abstrak, 'links' => [[$abstract ? $t['view_abstract'] : $t['actions']['abstract']['cta'], route('portal.participant.abstract', $q)]], 'docs' => [$docButton('LOA'), $docButton('Penolakan')]] : null,
        'payment' => ['icon' => 'payments', 'state' => $phaseState(['loa_invoice', 'payment', 'verification']), 'main' => $amount ?? '—', 'sub' => $invoice ? ($invoice->status_pembayaran === 'Menunggu Pembayaran' ? $t['due'].' '.$actionParams['due'] : \App\Support\StatusLabel::of($invoice->status_pembayaran)) : ($reg->isPresenter() && $abstract?->status_abstrak !== 'Diterima' ? $t['after_accepted'] : $t['preparing']), 'links' => [], 'docs' => [$docButton('Invoice'), $docButton('Receipt'), $reg->isPresenter() ? null : $docButton('LOA')]],
        'event' => ['icon' => 'groups', 'state' => $phaseState(['slides', 'reregistration', 'seminar', 'certificate']), 'main' => $eventDate, 'sub' => $event?->lokasi, 'links' => $invoice?->status_pembayaran === 'Terverifikasi' ? [[__('asic-nav.attendance_qr'), route('portal.participant.attendance', $q)]] : [], 'docs' => [$docButton('Sertifikat')]],
    ]) : [];
    $doneCount = $steps->where('state', 'done')->count();
    $percent = $steps->count() ? (int) round(100 * $doneCount / $steps->count()) : 0;
    $heroDocs = match (true) {
        in_array($actionKey, ['payment', 'payment_rejected', 'payment_failed'], true) => [$docButton('LOA'), $docButton('Invoice')],
        $actionKey === 'verification' => [$docButton('Invoice')],
        in_array($actionKey, ['slides', 'reregistration'], true) => [$docButton('LOA'), $docButton('Receipt')],
        $actionKey === 'selection_failed' => [$docButton('Penolakan')],
        $actionKey === 'done' => [$docButton('Sertifikat')],
        default => [],
    };
    $kicker = match ($actionKey) {
        'payment' => $reg->isPresenter() ? $t['kicker_accepted'] : $t['kicker_registered'],
        'slides', 'reregistration' => $t['kicker_paid'],
        'done' => $t['kicker_done'],
        default => $t['next_action'],
    };
@endphp

@section('content')
<main class="space-y-6">
    <h1 class="font-bold">{{ str_replace(':name', $participant?->full_name ?: auth()->user()->email, $t['hello']) }}</h1>

    @if(! $reg)
        <section data-tour="next" class="relative overflow-hidden rounded-3xl bg-[#06291A] p-7 text-white sm:p-10">
            <img src="{{ asset('images/asic/editions/2024.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-30">
            <div class="relative max-w-xl">
                <h2 class="text-3xl font-bold leading-tight sm:text-4xl">{{ $t['start_title'] }}</h2>
                <p class="mt-2 text-[17px] text-white/90">{{ $t['start_body'] }}</p>
                <a href="{{ route('portal.participant.registration') }}" class="mt-6 inline-flex h-12 items-center gap-2 rounded-xl bg-[#E9B41A] px-6 text-[16px] font-bold text-[#06291A] hover:bg-white">{{ $t['start_registration'] }}<span class="material-symbols-outlined asic-arrow text-[20px]" aria-hidden="true">arrow_forward</span></a>
            </div>
        </section>
        <div class="max-w-xl">@include('participant._help')</div>
    @else
        @if($journey['cancelled'])<p role="alert" class="rounded-2xl bg-error-container p-4 font-bold text-on-error-container">{{ $t['cancelled'] }}</p>@endif

        {{-- Langkah berikutnya --}}
        <section data-tour="next" class="relative overflow-hidden rounded-3xl text-white {{ $alert ? 'bg-[#7a1712]' : 'bg-[#06291A]' }}">
            <img src="{{ asset('images/asic/editions/2024-talk.jpg') }}" alt="" class="absolute inset-y-0 right-0 h-full w-full object-cover opacity-40 sm:w-3/5">
            <div class="absolute inset-0 bg-gradient-to-r {{ $alert ? 'from-[#7a1712] via-[#7a1712]/95 to-[#7a1712]/50' : 'from-[#06291A] via-[#06291A]/95 to-[#06291A]/40' }}" aria-hidden="true"></div>
            <div class="relative flex flex-col gap-8 p-7 sm:p-9 md:flex-row md:items-center md:justify-between">
                <div class="max-w-xl">
                    <p class="text-[15px] font-bold text-[#E9B41A]">{{ $kicker }}</p>
                    <h2 class="mt-1.5 text-3xl font-bold leading-tight sm:text-[38px]">{{ __('asic-participant.portal.dashboard.actions.'.$actionKey.'.title', $actionParams) }}</h2>
                    <p class="mt-2 text-[17px] text-white/90">{{ __('asic-participant.portal.dashboard.actions.'.$actionKey.'.body', $actionParams) }}</p>
                    <div class="mt-6 flex flex-wrap gap-2.5">
                        <a href="{{ route($actionRoute, $q) }}" class="inline-flex h-12 items-center gap-2 rounded-xl bg-[#E9B41A] px-6 text-[16px] font-bold text-[#06291A] hover:bg-white">{{ $t['actions'][$actionKey]['cta'] }}<span class="material-symbols-outlined asic-arrow text-[20px]" aria-hidden="true">arrow_forward</span></a>
                        @foreach(array_filter($heroDocs) as $doc)
                            <button type="button" @click="window.asicPreview(@js($doc['url']), @js($doc['title']))" class="inline-flex h-12 items-center gap-2 rounded-xl border border-white/50 px-5 text-[16px] font-bold hover:bg-white/10"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>{{ $doc['label'] }}</button>
                        @endforeach
                        @if($askTopic)<x-ui.ask :topic="$askTopic" :params="['id' => $reg->id_registration, 'invoice' => $invoice?->nomor_invoice]" dark />@endif
                    </div>
                </div>
                <div class="relative hidden h-36 w-36 shrink-0 md:block" role="img" aria-label="{{ str_replace([':n', ':total'], [$doneCount, $steps->count()], $t['steps_done']) }}">
                    <svg viewBox="0 0 120 120" class="h-full w-full -rotate-90"><circle cx="60" cy="60" r="52" fill="none" stroke="rgb(255 255 255 / .2)" stroke-width="11"/><circle class="asic-ring" cx="60" cy="60" r="52" fill="none" stroke="#E9B41A" stroke-width="11" stroke-linecap="round" pathLength="100" stroke-dasharray="{{ $percent }} 100"/></svg>
                    <span class="absolute inset-0 grid place-items-center text-center"><span><b class="block text-3xl leading-none tabular-nums">{{ $doneCount }}/{{ $steps->count() }}</b><span class="mt-1 block text-[13px] text-white/85">{{ $t['done_word'] }}</span></span></span>
                </div>
            </div>
        </section>

        @include('participant._slides', ['slidesMissing' => $actionKey === 'slides' ? $slidesMissing->reject(fn ($r) => $r->is($reg)) : $slidesMissing])
        @include('participant._papers', ['route' => 'portal.participant.dashboard'])
        @include('participant._group', ['group' => $group])

        {{-- Empat tahap --}}
        <ol data-tour="stages" class="grid gap-3 sm:grid-cols-2 {{ count($phases) > 3 ? 'xl:grid-cols-4' : 'xl:grid-cols-3' }}">
            @foreach($phases as $key => $phase)
                @php
                    $state = $phase['state'];
                    [$box, $chip, $mark] = match ($state) {
                        'done' => ['bg-surface-container-lowest border-surface-container-highest', 'bg-[#E2ECE5] text-primary', 'check'],
                        'current' => ['bg-surface-container-lowest border-primary ring-1 ring-primary', 'bg-[#E9B41A] text-[#06291A]', $phase['icon']],
                        'failed' => ['bg-surface-container-lowest border-error ring-1 ring-error', 'bg-error text-white', 'priority_high'],
                        default => ['bg-surface-container-low border-transparent', 'bg-surface-container-high text-on-surface-variant', 'lock'],
                    };
                @endphp
                <li class="flex flex-col rounded-2xl border p-5 {{ $box }}" @if($state === 'current') aria-current="step" @endif>
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $chip }}"><span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ $mark }}</span></span>
                        <h3 class="text-[16px] font-bold leading-tight">{{ $t['phases'][$key] }}<span class="sr-only"> ({{ $t['states'][$state] }})</span></h3>
                    </div>
                    <p class="mt-4 text-lg font-bold leading-tight {{ $state === 'upcoming' ? 'text-on-surface-variant' : '' }}">{{ $phase['main'] }}</p>
                    @if($phase['sub'])<p class="mt-0.5 line-clamp-1 text-[15px] text-on-surface-variant" title="{{ $phase['sub'] }}">{{ $phase['sub'] }}</p>@endif
                    <div class="mt-auto flex flex-wrap gap-x-4 gap-y-1 pt-4 text-[15px] font-bold text-primary">
                        @foreach(array_filter($phase['docs']) as $doc)<button type="button" @click="window.asicPreview(@js($doc['url']), @js($doc['title']))" class="underline-offset-4 hover:underline">{{ $doc['label'] }}</button>@endforeach
                        @foreach($phase['links'] as [$label, $url])<a href="{{ $url }}" class="underline-offset-4 hover:underline">{{ $label }}</a>@endforeach
                    </div>
                </li>
            @endforeach
        </ol>

        <div class="grid gap-3 lg:grid-cols-3">
            <section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5 lg:col-span-2">
                <div class="flex items-center justify-between gap-3"><h2 class="text-lg font-bold">{{ __('asic-nav.notifications') }}</h2><a href="{{ route('portal.participant.notifications') }}" class="text-[15px] font-bold text-primary hover:underline">{{ $t['see_all'] }}</a></div>
                <ul class="mt-2 divide-y divide-surface-container-high">
                    @forelse($latestNotifications as $note)
                        <li class="flex items-center justify-between gap-4 py-2.5"><span class="flex min-w-0 items-center gap-2.5"><span class="h-2 w-2 shrink-0 rounded-sm {{ $note['read_at'] ? 'bg-surface-container-highest' : 'bg-[#E9B41A]' }}" aria-hidden="true"></span><span class="truncate text-[16px] font-bold">{{ $note['title'] }}</span></span><span class="shrink-0 text-[14px] text-on-surface-variant">{{ $note['created_at'] ? \Illuminate\Support\Carbon::parse($note['created_at'])->diffForHumans(short: true) : '' }}</span></li>
                    @empty
                        <li class="py-2.5 text-on-surface-variant">{{ $t['no_notifications'] }}</li>
                    @endforelse
                </ul>
            </section>
            <div class="flex flex-col gap-3">
                @if($paperBlock === null)
                    <section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5"><h2 class="text-lg font-bold">{{ __('asic-papers.add_title') }}</h2><p class="mt-0.5 text-[16px] text-on-surface-variant">{{ __('asic-papers.add_left', ['n' => $papersLeft]) }}</p><a href="{{ route('portal.participant.abstract', ['baru' => 1]) }}" class="mt-2 inline-flex items-center gap-1.5 font-bold text-primary hover:underline">{{ __('asic-papers.add_cta') }}<span class="material-symbols-outlined asic-arrow text-[19px]" aria-hidden="true">arrow_forward</span></a></section>
                @endif
                @if($next = $milestones->first())
                    @php [, $nextLabel] = \App\Support\DateTimeline::split((string) $next->localized('label')); @endphp
                    <section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5"><h2 class="text-lg font-bold">{{ $nextLabel }}</h2><p class="text-[16px] text-on-surface-variant">{{ \App\Support\DateRange::short($next->tanggal_mulai, $next->tanggal_selesai) }}</p></section>
                @endif
                @if($showStay)
                    <a href="{{ route('public.accommodation') }}" target="_blank" rel="noopener" class="flex items-center justify-between gap-3 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5 hover:border-primary"><span><b class="block text-lg leading-tight">{{ __('asic-info.venue.stay') }}</b><span class="mt-0.5 block text-[16px] text-on-surface-variant">{{ __('asic-info.accommodation.card') }}</span></span><span class="material-symbols-outlined shrink-0 text-primary" aria-hidden="true">hotel</span></a>
                @endif
                @include('participant._help')
            </div>
        </div>

    @endif
</main>
@endsection
