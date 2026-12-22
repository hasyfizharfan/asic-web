{{-- Pemilih abstrak: tampil hanya bila peserta punya lebih dari satu (App\Services\PaperFamily). $papers, $registration, $route --}}
@if($papers->count() > 1)
    <nav data-tour="papers" aria-label="{{ __('asic-papers.choose') }}">
        <h2 class="text-lg font-bold">{{ __('asic-papers.mine') }}</h2>
        <ul class="mt-2 grid gap-2.5 {{ $papers->count() > 2 ? 'md:grid-cols-3' : 'md:grid-cols-2' }}">
            @foreach($papers as $paper)
                @php
                    $active = $paper->is($registration);
                    $paperStatus = $paper->registration_status === 'Dibatalkan' ? null : $paper->abstractSubmission?->status_abstrak;
                    $paperPay = $paper->registration_status === 'Dibatalkan' ? null : $paper->invoice?->status_pembayaran;
                    $label = $paper->registration_status === 'Dibatalkan' ? __('asic-papers.cancelled') : \App\Support\StatusLabel::of($paperPay && $paperStatus === 'Diterima' ? $paperPay : $paperStatus);
                    $tone = match (true) {
                        $paper->registration_status === 'Dibatalkan', $paperStatus === 'Ditolak', in_array($paperPay, ['Ditolak', 'Kedaluwarsa', 'Kadaluwarsa'], true) => 'text-error',
                        $paperPay === 'Terverifikasi' => 'text-[#15803D]',
                        $paperPay === 'Menunggu Pembayaran', $paperStatus === 'Revisi' => 'text-[#7a5d00]',
                        default => 'text-[#1a4fa0]',
                    };
                @endphp
                <li><a href="{{ route($route, ['id_registration' => $paper->id_registration]) }}" @if($active) aria-current="page" @endif
                    class="flex h-full flex-col rounded-2xl border bg-surface-container-lowest p-4 transition {{ $active ? 'border-primary ring-1 ring-primary' : 'border-surface-container-highest hover:border-primary' }}">
                    <b class="line-clamp-2 text-[16px] leading-snug">{{ $paper->abstractSubmission?->judul_abstrak ?? __('asic-papers.no_title') }}</b>
                    <span class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-2.5 text-[15px]"><span class="font-bold {{ $tone }}">{{ $label ?: __('asic-papers.no_title') }}</span><span class="tabular-nums text-on-surface-variant">#{{ $paper->id_registration }}</span></span>
                </a></li>
            @endforeach
        </ul>
    </nav>
@endif
