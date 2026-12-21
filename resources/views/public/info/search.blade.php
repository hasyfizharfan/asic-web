@extends('layouts.info', ['active' => 'search', 'heading' => __('asic-info.search.title'), 'lead' => $q !== '' ? str_replace([':n', ':q'], [$results->count(), $q], __('asic-info.search.found')) : __('asic-info.search.lead')])

@section('info')
@forelse($results as $item)
    <article class="border-t border-[#cfdad2] py-5 first:border-t-0 first:pt-0">
        <h2 class="text-xl font-bold leading-snug"><a href="{{ $item['url'] }}" class="text-[#0A4527] underline-offset-4 hover:underline">{{ $item['title'] }}</a></h2>
        <p class="text-[15px] font-bold text-[#7a5d00]">{{ $item['page'] }}</p>
        @if($item['snippet'])<p class="mt-1 max-w-[70ch] text-[17px] text-[#3b4a40]">{{ $item['snippet'] }}</p>@endif
    </article>
@empty
    @if($q !== '')<p class="text-[17px] text-[#3b4a40]">{{ __('asic-info.search.none') }}</p>@endif
@endforelse
@endsection
