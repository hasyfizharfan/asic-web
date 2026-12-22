@props([
    'role' => 'participant',
    'roleName' => 'Participant',
    'nav' => []
])

@php
    $portalTitles = [
        'participant' => __('asic-nav.portal_participant') ?? 'Participant Portal',
        'reviewer' => __('asic-nav.portal_reviewer') ?? 'Reviewer Portal',
        'secretariat' => __('asic-nav.portal_secretariat') ?? 'Secretariat Portal',
        'treasurer' => __('asic-nav.portal_treasurer') ?? 'Treasurer Portal',
        'admin' => __('asic-nav.portal_admin') ?? 'Admin Portal',
    ];
    $portalSubtitle = $portalTitles[$role] ?? ucfirst($role) . ' Portal';
    
@endphp

<!-- Mobile Backdrop -->
<div x-show="sidebarOpen" 
     x-transition:enter="transition-opacity ease-linear duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-linear duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     @click="sidebarOpen = false" 
     class="fixed inset-0 z-40 bg-black/50 lg:hidden"
     style="display: none;"></div>

<!-- Sidebar Container -->
<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
       class="fixed inset-y-0 left-0 z-50 w-60 bg-primary text-white flex flex-col transition-transform duration-200 ease-in-out shadow-xl lg:shadow-none scrollbar-none [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
    
    <!-- Header Brand -->
    <div class="h-16 px-5 flex items-center justify-between border-b border-primary-container/60 shrink-0">
        <a href="{{ route('portal.landing') }}" class="flex items-center gap-3 group">
            <img src="{{ asset('images/asic/logo-asic-2027-mark.png') }}" alt="Logo" class="h-10 w-10 rounded-lg bg-white object-contain p-1">
            <div>
                <span class="block text-base font-bold tracking-tight text-white font-display">ASIC 2027</span>
                <span class="block text-[11px] text-tertiary-fixed font-medium truncate max-w-[140px]">{{ $portalSubtitle }}</span>
            </div>
        </a>

        <!-- Mobile close button -->
        <button @click="sidebarOpen = false" class="lg:hidden p-1.5 text-white/80 hover:text-white rounded-md hover:bg-primary-container transition" aria-label="Close sidebar">
            <span class="material-symbols-outlined text-xl">close</span>
        </button>
    </div>

    <!-- Navigation List (Scrollbar hidden across all browsers) -->
    <nav class="flex-1 overflow-y-auto scrollbar-none py-4 px-2 space-y-1 [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
        @php $lastGroup = null; @endphp
        @foreach($nav as $item)
            @php
                $isActive = !empty($item['route']) && (request()->routeIs($item['route']) || (isset($item['active_pattern']) && request()->is($item['active_pattern'])));
                $url = !empty($item['route']) && \Illuminate\Support\Facades\Route::has($item['route']) ? route($item['route']) : ($item['url'] ?? '#');
                $group = $item['group'] ?? null;
            @endphp
            @if($group && $group !== $lastGroup)<p class="px-3 pb-1 pt-4 text-[13px] font-bold text-white/60">{{ __('asic-nav.groups.'.$group) }}</p>@endif
            @php $lastGroup = $group; @endphp
            <a href="{{ $url }}" @if(!empty($item['route'])) data-tour="menu:{{ $item['route'] }}" @endif class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-[15px] leading-tight transition {{ $isActive ? 'bg-primary-container text-white' : 'text-white/90 hover:bg-primary-container/60 hover:text-white' }}" {!! $isActive ? 'aria-current="page"' : '' !!}>
                <span class="material-symbols-outlined shrink-0 text-[19px]" aria-hidden="true">{{ $item['icon'] ?? 'circle' }}</span>
                <span class="flex-1">{{ $item['label'] ?? '' }}</span>
                @if(!empty($item['done']))<span class="material-symbols-outlined text-[17px] text-[#E9B41A]" title="{{ __('asic-nav.done') }}" aria-label="{{ __('asic-nav.done') }}">check_circle</span>@endif
                @if(!empty($item['badge']))<span class="rounded-md bg-tertiary-fixed px-1.5 py-0.5 text-[12px] font-bold text-primary">{{ $item['badge'] }}</span>@endif
            </a>
        @endforeach
    </nav>

    <!-- Sidebar Footer / Logout -->
    <div class="p-3 border-t border-primary-container/60">
        <form data-asic-logout action="{{ route('api.logout') }}" method="POST">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 px-3 py-2 text-xs text-white/80 hover:text-white hover:bg-primary-container/40 rounded-lg transition">
                <span class="material-symbols-outlined text-[18px]">logout</span>
                <span>{{ __('asic-nav.logout') ?? 'Sign Out' }}</span>
            </button>
        </form>
    </div>
</aside>

