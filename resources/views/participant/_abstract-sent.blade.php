{{-- Tampil sekali setelah abstrak terkirim: kabar berhasil + ajakan mengirim abstrak lain. $registration, $paperBlock, $papersLeft, $quotes --}}
@php
    $s = trans('asic-papers.sent');
    $cheapest = collect($quotes)->sortBy('amount')->first();
@endphp
<section x-show="sent" x-ref="sent" role="status" class="asic-hall is-talk {{ $paperBlock === null ? '' : 'is-single' }}">
    <img src="{{ asset('images/asic/editions/2024-talk.jpg') }}" alt="" class="asic-hall__photo">
    <div class="asic-hall__main">
        <h1 class="asic-hall__title flex items-center gap-3"><svg class="asic-check is-drawn asic-hall__check" viewBox="0 0 72 72" aria-hidden="true"><circle cx="36" cy="36" r="33"/><path d="M22 37l10 10 19-21"/></svg>{{ $s['title'] }}</h1>
        <p class="mt-4 line-clamp-4 max-w-[26ch] break-words text-[28px] font-bold leading-[1.15] sm:text-[36px]">{{ $registration->abstractSubmission->judul_abstrak }}</p>
        <p class="mt-4 max-w-[46ch] text-[18px] leading-snug text-white/90">{{ $s['next'] }}</p>
        @if($paperBlock === 'limit')<p class="mt-3 max-w-[46ch] text-[18px] leading-snug text-white/90">{{ __('asic-papers.limit', ['max' => \App\Services\PaperFamily::MAX_PAPERS]) }}</p>@endif
        <button type="button" @click="sent = false" class="mt-7 inline-flex h-12 items-center self-start rounded-full border border-white/45 px-6 text-[17px] font-bold text-white hover:bg-white/10">{{ $s['status'] }}</button>
    </div>
    @if($paperBlock === null)
        <div class="asic-hall__bill justify-center">
            <h2 class="text-[24px] font-bold leading-tight">{{ __('asic-papers.add_title') }}</h2>
            <p class="mt-2 text-[17px] leading-snug text-white/90">{{ trans_choice('asic-papers.sent.left', $papersLeft, ['n' => $papersLeft]) }}</p>
            @if($cheapest)
                <p class="mt-6 text-[16px] text-white/80">{{ $s['price'] }}</p>
                <p class="text-[38px] font-bold leading-tight tabular-nums text-[#E9B41A]">{{ \App\Support\Currency::format($cheapest['amount'], $cheapest['currency']) }}</p>
            @endif
            <p class="mt-1 text-[16px] leading-snug text-white/80">{{ $s['rule'] }}</p>
            <a href="{{ route('portal.participant.abstract', ['baru' => 1]) }}" class="mt-7 inline-flex h-14 items-center justify-center gap-3 rounded-full bg-[#E9B41A] px-7 text-[18px] font-bold text-[#06291A] hover:bg-[#f5c63a]">{{ __('asic-papers.add_cta') }}<span class="material-symbols-outlined asic-arrow text-[22px]" aria-hidden="true">arrow_forward</span></a>
        </div>
    @endif
</section>
