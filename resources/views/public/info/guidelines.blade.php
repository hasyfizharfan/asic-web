@extends('layouts.info', ['active' => 'guidelines'])

@section('info')
@php
    $G = trans('asic-info.guidelines');
    $oral = $blocks->get('presentation_oral')?->first();
    $poster = $blocks->get('presentation_poster')?->first();
@endphp
@if($blocks->isEmpty() && $guides->isEmpty())
    @include('public.info._empty')
@endif

@if($slidesDue)
    <div class="mb-12 grid gap-x-10 gap-y-3 rounded-[18px] bg-[#E9B41A] px-6 py-5 text-[#041C12] sm:grid-cols-[auto_1fr] sm:items-center">
        <p><span class="block text-[16px] font-bold">{{ $G['due'] }}</span><span class="block text-3xl font-bold leading-tight">{{ \App\Support\DateRange::format($slidesDue->tanggal_mulai, $slidesDue->tanggal_selesai) }}</span></p>
        <p class="text-[16px] leading-snug sm:border-l sm:border-[#041C12]/25 sm:pl-8">{{ $G['due_note'] }}</p>
    </div>
@endif

@if($oral)
    <section>
        <h2 class="text-3xl font-bold leading-tight text-[#0A4527]">{{ $G['oral'] }}</h2>
        <div class="info-prose mt-3 max-w-[65ch]">{{ \App\Support\RichText::html($oral->localized('isi')) }}</div>
        {{-- Pembagian waktu 10 menit, digambar sesuai perbandingannya --}}
        <div class="mt-6 grid grid-cols-[7fr_3fr] overflow-hidden rounded-[14px] text-white" role="img" aria-label="{{ $G['talk'] }} {{ str_replace(':n', 7, $G['minutes']) }}, {{ $G['discussion'] }} {{ str_replace(':n', 3, $G['minutes']) }}">
            <p class="bg-[#0A4527] px-5 py-4"><span class="block text-2xl font-bold leading-tight sm:text-3xl">{{ str_replace(':n', 7, $G['minutes']) }}</span><span class="text-[16px]">{{ $G['talk'] }}</span></p>
            <p class="bg-[#0F6238] px-4 py-4 sm:px-5"><span class="block text-2xl font-bold leading-tight sm:text-3xl">{{ str_replace(':n', 3, $G['minutes']) }}</span><span class="text-[16px]">{{ $G['discussion'] }}</span></p>
        </div>
    </section>
@endif

@if($poster)
    <section class="mt-14">
        <h2 class="text-3xl font-bold leading-tight text-[#0A4527]">{{ $G['poster'] }}</h2>
        <div class="mt-5 grid items-start gap-x-12 gap-y-8 md:grid-cols-[190px_1fr]">
            {{-- Contoh susunan X-banner dengan perbandingan ukuran sebenarnya (60 × 160) --}}
            <figure class="mx-auto w-[170px] md:mx-0" aria-hidden="true">
                <div class="grid aspect-[60/160] grid-rows-[1.15fr_1fr_1fr_1.2fr_1.8fr_1fr] gap-1.5 rounded-[6px] bg-white p-2 shadow-[0_18px_40px_-18px_rgb(4_23_13/.55)] ring-1 ring-[#b9c6bd]">
                    @foreach($G['poster_parts'] as $part)
                        <span class="grid place-items-center rounded-[3px] px-2 text-center text-[13px] font-bold leading-tight {{ $loop->first ? 'bg-[#0A4527] text-white' : 'bg-[#E2ECE5] text-[#0A4527]' }}">{{ $part }}</span>
                    @endforeach
                </div>
                <figcaption class="mt-3 text-center text-[16px] font-bold text-[#182820]">{{ $G['poster_size'] }}</figcaption>
            </figure>
            <div>
                <div class="info-prose max-w-[60ch]">{{ \App\Support\RichText::html($poster->localized('isi')) }}</div>
                <ul class="mt-5 divide-y divide-[#cfdad2] border-y border-[#cfdad2] text-[17px]">
                    @foreach($G['poster_rules'] as $rule)<li class="flex gap-3 py-3"><span class="material-symbols-outlined text-[22px] text-[#0F6238]" aria-hidden="true">check</span>{{ $rule }}</li>@endforeach
                </ul>
            </div>
        </div>
    </section>
@endif

@if($blocks->has('guide_detail') || $guides->isNotEmpty())
    <section class="mt-14 border-t border-[#cfdad2] pt-8">
        <h2 class="text-2xl font-bold leading-tight text-[#0A4527]">{{ $G['file_name'] }}</h2>
        <p class="mt-2 text-[17px] text-[#3b4a40]">{{ $G['file_name_note'] }}</p>
        <dl class="mt-4 inline-flex max-w-full flex-wrap items-end gap-x-1 rounded-[14px] bg-white px-5 py-4 ring-1 ring-[#cfdad2]">
            @foreach(['57', 'Hayati', 'Universitas Andalas'] as $i => $sample)
                @if($i)<span class="pb-[26px] text-xl font-bold text-[#0F6238]" aria-hidden="true">_</span>@endif
                <div class="flex flex-col-reverse"><dt class="text-[15px] text-[#4A584F]">{{ $G['file_parts'][$i] }}</dt><dd class="text-xl font-bold text-[#182820]">{{ $sample }}</dd></div>
            @endforeach
        </dl>
    </section>
@endif

@if($blocks->has('guide_detail'))
    <div class="mt-10 grid gap-x-12 border-t border-[#cfdad2] pt-8 md:grid-cols-2">
        @foreach($blocks->get('guide_detail') as $block)
            <section class="mb-10">
                <h2 class="text-2xl font-bold leading-tight text-[#0A4527]">{{ $block->localized('judul') }}</h2>
                <div class="info-prose mt-3">{{ \App\Support\RichText::html($block->localized('isi')) }}</div>
            </section>
        @endforeach
    </div>
@endif

@if($guides->isNotEmpty())
    <div class="space-y-4 rounded-[14px] bg-white px-5 py-4 ring-1 ring-[#cfdad2]">@foreach($guides as $guide)@include('public.info._file', ['file' => $guide])@endforeach</div>
@endif
@endsection
