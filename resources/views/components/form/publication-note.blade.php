{{-- Pemberitahuan saat peserta memilih jurnal atau prosiding: kapan dan di mana makalah lengkap dikirim. --}}
@props(['model'])
@php
    $P = trans('asic-participant.portal.reg.paper_note');
    $window = \App\Support\SubmissionLinks::window();
    $when = $window ? str_replace(':date', $window, $P['when']) : $P['when_unknown'];
@endphp
<div class="asic-reveal" :class="['Prosiding', 'Jurnal'].includes({{ $model }}) ? 'is-open' : ''">
    <div>
        <div role="status" class="mt-3 flex gap-3 rounded-xl border border-[#E9B41A] bg-[#FEF6D8] p-4 text-[#4d3b00]">
            <span class="material-symbols-outlined text-[24px]" aria-hidden="true">event_upcoming</span>
            <div class="text-[16px] leading-snug">
                <p class="font-bold">{{ $when }}</p>
                <p class="mt-1">{{ $P['where'] }}</p>
                <p x-show="{{ $model }} === 'Jurnal'" class="mt-1">{{ $P['journal_fee'] }}</p>
            </div>
        </div>
    </div>
</div>
