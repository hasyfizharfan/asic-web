{{-- Oral atau poster: dua baris ringkas. Judul dan ketentuan mengikuti Konten > Panduan presentasi bila diisi panitia. --}}
@php $P = trans('asic-landing.present'); @endphp
<div class="mt-14 grid gap-x-12 gap-y-6 lg:grid-cols-[260px_1fr]">
    <h3 class="font-serif text-3xl font-semibold leading-tight text-[#182820]">{{ $P['title'] }}</h3>
    <dl class="divide-y divide-[#b9c6bd] border-y border-[#b9c6bd]">
        @foreach(['oral' => 'record_voice_over', 'poster' => 'image'] as $kind => $icon)
            @php $guide = $guides['presentation_'.$kind] ?? null; @endphp
            <div class="grid gap-x-8 gap-y-1 py-4 sm:grid-cols-[200px_1fr]">
                <dt class="flex items-center gap-2.5 text-xl font-bold text-[#0A4527]"><span class="material-symbols-outlined text-[24px]" aria-hidden="true">{{ $icon }}</span>{{ $guide?->localized('judul') ?: $P[$kind] }}</dt>
                <dd class="text-[17px] leading-snug text-[#3b4a40]">{!! nl2br(e($guide?->localized('isi') ?: $P[$kind.'_lead'])) !!}</dd>
            </div>
        @endforeach
    </dl>
</div>
