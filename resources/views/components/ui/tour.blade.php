{{-- Panduan interaktif: sorotan + kartu Sebelumnya/Berikutnya. Dibuka otomatis sekali di dasbor, lalu lewat tombol ? di kanan atas. --}}
@props(['role' => 'participant'])
@php
    $tour = \App\Support\GuidedTour::for($role, \Illuminate\Support\Facades\Route::currentRouteName());
    $W = trans('asic-tour.ui');
@endphp
<div x-data="guidedTour(@js($tour + ['key' => 'asic-tour-'.$role.'-'.auth()->id(), 'i18n' => ['step' => $W['step'], 'again' => $W['again']]]))"
    @asic-tour.window="start()" @keydown.window="key($event)" x-show="on" style="display: none" class="asic-tour print:hidden" :class="ready && 'is-ready'">
    <div class="asic-tour__spot" :style="spot" aria-hidden="true"></div>
    <div x-ref="card" role="dialog" aria-modal="true" aria-labelledby="tour-title" aria-describedby="tour-body" class="asic-tour__card" :style="place">
        <div class="flex items-center justify-between gap-3">
            <p class="text-[15px] font-bold text-[#7a5d00]" x-text="i18n.step.replace(':n', i + 1).replace(':total', list.length)"></p>
            <button type="button" @click="stop()" class="-mr-2 -mt-1 grid h-9 w-9 place-items-center rounded-lg text-on-surface-variant hover:bg-surface-container-low" aria-label="{{ $W['close'] }}"><span class="material-symbols-outlined text-[22px]" aria-hidden="true">close</span></button>
        </div>
        <div aria-live="polite">
            <h2 id="tour-title" class="mt-1 text-xl font-bold leading-snug" x-text="step.title"></h2>
            <p id="tour-body" class="mt-1.5 text-[16px] leading-relaxed text-[#2f3d33]" x-text="step.body"></p>
        </div>
        <div class="mt-5 flex items-center justify-between gap-3">
            <button type="button" x-show="i > 0" @click="go(i - 1)" class="h-11 rounded-xl px-3 -ml-3 text-[16px] font-bold text-primary hover:bg-[#E2ECE5]">{{ $W['prev'] }}</button>
            <button type="button" x-show="i === 0" @click="stop()" class="h-11 rounded-xl px-3 -ml-3 text-[16px] font-bold text-on-surface-variant hover:bg-surface-container-low">{{ $W['skip'] }}</button>
            <button type="button" x-ref="next" @click="i + 1 < list.length ? go(i + 1) : stop()" class="inline-flex h-11 items-center gap-1.5 rounded-xl bg-primary px-5 text-[16px] font-bold text-white hover:bg-[#0F6238]"><span x-text="i + 1 < list.length ? @js($W['next']) : @js($W['done'])"></span><span x-show="i + 1 < list.length" class="material-symbols-outlined asic-arrow text-[20px]" aria-hidden="true">arrow_forward</span></button>
        </div>
    </div>
</div>
