{{--
  Navbar publik. Transparan di atas hero landing ($overlay = true), lalu menyempit pelan menjadi bilah melayang saat digulir (.asic-nav di asic.css).
  Navbar sengaja tetap membulat walau bagian lain situs lancip (permintaan Bang, Des 2026).
  Di halaman publik lain langsung berbentuk bilah melayang.
--}}
@php
    $overlay = $overlay ?? false;
    $base = $overlay ? '' : route('portal.landing');
    $locale = app()->getLocale();
    $N = trans('asic-landing.sec');
    $links = [
        ['#about', __('asic-landing.nav_about'), ''], ['#cfa', __('asic-landing.nav_cfa'), ''], ['#program', $N['nav_program'], ''],
        ['#speakers', $N['nav_speakers'], ''], ['#fees', __('asic-landing.nav_fees'), ''], ['#venue', $N['nav_venue'], ''],
        ['#committee', $N['nav_committee'], 'wide'], ['#sponsorship', $N['nav_sponsorship'], 'wide'],
    ];
    // Halaman informasi (unduhan, panduan, FAQ, lokasi, dst.) dikumpulkan di satu menu.
    $I = trans('asic-info');
    $infoActive = $infoActive ?? null;
    $infoMenu = \App\Services\PublicContent::menu($publicPages ?? [], $infoActive);
