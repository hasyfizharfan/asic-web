{{--
    Pilihan field trip (bergambar). Terbuka hanya saat mode Luring.
    Pilihan ikut/tidak selalu ada, juga sebelum biayanya diisi panitia.
    Komponen Alpine induk menyediakan: fieldTrip, setTrip(ikut), trips, hasAddOn(id), setAddOn(id, ikut), addOnLabel(addOn).
--}}
@props(['mode'])
@php $T = trans('asic-participant.portal.reg.trip'); @endphp
<div>
    <div class="asic-reveal" :class="{{ $mode }} === 'Luring' ? 'is-open' : ''">
        <div><div class="mt-3 overflow-hidden rounded-xl border border-surface-container-highest bg-white">
            <div class="relative h-40">
                <img src="{{ asset('images/asic/photos/jam-gadang.jpg') }}" alt="{{ __('asic-landing.v2.alt_jamgadang') }}" class="h-full w-full object-cover object-[center_42%]" loading="lazy">
                <div class="absolute inset-0 bg-gradient-to-t from-[#041C12]/85 to-transparent" aria-hidden="true"></div>
                <p class="absolute bottom-3 left-4 right-4 text-xl font-bold text-white">{{ __('asic-landing.hero_info.field_trip') }}</p>
            </div>
            <div class="p-4">
                <p class="text-[15px] leading-snug">{{ $T['desc'] }}</p>
                <div class="mt-3 grid grid-cols-2 gap-2.5 px-2 py-1" role="radiogroup" aria-label="{{ $T['title'] }}" x-jelly="fieldTrip" data-swell="0.05" data-barge="2">
                    <label class="asic-choice relative flex cursor-pointer flex-col justify-center rounded-xl border-2 px-4 py-2.5 font-bold" :class="fieldTrip ? 'is-on' : ''">
                        <input type="radio" class="sr-only" :checked="fieldTrip" @change="setTrip(true)" data-trip="yes"><span>{{ $T['join'] }}</span><span class="text-sm text-primary" x-text="trips.length ? '+ ' + addOnLabel(trips[0]) : @js($T['price_soon'])"></span>
                    </label>
                    <label class="asic-choice relative flex cursor-pointer items-center rounded-xl border-2 px-4 py-2.5 font-bold" :class="fieldTrip ? '' : 'is-on'">
                        <input type="radio" class="sr-only" :checked="! fieldTrip" @change="setTrip(false)" data-trip="no"><span>{{ $T['skip'] }}</span>
                    </label>
                </div>
                <p x-show="fieldTrip && ! trips.length" class="mt-3 text-[15px] font-bold text-[#7a5d00]">{{ $T['soon'] }}</p>
                {{-- Bila panitia membuka lebih dari satu tujuan --}}
                <div x-show="fieldTrip && trips.length > 1" class="mt-3 space-y-2">
                    <template x-for="a in trips" :key="a.id_add_on">
                        <label class="flex cursor-pointer items-start gap-2.5 text-[15px]"><input type="checkbox" class="mt-1" :checked="hasAddOn(a.id_add_on)" @change="setAddOn(a.id_add_on, $event.target.checked)" data-addon-option><span class="flex-1"><b x-text="a.nama_add_on"></b> <span x-text="a.deskripsi"></span></span><span class="font-bold text-primary" x-text="'+ ' + addOnLabel(a)"></span></label>
                    </template>
                </div>
            </div>
        </div></div>
    </div>
    <div class="asic-reveal" :class="{{ $mode }} === 'Daring' ? 'is-open' : ''">
        <div><p class="mt-3 rounded-xl bg-[#F1F6F2] p-4 text-[15px] leading-snug">{{ $T['online'] }}</p></div>
    </div>
</div>
