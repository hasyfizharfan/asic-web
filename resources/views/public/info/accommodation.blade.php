@extends('layouts.info', ['active' => 'accommodation'])

@section('info')
@php
    $A = trans('asic-info.accommodation');
    $origin = config('asic.venue_map_query') ?: $event?->lokasi;
    $mains = $places->get(\App\Models\NearbyPlace::HOTEL_UTAMA, collect());
    $main = $mains->first();
    // Hotel utama hanya satu; kelebihannya tetap tampil di daftar hotel lain.
    $lists = ['backup' => $places->get(\App\Models\NearbyPlace::HOTEL_CADANGAN, collect())->concat($mains->skip(1)), 'exchange' => $places->get(\App\Models\NearbyPlace::PENUKARAN_UANG, collect())];
    $intro = $blocks->first(); // bukan $lead: nama itu dipakai layouts.info
@endphp
@if($main)
    <section class="rounded-[18px] bg-[#0A4527] p-6 text-white sm:p-8">
        <h2 class="text-2xl font-bold leading-tight sm:text-3xl">{{ $main->nama }}</h2>
        <p class="mt-1 text-[17px] text-white/85">{{ collect([$A['at_venue'], $main->alamat])->filter()->implode('. ') }}</p>
        @if($intro)<div class="info-prose info-prose--dark mt-5 max-w-[66ch]">{{ \App\Support\RichText::html($intro->localized('isi')) }}</div>@endif
        @if($main->localized('catatan'))<p class="mt-4 text-[17px]">{{ $main->localized('catatan') }}</p>@endif
        @if($main->localized('harga_khusus'))<p class="mt-5 rounded-[12px] bg-[#E9B41A] px-4 py-3 text-[17px] text-[#06291A]"><b>{{ $A['offer'] }}</b> {{ $main->localized('harga_khusus') }}</p>@endif
        @include('public.info._place_actions', ['place' => $main, 'dark' => true])
    </section>
@endif

@foreach($lists as $key => $rows)
    @if($rows->isNotEmpty())
        <section class="mt-12" aria-labelledby="stay-{{ $key }}">
            <h2 id="stay-{{ $key }}" class="text-2xl font-bold leading-tight text-[#0A4527]">{{ $A[$key.'_title'] }}</h2>
            <p class="mt-1.5 max-w-[66ch] text-[17px] text-[#3b4a40]">{{ $A[$key.'_lead'] }}</p>
            <ul class="mt-4 divide-y divide-[#cfdad2] border-y border-[#cfdad2]">
                @foreach($rows as $place)
                    <li class="py-5 md:flex md:items-center md:justify-between md:gap-8">
                        <div class="min-w-0">
                            <h3 class="text-xl font-bold leading-snug">{{ $place->nama }}</h3>
                            @if($place->alamat)<p class="mt-0.5 text-[17px] text-[#3b4a40]">{{ $place->alamat }}</p>@endif
                            @if($place->distance())<p class="mt-0.5 text-[16px] font-bold text-[#0F6238]">{{ str_replace(':km', $place->distance(), $A['distance']) }}</p>@endif
                            @if($place->localized('catatan'))<p class="mt-1 text-[16px] text-[#3b4a40]">{{ $place->localized('catatan') }}</p>@endif
                            @if($place->localized('harga_khusus'))<p class="mt-2 inline-block rounded-[10px] bg-[#FEF1C7] px-3 py-1.5 text-[16px] text-[#4d3b00]"><b>{{ $A['offer'] }}</b> {{ $place->localized('harga_khusus') }}</p>@endif
                        </div>
                        @include('public.info._place_actions', ['place' => $place, 'dark' => false])
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endforeach

@if($places->flatten()->whereNotNull('jarak_km')->isNotEmpty())<p class="mt-4 text-[15px] text-[#4A584F]">{{ $A['distance_note'] }}</p>@endif

@foreach($main ? $blocks->skip(1) : $blocks as $block)
    <div class="mt-12">@include('public.info._block', ['block' => $block, 'linkLabel' => $A['website']])</div>
@endforeach
@if($places->isEmpty() && $blocks->isEmpty())@include('public.info._empty')@endif
@endsection
