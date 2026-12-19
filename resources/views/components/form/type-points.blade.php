{{-- Penjelasan jenis peserta: terbuka halus di bawah pilihan. $model = nama variabel Alpine jenis partisipasi. --}}
@props(['model'])
<div aria-live="polite">
    @foreach (trans('asic-participant.portal.reg.type_points') as $value => $points)
        <div class="asic-reveal" :class="{{ $model }} === @js($value) ? 'is-open' : ''">
            <div><ul class="mt-3 space-y-2 rounded-xl bg-[#F1F6F2] p-4 text-[15px] leading-snug text-on-surface">
                @foreach ($points as $point)
                    <li class="flex gap-2.5"><span class="material-symbols-outlined mt-px text-[19px] text-primary" aria-hidden="true">check</span><span>{{ $point }}</span></li>
                @endforeach
            </ul></div>
        </div>
    @endforeach
</div>
