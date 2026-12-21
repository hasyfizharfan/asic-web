<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Login - ASIC 2027' }}</title>
    @include('partials.fonts')
    @include('partials.favicon')
    @include('partials.asic-i18n')
    @vite(['resources/css/asic.css', 'resources/js/asic.js'])
    @stack('styles')
    {{-- Datang dari tombol Buat Akun/Masuk: tirai foto sudah menutup layar sejak gambar pertama --}}
    <script>try{var t=+sessionStorage.getItem('asic-expand');sessionStorage.removeItem('asic-expand');if(8000>Date.now()-t)document.documentElement.classList.add('is-arriving')}catch(e){}</script>
</head>
@php
    $authEvent = app(\App\Services\PublicContent::class)->activeEvent();
    $authPhoto = $photo ?? 'images/asic/photos/farmer-field.jpg';
    $A = trans('asic-auth.split');
@endphp
<body class="min-h-screen bg-[#F7FAF8] font-sans text-on-surface antialiased selection:bg-primary selection:text-white">
<div id="asic-arrive" class="asic-curtain" aria-hidden="true"><img class="asic-curtain__photo" src="{{ asset($authPhoto) }}" alt=""><img class="asic-curtain__logo" src="{{ asset('images/asic/logo-asic-2027.png') }}" alt=""></div>
<script>
    // Tirai menyusut menjadi panel foto di kiri (laptop) atau terangkat ke atas (HP).
    (function () {
        var root = document.documentElement, curtain = document.getElementById('asic-arrive');
        if (!root.classList.contains('is-arriving')) return;
        var wide = window.matchMedia('(min-width: 1024px)').matches;
        var end = function () { root.classList.remove('is-arriving'); };
        curtain.lastElementChild.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 260, delay: 120, fill: 'both' });
        curtain.animate([{ clipPath: 'inset(0 0 0 0)', opacity: 1 }, { clipPath: wide ? 'inset(0 54.55% 0 0)' : 'inset(0 0 100% 0)', opacity: 1, offset: .75 }, { clipPath: wide ? 'inset(0 54.55% 0 0)' : 'inset(0 0 100% 0)', opacity: 0 }],
            { duration: 950, delay: 140, easing: 'cubic-bezier(.7, 0, .15, 1)', fill: 'both' }).finished.then(end, end);
        setTimeout(end, 1600);
    })();
</script>
<div class="grid min-h-screen lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
    {{-- Panel foto (desktop): diam, hanya formulir di kanan yang bergulir --}}
    <aside class="relative hidden overflow-hidden lg:sticky lg:top-0 lg:block lg:h-svh lg:self-start">
        <img src="{{ asset($authPhoto) }}" alt="" class="auth-photo absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-[#041C12] via-[#041C12]/70 to-[#041C12]/20" aria-hidden="true"></div>
        <div class="relative flex h-full flex-col justify-between p-10 text-white xl:p-14">
            <a href="{{ route('portal.landing') }}" class="flex w-fit items-center gap-3">
                <img src="{{ asset('images/asic/logo-asic-2027.png') }}" width="640" height="555" alt="4th ASIC 2027, Faculty of Agriculture, Universitas Andalas" class="h-auto w-36 drop-shadow-lg xl:w-44">
            </a>
            {{-- Judul acara selalu bahasa Inggris, apa pun bahasa halamannya --}}
            <div class="auth-rise max-w-lg">
                <h2 class="font-serif text-4xl font-semibold leading-tight xl:text-5xl" lang="en">Agrifood System International Conference</h2>
                <p class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-[15px] text-white/90">
                    <span class="inline-flex items-center gap-2"><span class="material-symbols-outlined text-[20px] text-[#E9B41A]" aria-hidden="true">calendar_month</span>{{ $authEvent ? \App\Support\DateRange::format($authEvent->tanggal_mulai, $authEvent->tanggal_selesai) : __('asic-landing.hero_info.dates_default') }}</span>
                    <span class="inline-flex items-center gap-2"><span class="material-symbols-outlined text-[20px] text-[#E9B41A]" aria-hidden="true">location_on</span>{{ $authEvent?->lokasi ?: __('asic-landing.hero_info.venue_default') }}</span>
                    <span class="inline-flex items-center gap-2"><span class="material-symbols-outlined text-[20px] text-[#E9B41A]" aria-hidden="true">groups</span>{{ $A['hybrid'] }}</span>
                </p>
            </div>
            <p class="text-xs text-white/60">© {{ date('Y') }} ASIC 2027 · {{ __('asic-landing.fact_organizer_val') }}</p>
        </div>
    </aside>

    {{-- Panel form --}}
    <div class="flex min-h-screen flex-col">
        <header class="flex items-center justify-between px-5 py-2.5 sm:px-10">
            <a href="{{ route('portal.landing') }}" class="inline-flex items-center gap-2 rounded-lg py-2 text-sm font-semibold text-primary hover:text-[#0F6238]">
                <span class="material-symbols-outlined text-[20px]">arrow_back</span>{{ __('asic-auth.back_to_home') }}
            </a>
            <x-layout.lang-switcher theme="light" />
        </header>
        <main class="flex flex-1 justify-center px-5 pb-8 sm:px-10 {{ ($anchorTop ?? false) ? 'items-start pt-4 sm:pt-[9vh]' : 'items-center' }}">
            <div class="w-full {{ $formWidth ?? 'max-w-md' }}">
                @yield('content')
            </div>
        </main>
    </div>
</div>
<x-ui.toast />
@stack('scripts')
</body>
</html>
