@php
    $currentRole = match(true) {
        request()->is('_fe/participant*') || request()->is('participant*') => 'participant',
        request()->is('_fe/secretariat*') || request()->is('secretariat*') => 'secretariat',
        request()->is('_fe/treasurer*') || request()->is('treasurer*') => 'treasurer',
        request()->is('_fe/admin*') || request()->is('admin*') => 'admin',
        default => 'website',
    };
    $locale = app()->getLocale();
@endphp

<aside id="proto-review-bar" class="sticky top-0 z-50 h-11 bg-[#0A4527] text-white flex items-center justify-between px-3 sm:px-6 text-xs border-b border-white/10 shadow-md select-none font-sans">
    <!-- Left: Branding -->
    <div class="flex items-center gap-2">
        <a href="{{ route('portal.landing') }}" class="font-bold tracking-tight text-white flex items-center gap-1.5 hover:opacity-90 transition">
            <span class="w-2.5 h-2.5 rounded-2xl bg-[#E9B41A] inline-block animate-pulse"></span>
            <span class="font-display font-bold">ASIC 2027</span>
        </a>
        <span class="hidden md:inline-block text-[11px] text-white/60 font-mono">| Review Mode</span>
    </div>

    <!-- Center: Role Switcher Buttons (Matches Prototype #bar) -->
    <nav class="flex items-center gap-1 sm:gap-1.5 overflow-x-auto py-1 scrollbar-none" aria-label="Portal Role Navigation">
        <a href="{{ route('portal.landing') }}"
           class="px-2.5 py-1 rounded-md text-xs transition whitespace-nowrap {{ $currentRole === 'website' ? 'bg-[#E9B41A] text-[#111827] font-bold shadow-xs' : 'text-white/80 hover:text-white hover:bg-white/10 border border-white/20' }}">
            {{ $locale === 'id' ? 'Situs Web' : 'Website' }}
        </a>
        <a href="{{ route('portal.participant.dashboard') }}"
           class="px-2.5 py-1 rounded-md text-xs transition whitespace-nowrap {{ $currentRole === 'participant' ? 'bg-[#E9B41A] text-[#111827] font-bold shadow-xs' : 'text-white/80 hover:text-white hover:bg-white/10 border border-white/20' }}">
            {{ $locale === 'id' ? 'Peserta' : 'Participant' }}
        </a>
        <a href="{{ route('portal.secretariat.dashboard') }}"
           class="px-2.5 py-1 rounded-md text-xs transition whitespace-nowrap {{ $currentRole === 'secretariat' ? 'bg-[#E9B41A] text-[#111827] font-bold shadow-xs' : 'text-white/80 hover:text-white hover:bg-white/10 border border-white/20' }}">
            {{ $locale === 'id' ? 'Sekretariat' : 'Secretariat' }}
        </a>
        <a href="{{ route('portal.treasurer.dashboard') }}"
           class="px-2.5 py-1 rounded-md text-xs transition whitespace-nowrap {{ $currentRole === 'treasurer' ? 'bg-[#E9B41A] text-[#111827] font-bold shadow-xs' : 'text-white/80 hover:text-white hover:bg-white/10 border border-white/20' }}">
            {{ $locale === 'id' ? 'Bendahara' : 'Treasurer' }}
        </a>
        <a href="{{ route('portal.admin.dashboard') }}"
           class="px-2.5 py-1 rounded-md text-xs transition whitespace-nowrap {{ $currentRole === 'admin' ? 'bg-[#E9B41A] text-[#111827] font-bold shadow-xs' : 'text-white/80 hover:text-white hover:bg-white/10 border border-white/20' }}">
            Admin
        </a>
    </nav>

    <!-- Right: Language Toggle Segmented Pill -->
    <div class="flex items-center gap-1 bg-black/20 p-0.5 rounded-lg border border-white/15">
        <a href="{{ route('portal.language', 'id') }}"
           class="px-2 py-0.5 rounded-sm text-[11px] font-bold transition {{ $locale === 'id' ? 'bg-[#E9B41A] text-[#111827] shadow-xs' : 'text-white/70 hover:text-white' }}"
           title="Bahasa Indonesia">
            ID
        </a>
        <a href="{{ route('portal.language', 'en') }}"
           class="px-2 py-0.5 rounded-sm text-[11px] font-bold transition {{ $locale === 'en' ? 'bg-[#E9B41A] text-[#111827] shadow-xs' : 'text-white/70 hover:text-white' }}"
           title="English">
            EN
        </a>
    </div>
</aside>

