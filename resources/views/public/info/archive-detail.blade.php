@extends('layouts.info', ['active' => 'archive', 'heading' => $detail['nama_event'], 'lead' => collect([\App\Support\DateRange::format($detail['tanggal_mulai'], $detail['tanggal_selesai']), $detail['lokasi']])->filter()->implode(', ')])

@section('info')
@php
    $A = trans('asic-info.archive');
    $about = $A['about'][substr((string) $detail['tanggal_mulai'], 0, 4)] ?? null;
    $about = str_contains((string) $detail['nama_event'], 'ASIC 20') && $about && $curated ? $about : $detail['deskripsi'];
@endphp
<a href="{{ route('public.archive') }}" class="inline-flex items-center gap-1.5 text-[16px] font-bold text-[#0A4527] hover:underline"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>{{ $A['back'] }}</a>
@if($detail['tema'])<p lang="en" class="mt-6 max-w-[34ch] text-balance text-3xl font-bold leading-tight text-[#0A4527]">{{ $detail['tema'] }}</p>@endif
@if($about)<div class="info-prose mt-4 max-w-[68ch]">{{ \App\Support\RichText::html($about) }}</div>@endif
@if($detail['jumlah_peserta'] > 0)<p class="mt-3 text-[17px] font-bold">{{ __('asic-documents.archive.participants', ['count' => $detail['jumlah_peserta']]) }}</p>@endif

@if($publications->isNotEmpty())
    <section class="mt-12"><h2 class="text-2xl font-bold text-[#0A4527]">{{ $A['publications'] }}</h2><ul class="mt-4 space-y-2.5 text-[17px]">@foreach($publications as $item)@include('public.info._publication', ['item' => $item])@endforeach</ul></section>
@endif

@foreach(collect($detail['speakers'])->groupBy(fn ($s) => isset($A['speakers'][$s['deskripsi'] ?? '']) ? ($s['deskripsi'] ?? '') : '') as $group => $speakers)
    <section class="mt-12">
        <h2 class="text-2xl font-bold text-[#0A4527]">{{ $A['speakers'][$group] }}</h2>
        <ul class="mt-4 grid gap-x-10 border-t border-[#cfdad2] text-[17px] sm:grid-cols-2">@foreach($speakers as $speaker)<li class="border-b border-[#cfdad2] py-3"><span class="block font-bold leading-snug">{{ $speaker['nama_speaker'] }}</span><span class="text-[16px] text-[#4A584F]">{{ collect([$speaker['institusi'] ?? null, $speaker['negara'] ?? null])->filter()->implode(', ') }}</span></li>@endforeach</ul>
    </section>
@endforeach

@if($detail['schedules'])
    <section class="mt-12"><h2 class="text-2xl font-bold text-[#0A4527]">{{ __('asic-documents.archive.schedule') }}</h2>
        <ul class="mt-4 divide-y divide-[#cfdad2] border-y border-[#cfdad2] text-[17px]">@foreach($detail['schedules'] as $row)<li class="grid gap-x-6 py-2.5 sm:grid-cols-[210px_1fr]"><span class="text-[#4A584F]">{{ \App\Support\DateRange::short($row['tanggal']) }}, {{ substr((string) $row['waktu_mulai'], 0, 5) }}</span><span class="font-bold">{{ $row['nama_kegiatan'] }}</span></li>@endforeach</ul>
    </section>
@endif

@if($detail['photos'])
    <section class="mt-12"><h2 class="mb-4 text-2xl font-bold text-[#0A4527]">{{ $A['photos'] }}</h2>@include('public.info._photos', ['groups' => collect([$detail['nama_event'] => collect($detail['photos'])]), 'titles' => false])</section>
@endif
@endsection
