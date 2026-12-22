{{-- Tombol satu penginapan/penukaran uang: rute, telepon, situs. $place, $dark, $origin (lokasi acara) --}}
@php
    $A = trans('asic-info.accommodation');
    $style = $dark ? 'ring-1 ring-white/50 text-white hover:bg-white/10' : 'ring-1 ring-[#0A4527] text-[#0A4527] hover:bg-[#E2ECE5]';
@endphp
<div class="{{ $dark ? 'mt-6' : 'mt-4 md:mt-0 md:shrink-0' }} flex flex-wrap gap-2">
    <a href="{{ $place->directionsUrl($origin) }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-11 items-center gap-2 rounded-full px-4 text-[16px] font-bold {{ $dark ? 'bg-[#E9B41A] text-[#06291A] hover:bg-white' : 'bg-[#0A4527] text-white hover:bg-[#0F6238]' }}"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">directions</span>{{ $dark ? $A['map'] : $A['route'] }}<span class="sr-only">: {{ $place->nama }}</span></a>
    @if($place->telepon)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $place->telepon) }}" class="inline-flex h-11 items-center gap-2 rounded-full px-4 text-[16px] font-bold tabular-nums {{ $style }}"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">call</span>{{ $place->telepon }}</a>@endif
    @if($place->tautan && str_starts_with($place->tautan, 'https://'))<a href="{{ $place->tautan }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-11 items-center gap-2 rounded-full px-4 text-[16px] font-bold {{ $style }}">{{ $A['website'] }}<span class="sr-only">: {{ $place->nama }}</span><span class="material-symbols-outlined text-[19px]" aria-hidden="true">open_in_new</span></a>@endif
</div>
