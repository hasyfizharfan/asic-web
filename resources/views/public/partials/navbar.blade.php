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
        ['#committee', $N['nav_committee'], 'wide'], ['#sponsorship', $N['nav_sponsorship'], 'wide'], ['#contact', __('asic-landing.nav_contact'), ''],
    ];
@endphp
<div x-data="{ scrolled: {{ $overlay ? 'false' : 'true' }}, open: false, overlay: {{ $overlay ? 'true' : 'false' }},
        track() { if (this.overlay) this.scrolled = window.scrollY > (this.scrolled ? 12 : 48); } }"
     x-init="track()" @scroll.window.passive="track()" @keydown.escape.window="open = false"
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
         class="mx-auto mt-2 max-w-[1360px] rounded-[24px] bg-[#06291A] p-4 text-white shadow-2xl ring-1 ring-white/10 xl:hidden">
        <div class="grid gap-1 sm:grid-cols-2">
            @foreach($links as [$href, $label])
                <a href="{{ $base.$href }}" @click="open = false" class="rounded-[12px] px-3 py-2.5 text-base hover:bg-white/10">{{ $label }}</a>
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
