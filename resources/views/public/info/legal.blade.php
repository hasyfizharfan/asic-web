@extends('layouts.info', ['active' => $page, 'heading' => $legal?->localized('judul')])

@section('info')
@php $W = trans('asic-info.legal'); @endphp
@if(! $legal)
    @include('public.info._empty', ['text' => __('asic-public.legal_unpublished')])
@else
    @php $toc = \App\Support\RichText::headings($legal->localized('isi')); @endphp
    <p class="flex flex-wrap items-center gap-x-6 gap-y-2 text-[16px] text-[#4A584F]">
        <span class="font-bold text-[#182820]">{{ str_replace(':version', $legal->versi, $W['version']) }}</span>
        @if($legal->berlaku_mulai)<span>{{ str_replace(':date', \App\Support\DateRange::format($legal->berlaku_mulai), $W['effective']) }}</span>@endif
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 font-bold text-[#0A4527] hover:underline print:hidden"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">print</span>{{ $W['print'] }}</button>
    </p>
    @if(count($toc) > 2)
        <nav aria-label="{{ $W['toc'] }}" class="mt-6 rounded-[14px] bg-white px-6 py-5 ring-1 ring-[#cfdad2] print:hidden">
            <p class="text-[16px] font-bold">{{ $W['toc'] }}</p>
            <ol class="mt-2 gap-x-10 text-[16px] sm:columns-2">@foreach($toc as $id => $title)<li class="break-inside-avoid py-1"><a href="#{{ $id }}" class="font-bold text-[#0A4527] underline-offset-4 hover:underline">{{ $title }}</a></li>@endforeach</ol>
        </nav>
    @endif
    <article class="info-prose mt-8 max-w-[70ch]">{{ \App\Support\RichText::html($legal->localized('isi')) }}</article>
@endif
@endsection
