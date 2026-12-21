{{--
  Kerangka halaman informasi publik (unduhan, panduan, FAQ, lokasi, arsip, galeri, sponsorship, kontak, legal).
  Judul di pita hijau, menu bagian di kiri (menempel saat digulir), isi di @section('info').
  $active = kunci menu; $heading/$lead boleh diisi untuk menimpa teks bawaan (mis. detail arsip).
--}}
@php
    $I = trans('asic-info');
    [$defaultHeading, $defaultLead] = $I['pages'][$active];
    $heading ??= $defaultHeading;
    $lead ??= $defaultLead;
    $open = ($publicPages ?? []) + ['downloads' => true, 'archive' => true];
    $menu = collect([
        'participants' => ['downloads', 'guidelines', 'faq', 'venue', 'travel'],
        'conference' => ['archive', 'gallery', 'sponsorship', 'contact'],
        'legal' => ['terms', 'privacy', 'ethics'],
    ])->map(fn ($keys) => array_values(array_filter($keys, fn ($k) => ($open[$k] ?? false) || $k === $active)))->filter();
@endphp
@extends('layouts.public', ['title' => $heading.' | ASIC 2027', 'metaDescription' => $lead])

@section('content')
@include('public.partials.navbar', ['overlay' => false])
<header class="info-head relative isolate overflow-hidden bg-[#06291A] px-6 pb-12 pt-32 text-white lg:px-16 lg:pb-14 lg:pt-36">
    <img src="{{ asset('images/asic/editions/hero-2024.jpg') }}" alt="" class="info-head__photo" decoding="async">
    <div class="mx-auto max-w-7xl">
        <h1 class="max-w-3xl text-balance font-serif text-4xl font-semibold leading-[1.08] sm:text-5xl">{{ $heading }}</h1>
        <p class="mt-3 max-w-2xl text-pretty text-lg text-white/85">{{ $lead }}</p>
    </div>
</header>

<div class="px-6 pb-20 pt-6 lg:px-16 lg:pt-12">
    <div class="mx-auto grid max-w-7xl gap-x-14 gap-y-8 lg:grid-cols-[232px_minmax(0,1fr)]">
        <aside class="info-aside">
            <details class="group rounded-[14px] bg-white ring-1 ring-[#cfdad2] lg:hidden">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-3.5 text-[17px] font-bold text-[#0A4527]">{{ $I['nav'][$active] }}<span class="material-symbols-outlined transition group-open:rotate-180" aria-hidden="true">expand_more</span></summary>
                <nav aria-label="{{ $I['menu'] }}" class="grid gap-x-6 gap-y-4 px-5 pb-5 sm:grid-cols-3">
                    @foreach($menu as $group => $keys)
                        <div>
                            <p class="border-t border-[#dde6df] pt-3 text-[15px] text-[#4A584F]">{{ $I['groups'][$group] }}</p>
                            <ul>@foreach($keys as $key)<li><a href="{{ route('public.'.$key) }}" @if($key === $active) aria-current="page" @endif class="block py-2 text-[16px] {{ $key === $active ? 'font-bold text-[#0A4527]' : 'text-[#182820]' }}">{{ $I['nav'][$key] }}</a></li>@endforeach</ul>
                        </div>
                    @endforeach
                </nav>
            </details>
            <nav aria-label="{{ $I['menu'] }}" class="sticky top-28 hidden space-y-6 lg:block">
                @foreach($menu as $group => $keys)
                    <div>
                        <p class="text-[15px] text-[#4A584F]">{{ $I['groups'][$group] }}</p>
                        <ul class="mt-1.5 border-l border-[#cfdad2]">
                            @foreach($keys as $key)
                                <li><a href="{{ route('public.'.$key) }}" @if($key === $active) aria-current="page" @endif class="-ml-px block border-l-[3px] py-1.5 pl-4 text-[16px] leading-snug transition {{ $key === $active ? 'border-[#E9B41A] font-bold text-[#0A4527]' : 'border-transparent text-[#2f3d33] hover:border-[#0A4527] hover:text-[#0A4527]' }}">{{ $I['nav'][$key] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        </aside>
        <div class="min-w-0">
            @yield('info')
            @if($active !== 'contact' && ($open['contact'] ?? false))
                <p class="mt-14 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-[#cfdad2] pt-6 text-[17px] print:hidden"><span class="font-bold text-[#182820]">{{ $I['help']['title'] }}</span><a href="{{ route('public.contact') }}" class="font-bold text-[#0A4527] underline underline-offset-4 hover:no-underline">{{ $I['help']['action'] }}</a></p>
            @endif
        </div>
    </div>
</div>
@endsection
