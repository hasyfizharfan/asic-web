<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'ASIC 2027 - Agrifood System International Conference' }}</title>
    @isset($metaDescription)<meta name="description" content="{{ $metaDescription }}">@endisset
    @include('partials.fonts')
    
    @include('partials.favicon')
    <style>
        ::-webkit-scrollbar { display: none !important; width: 0px !important; }
        * { scrollbar-width: none !important; -ms-overflow-style: none !important; }
    </style>
    @include('partials.asic-i18n')
    @vite(['resources/css/asic.css', 'resources/js/asic.js'])
    @stack('styles')
</head>
<body class="bg-[#F7FAF8] text-[#182820] antialiased font-sans selection:bg-[#0A4527] selection:text-white">
    <div class="min-h-screen flex flex-col">
        <!-- Main Content (Hero with Integrated Navbar + Sections) -->
        <main class="flex-1">
            @yield('content')
        </main>

        <!-- Footer -->
        @php $F = trans('asic-landing.footer'); @endphp
        <footer id="contact" class="relative overflow-hidden bg-[#041C12] text-white/80">
            <div class="mx-auto max-w-7xl px-6 pb-10 pt-16 lg:px-8">
                <div class="grid gap-10 md:grid-cols-12">
                    <div class="space-y-4 md:col-span-5">
                        <div class="flex items-center gap-3">
                            <img src="{{ asset('images/asic/logo-asic-2027.png') }}" width="640" height="555" alt="" class="h-auto w-28 shrink-0" loading="lazy" decoding="async">
                            <div>
                                <p class="font-serif text-2xl font-semibold text-white">ASIC 2027</p>
                                <p class="text-xs font-semibold uppercase tracking-wider text-[#C6D9CC]">Agrifood System International Conference</p>
                            </div>
                        </div>
                        <p class="max-w-md text-[15px] leading-relaxed text-white/70">{{ $F['about'] }}</p>
                        <p class="flex items-center gap-2 text-sm text-white/70"><span class="material-symbols-outlined text-[18px] text-[#E9B41A]">location_on</span>{{ $F['address'] }}</p>
                    </div>
                    <div class="md:col-span-3">
                        <h4 class="mb-4 text-xs font-bold uppercase tracking-wider text-white">{{ __('asic-public.nav.information') }}</h4>
                        <ul class="space-y-2.5 text-sm">
                            <li><a href="{{ route('portal.landing') }}" class="hover:text-white">{{ __('asic-public.nav.home') }}</a></li>
                            <li><a href="{{ route('public.downloads') }}" class="hover:text-white">{{ __('asic-documents.public.title') }}</a></li>
                            <li><a href="{{ route('public.archive') }}" class="hover:text-white">{{ __('asic-documents.archive.title') }}</a></li>
                            @foreach(($publicPages ?? []) as $name => $available)
                                @if($available && ! in_array($name, ['terms', 'privacy', 'ethics'], true))<li><a href="{{ route('public.'.$name) }}" class="hover:text-white">{{ __('asic-public.nav.'.$name) }}</a></li>@endif
                            @endforeach
                        </ul>
                    </div>
                    <div class="md:col-span-4">
                        <h4 class="mb-4 text-xs font-bold uppercase tracking-wider text-white">{{ __('asic-public.nav.legal') }}</h4>
                        <ul class="space-y-2.5 text-sm">
                            @foreach(['terms', 'privacy', 'ethics'] as $name)
                                @if(($publicPages[$name] ?? false))<li><a href="{{ route('public.'.$name) }}" class="hover:text-white">{{ __('asic-public.nav.'.$name) }}</a></li>@endif
                            @endforeach
                        </ul>
                        @if(config('asic.contact_email'))
                            <a href="mailto:{{ config('asic.contact_email') }}" class="mt-4 inline-flex items-center gap-2 text-sm text-[#C6D9CC] hover:underline"><span class="material-symbols-outlined text-[18px]">mail</span>{{ config('asic.contact_email') }}</a>
                        @endif
                        <a href="{{ route('auth.participant.register') }}" data-expand class="mt-6 inline-flex items-center gap-2 rounded-full bg-[#E9B41A] px-5 py-2.5 text-sm font-bold text-[#06291A] hover:bg-[#F4C63C]">{{ __('asic-landing.btn_register') }} <span class="material-symbols-outlined text-[18px]">arrow_outward</span></a>
                    </div>
                </div>
                <div class="mt-12 flex flex-col items-center justify-between gap-3 border-t border-white/10 pt-6 text-xs text-white/50 sm:flex-row">
                    <p>© {{ date('Y') }} ASIC 2027 · {{ __('asic-landing.fact_organizer_val') }}</p>
                    <p>{{ $F['photo_credit'] }}</p>
                </div>
            </div>
        </footer>
    </div>

    <x-ui.pdf-viewer />
    @stack('scripts')
</body>
</html>
