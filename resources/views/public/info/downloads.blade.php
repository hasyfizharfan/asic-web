@extends('layouts.info', ['active' => 'downloads'])

@section('info')
@php $D = trans('asic-info.downloads'); @endphp
@forelse($groups as $jenis => $items)
    @php $due = $dates[$jenis] ?? null; [$title, $about] = $D['about'][$jenis] ?? [__('asic-documents.types.'.$jenis), null]; @endphp
    <section class="border-t border-[#cfdad2] py-8 first:border-t-0 first:pt-0">
        <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
            <h2 class="text-2xl font-bold leading-tight text-[#0A4527]">{{ $title }}</h2>
            @if($due)<p class="text-[16px] font-bold text-[#7a5d00]">{{ str_replace(':date', \App\Support\DateRange::short($due->tanggal_mulai, $due->tanggal_selesai), $D[$due->tanggal_selesai ? 'window' : 'due']) }}</p>@endif
        </div>
        @if($about)<p class="mt-1.5 max-w-[65ch] text-[17px] leading-snug text-[#3b4a40]">{{ $about }}</p>@endif
        <div class="mt-5 space-y-4 rounded-[14px] bg-white px-5 py-4 ring-1 ring-[#cfdad2]">
            @foreach($items as $item)@include('public.info._file', ['file' => $item])@endforeach
        </div>
    </section>
@empty
    @include('public.info._empty')
@endforelse
@endsection
