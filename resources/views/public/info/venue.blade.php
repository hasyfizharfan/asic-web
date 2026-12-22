@extends('layouts.info', ['active' => 'venue'])

@section('info')
@php
    $N = trans('asic-info.venue');
    $place = $event?->lokasi;
    $query = config('asic.venue_map_query') ?: $place;
@endphp
@if($place)
    <div class="overflow-hidden rounded-[18px] bg-white ring-1 ring-[#cfdad2] md:grid md:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
        <dl class="space-y-5 p-6 sm:p-8">
            <div><dt class="text-[15px] text-[#4A584F]">{{ $N['place'] }}</dt><dd class="mt-0.5 text-2xl font-bold leading-tight text-[#0A4527]">{{ $place }}</dd>@if($address?->localized('isi'))<dd class="mt-1 text-[17px] text-[#3b4a40]">{{ $address->localized('isi') }}</dd>@endif</div>
            @if($event->tanggal_mulai)<div><dt class="text-[15px] text-[#4A584F]">{{ $N['date'] }}</dt><dd class="mt-0.5 text-xl font-bold">{{ \App\Support\DateRange::format($event->tanggal_mulai, $event->tanggal_selesai) }}</dd></div>@endif
            @if($event->mode_kegiatan === 'Hybrid')<div><dt class="text-[15px] text-[#4A584F]">{{ $N['format'] }}</dt><dd class="mt-0.5 text-[17px] font-bold">{{ $N['hybrid'] }}</dd></div>@endif
            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($query) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-full bg-[#0A4527] px-5 py-2.5 text-[16px] font-bold text-white hover:bg-[#0F6238]"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">directions</span>{{ $N['open_map'] }}</a>
        </dl>
        <iframe src="https://maps.google.com/maps?q={{ urlencode($query) }}&z=15&output=embed" title="{{ $N['map'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="h-[320px] w-full border-0 bg-[#E2ECE5] md:h-full md:min-h-[380px]"></iframe>
    </div>
    @if($event->mode_kegiatan === 'Hybrid' && str_contains($place, 'Santika'))
        <section class="mt-12">
            <h2 class="text-2xl font-bold leading-tight text-[#0A4527]">{{ $N['rooms'] }}</h2>
            <dl class="mt-3 divide-y divide-[#cfdad2] border-y border-[#cfdad2] text-[17px]">@foreach($N['room_list'] as [$room, $use])<div class="grid gap-x-8 py-3 sm:grid-cols-[180px_1fr]"><dt class="font-bold">{{ $room }}</dt><dd class="text-[#3b4a40]">{{ $use }}</dd></div>@endforeach</dl>
        </section>
    @endif
@endif
@if($blocks->isNotEmpty())
    <div class="mt-12">@foreach($blocks as $block)@include('public.info._block', ['block' => $block])@endforeach</div>
@elseif(! $place)
    @include('public.info._empty')
@endif
@if($publicPages['accommodation'] ?? false)
    <a href="{{ route('public.accommodation') }}" class="mt-6 flex items-center justify-between gap-4 rounded-[18px] bg-[#E2ECE5] p-6 text-[#0A4527] hover:bg-[#d3e1d7]"><span><b class="block text-xl leading-tight">{{ $N['stay'] }}</b><span class="mt-1 block text-[17px] text-[#2f3d33]">{{ $N['stay_lead'] }}</span></span><span class="material-symbols-outlined asic-arrow" aria-hidden="true">arrow_forward</span></a>
@endif
@endsection