@endphp
<div x-data="{ scrolled: {{ $overlay ? 'false' : 'true' }}, open: false, info: false, overlay: {{ $overlay ? 'true' : 'false' }},
        track() { if (this.overlay) this.scrolled = window.scrollY > (this.scrolled ? 12 : 48); } }"
     x-init="track()" @scroll.window.passive="track()" @keydown.escape.window="open = false; info = false"
     class="asic-nav fixed inset-x-0 top-0 z-50 {{ $overlay ? '' : 'is-scrolled' }}" :class="scrolled ? 'is-scrolled' : ''">
    <nav aria-label="{{ $N['nav_label'] }}" class="asic-nav__bar mx-auto flex items-center justify-between gap-4 text-white">
        <a href="{{ $overlay ? '#top' : route('portal.landing') }}" class="flex shrink-0 items-center gap-2.5 leading-none">
            <span class="flex h-11 w-11 items-center justify-center rounded-[12px] bg-white p-1"><img src="{{ asset('images/asic/logo-asic-2027-mark.png') }}" alt="" class="h-full w-full object-contain"></span>
            <span><span class="block font-serif text-[22px] font-semibold">ASIC 2027</span><span class="mt-0.5 block text-[10px] font-semibold tracking-[1.6px] text-white/80">UNIVERSITAS ANDALAS</span></span>
        </a>
        <div class="hidden min-w-0 items-center text-[15px] font-medium xl:flex">
            @foreach($links as [$href, $label, $size])
                @if($size === 'wide')
                    {{-- Menu tambahan hanya muat di layar lebar sebelum navbar menyempit; menyusut pelan saat digulir. --}}
                    <a href="{{ $base.$href }}" class="asic-nav__wide hidden whitespace-nowrap py-2 transition hover:text-[#E9B41A] min-[1600px]:inline-flex">{{ $label }}</a>
                @else
                    <a href="{{ $base.$href }}" class="inline-flex whitespace-nowrap rounded-full px-2.5 py-2 transition hover:bg-white/10 hover:text-[#E9B41A] 2xl:px-3">{{ $label }}</a>
                @endif
            @endforeach
            {{-- Menu Informasi: klik atau arahkan kursor; tertutup dengan Esc, klik di luar, atau saat fokus keluar. --}}
            <div class="relative" @mouseenter="info = true" @mouseleave="info = false" @click.outside="info = false" @focusout="if (! $el.contains($event.relatedTarget)) info = false">
                <button type="button" @click="info = ! info || $event.detail > 0" :aria-expanded="info.toString()" aria-controls="info-menu" class="inline-flex items-center gap-0.5 whitespace-nowrap rounded-full py-2 pl-2.5 pr-1.5 transition hover:bg-white/10 hover:text-[#E9B41A] {{ $infoActive ? 'font-bold text-[#E9B41A]' : '' }}">{{ $I['nav_label'] }}<span class="material-symbols-outlined !text-[20px] transition-transform duration-200" :class="info ? 'rotate-180' : ''" aria-hidden="true">expand_more</span></button>
                <div id="info-menu" x-show="info" x-transition.opacity.duration.150ms style="display: none;" class="absolute -right-24 top-full pt-4">
                    <div class="grid w-[700px] grid-cols-[1.15fr_1.2fr_1fr] gap-x-8 rounded-[20px] bg-white p-7 text-[#182820] shadow-[0_24px_60px_-20px_rgb(4_23_13/.6)] ring-1 ring-[#cfdad2]">
                        @foreach($infoMenu as $group => $keys)
                            <div>
                                <p class="text-[15px] font-normal text-[#4A584F]">{{ $I['groups'][$group] }}</p>
                                <ul class="mt-2">@foreach($keys as $key)<li><a href="{{ route('public.'.$key) }}" @if($key === $infoActive) aria-current="page" @endif class="-mx-3 block rounded-[10px] px-3 py-2 text-[16px] font-bold leading-snug {{ $key === $infoActive ? 'bg-[#E2ECE5] text-[#0A4527]' : 'hover:bg-[#EEF4F0] hover:text-[#0A4527]' }}">{{ $I['nav'][$key] }}</a></li>@endforeach</ul>
                            </div>
                        @endforeach
                        <a href="{{ route('public.search') }}" class="col-span-3 -mx-3 mt-4 flex items-center gap-2 border-t border-[#dde6df] px-3 pt-4 text-[16px] font-bold text-[#0A4527] hover:underline"><span class="material-symbols-outlined" aria-hidden="true">search</span>{{ $I['search']['title'] }}</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="hidden shrink-0 items-center gap-2 xl:flex">
            <div class="flex rounded-full bg-white/10 p-1 text-[13px] font-bold ring-1 ring-white/20">
                <a href="{{ route('portal.language', 'id') }}" class="rounded-full px-3 py-1.5 {{ $locale === 'id' ? 'bg-[#E9B41A] text-[#06291A]' : 'text-white/80 hover:text-white' }}">ID</a>
                <a href="{{ route('portal.language', 'en') }}" class="rounded-full px-3 py-1.5 {{ $locale === 'en' ? 'bg-[#E9B41A] text-[#06291A]' : 'text-white/80 hover:text-white' }}">EN</a>
            </div>
            <a href="{{ route('login') }}" data-expand class="rounded-full px-4 py-2 text-[15px] font-semibold hover:bg-white/10">{{ __('asic-landing.btn_login') }}</a>
            <a href="{{ route('auth.participant.register') }}" data-expand class="rounded-full bg-[#E9B41A] px-5 py-2.5 text-[15px] font-bold text-[#06291A] transition hover:bg-[#F4C63C]">{{ __('asic-landing.btn_register') }}</a>
        </div>
        <button type="button" @click="open = !open" class="rounded-full p-2 hover:bg-white/10 xl:hidden" :aria-expanded="open.toString()" aria-controls="mobile-nav" aria-label="{{ $N['menu'] }}">
            <span class="material-symbols-outlined" x-text="open ? 'close' : 'menu'">menu</span>
        </button>
    </nav>
    <div id="mobile-nav" x-show="open" x-transition @click.outside="open = false" style="display: none;"
         class="mx-auto mt-2 max-h-[calc(100dvh-110px)] max-w-[1360px] overflow-y-auto overscroll-contain rounded-[24px] bg-[#06291A] p-4 text-white shadow-2xl ring-1 ring-white/10 xl:hidden">
        <div class="grid grid-cols-2 gap-1 sm:grid-cols-4">
            @foreach($links as [$href, $label])
                <a href="{{ $base.$href }}" @click="open = false" class="rounded-[12px] px-3 py-2.5 text-base hover:bg-white/10">{{ $label }}</a>
            @endforeach
        </div>
        <a href="{{ route('public.search') }}" class="mt-3 flex items-center gap-2 border-t border-white/15 px-3 pt-4 text-base font-bold"><span class="material-symbols-outlined" aria-hidden="true">search</span>{{ $I['search']['title'] }}</a>
        <div class="mt-3 grid grid-cols-2 gap-x-1 gap-y-4 sm:grid-cols-3">
            @foreach($infoMenu as $group => $keys)
                <div class="{{ $loop->last ? 'max-sm:col-span-2' : '' }}">
                    <p class="px-3 text-[15px] text-white/75">{{ $I['groups'][$group] }}</p>
                    <ul class="mt-1 {{ $loop->last ? 'max-sm:grid max-sm:grid-cols-2 max-sm:gap-x-1' : '' }}">@foreach($keys as $key)<li><a href="{{ route('public.'.$key) }}" @if($key === $infoActive) aria-current="page" @endif class="block rounded-[12px] px-3 py-2 text-base leading-snug hover:bg-white/10 {{ $key === $infoActive ? 'font-bold text-[#E9B41A]' : '' }}">{{ $I['nav'][$key] }}</a></li>@endforeach</ul>
                </div>
            @endforeach
        </div>
        <div class="mt-3 flex items-center gap-2 border-t border-white/15 pt-3">
            <a href="{{ route('portal.language', 'id') }}" class="rounded-full px-3 py-1.5 text-sm font-bold {{ $locale === 'id' ? 'bg-[#E9B41A] text-[#06291A]' : 'bg-white/10' }}">ID</a>
            <a href="{{ route('portal.language', 'en') }}" class="rounded-full px-3 py-1.5 text-sm font-bold {{ $locale === 'en' ? 'bg-[#E9B41A] text-[#06291A]' : 'bg-white/10' }}">EN</a>
            <a href="{{ route('login') }}" data-expand class="ml-auto rounded-full px-4 py-2 text-sm font-semibold ring-1 ring-white/30">{{ __('asic-landing.btn_login') }}</a>
            <a href="{{ route('auth.participant.register') }}" data-expand class="rounded-full bg-[#E9B41A] px-4 py-2 text-sm font-bold text-[#06291A]">{{ __('asic-landing.btn_register') }}</a>
        </div>
    </div>
</div>
