{{-- Tombol tanya cepat ke panitia terkait dengan pesan yang sudah terisi.
     topic: kunci di App\Support\QuickContact; params: isi pesan; js: ekspresi Alpine berisi params yang baru diketahui di browser. --}}
@props(['topic', 'params' => [], 'js' => null, 'dark' => false])
@php
    $askUrl = \App\Support\QuickContact::urlFor($topic);
    $askUser = auth()->user();
    $askParams = $params + ['name' => $askUser?->participant?->full_name ?: $askUser?->email];
    $askMessage = \App\Support\QuickContact::message($topic, $askParams);
@endphp
@if($askUrl)
<a href="{{ \App\Support\QuickContact::link($askUrl, $askMessage) }}" @if($js) :href="window.asicAsk(@js($askUrl), @js($askMessage), {{ $js }})" @endif
    target="_blank" rel="noopener noreferrer"
    {{ $attributes->merge(['class' => 'inline-flex h-12 items-center gap-2.5 rounded-xl border px-5 text-[16px] font-bold '.($dark ? 'border-white/50 text-white hover:bg-white/10' : 'border-[#15803D] bg-white text-[#15803D] hover:bg-[#E9F6EE]')]) }}>
    @if(str_starts_with($askUrl, 'mailto:'))<span class="material-symbols-outlined text-[20px]" aria-hidden="true">mail</span>@else<span class="shrink-0">@include('partials.whatsapp-icon')</span>@endif
    {{ __('asic-participant.portal.ask.'.\App\Support\QuickContact::roleFor($topic)) }}</a>
@endif
