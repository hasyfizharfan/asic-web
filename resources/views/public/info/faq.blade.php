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
<div x-data="{
    q: '', none: false,
    filter() {
        const words = this.q.toLowerCase().split(/\s+/).filter(Boolean); let shown = 0;
        this.$root.querySelectorAll('[data-group]').forEach(group => {
            let inside = 0;
            group.querySelectorAll('details').forEach(item => { const hit = words.every(w => item.textContent.toLowerCase().includes(w)); item.hidden = !hit; if (hit) inside++; });
            group.hidden = !inside; shown += inside;
        });
        this.none = !shown;
    }
}">
    <label class="relative block max-w-xl">
        <span class="sr-only">{{ $Q['search'] }}</span>
        <span class="material-symbols-outlined pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-[#4A584F]" aria-hidden="true">search</span>
        <input type="search" x-model="q" @input="filter()" placeholder="{{ $Q['search'] }}" class="h-[52px] w-full rounded-full border border-[#8fa196] bg-white pl-12 pr-5 text-[17px]">
    </label>
    <p x-show="none" style="display: none" role="status" class="mt-8 text-[17px] text-[#3b4a40]">{{ $Q['none'] }}</p>
    @foreach($groups as $key => $items)
        <section data-group class="mt-10">
            <h2 class="text-2xl font-bold leading-tight text-[#0A4527]">{{ $Q['groups'][$key] ?? $key }}</h2>
            <div class="mt-3 divide-y divide-[#cfdad2] border-y border-[#cfdad2]">
                @foreach($items as $faq)
                    <details class="info-faq">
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
