@extends('layouts.info', ['active' => 'faq'])

@section('info')
@php
    $Q = trans('asic-info.faq');
    $order = array_keys($Q['groups']);
    $groups = $groups->sortBy(fn ($items, $key) => ($i = array_search($key, $order, true)) === false ? 99 : $i);
@endphp
@if($groups->isEmpty())
    @include('public.info._empty')
@else
{{-- Kotak cari ada di pita judul (public.info._search); tautan hasilnya (#faq-12) langsung membuka jawabannya. --}}
<div x-data x-init="const go = () => { const item = /^#faq-\d+$/.test(window.location.hash) && document.querySelector(window.location.hash); if (item) { item.open = true; item.scrollIntoView({ block: 'start' }); } }; go(); window.addEventListener('hashchange', go)">
    @foreach($groups as $key => $items)
        <section class="mt-10 first:mt-0">
            <h2 class="text-2xl font-bold leading-tight text-[#0A4527]">{{ $Q['groups'][$key] ?? $key }}</h2>
            <div class="mt-3 divide-y divide-[#cfdad2] border-y border-[#cfdad2]">
                @foreach($items as $faq)
                    <details class="info-faq scroll-mt-28" id="faq-{{ $faq->id_faq }}">
                        <summary class="flex items-start justify-between gap-6 py-4 text-[18px] font-bold leading-snug text-[#182820] hover:text-[#0A4527]"><h3>{{ $faq->localized('pertanyaan') }}</h3><span class="material-symbols-outlined text-[#0F6238]" aria-hidden="true">add</span></summary>
                        <div class="info-prose max-w-[68ch] pb-5">{{ \App\Support\RichText::html($faq->localized('jawaban')) }}</div>
                    </details>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
@endif
@endsection
