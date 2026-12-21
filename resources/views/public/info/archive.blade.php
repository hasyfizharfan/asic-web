@extends('layouts.info', ['active' => 'archive'])

@section('info')
@php $A = trans('asic-info.archive'); @endphp
@if($q || $year || $events->total() > 6)
    <form method="GET" action="{{ route('public.archive') }}" class="mb-10 flex flex-wrap gap-3">
        <input name="q" value="{{ $q }}" maxlength="100" placeholder="{{ __('asic-documents.archive.search') }}" aria-label="{{ __('asic-documents.archive.search') }}" class="min-w-[14rem] flex-1 rounded-full border border-[#8fa196] bg-white px-5 text-[17px]">
        <select name="year" class="rounded-full border border-[#8fa196] bg-white px-5 text-[17px]" aria-label="{{ __('asic-documents.archive.year') }}">
            <option value="">{{ __('asic-documents.archive.all_years') }}</option>
            @foreach($years as $option)<option value="{{ $option }}" @selected($year === $option)>{{ $option }}</option>@endforeach
        </select>
        <button class="rounded-full bg-[#0A4527] px-6 py-2.5 text-[16px] font-bold text-white">{{ __('asic-documents.archive.filter') }}</button>
    </form>
@endif
@forelse($events as $event)
    @php $photo = $covers[$event->nama_event] ?? null; $links = $publications->get($event->nama_event); @endphp
    <article class="grid gap-x-10 gap-y-5 border-t border-[#cfdad2] py-10 first:border-t-0 first:pt-0 md:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
        @if($photo)<a href="{{ route('public.archive.show', $event->id_event) }}" tabindex="-1" aria-hidden="true" class="block self-start overflow-hidden rounded-[14px]"><img src="{{ $photo }}" alt="" class="aspect-[3/2] w-full object-cover transition duration-500 hover:scale-[1.03]" loading="lazy" decoding="async"></a>@endif
        <div class="{{ $photo ? '' : 'md:col-span-2' }}">
            <h2 class="text-3xl font-bold leading-tight text-[#0A4527]">{{ $event->nama_event }}</h2>
            <p class="mt-1 text-[16px] text-[#4A584F]">{{ collect([\App\Support\DateRange::format($event->tanggal_mulai, $event->tanggal_selesai), $event->lokasi])->filter()->implode(', ') }}</p>
            @if($event->tema)<p lang="en" class="mt-3 text-pretty text-[19px] font-bold leading-snug text-[#182820]">{{ $event->tema }}</p>@endif
            @if($links)
                <ul class="mt-4 space-y-1.5 text-[16px]">@foreach($links as $item)@include('public.info._publication', ['item' => $item])@endforeach</ul>
            @endif
            <a href="{{ route('public.archive.show', $event->id_event) }}" class="mt-5 inline-flex rounded-full px-5 py-2.5 text-[16px] font-bold text-[#0A4527] ring-1 ring-[#0A4527] hover:bg-[#E2ECE5]">{{ $A['see'] }}</a>
        </div>
    </article>
@empty
    @include('public.info._empty', ['text' => __('asic-documents.archive.empty')])
@endforelse
{{ $events->links() }}
@endsection
