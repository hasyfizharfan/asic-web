@extends('layouts.info', ['active' => 'sponsorship'])

@section('info')
@php
    $S = trans('asic-info.sponsorship');
    $intro = $blocks->where('section', 'sponsorship_intro'); $exhibition = $blocks->where('section', 'exhibition_intro');
    // Manfaat dipisah per baris atau titik koma; harga dua bahasa "A / B" ditampilkan sesuai bahasa aktif.
    $benefits = fn ($p) => array_values(array_filter(array_map(fn ($b) => \Illuminate\Support\Str::ucfirst(rtrim(trim($b), '.')), preg_split('/\R|;/', (string) $p->localized('manfaat')))));
    $price = function (?string $text) { $parts = explode(' / ', (string) $text); return count($parts) === 2 ? $parts[app()->getLocale() === 'en' ? 1 : 0] : $text; };
@endphp
@foreach($intro as $block)@include('public.info._block', ['block' => $block])@endforeach
@if($intro->isNotEmpty())
    <dl class="grid grid-cols-2 gap-x-8 gap-y-6 border-y border-[#cfdad2] py-6 md:grid-cols-4">@foreach($S['facts'] as [$number, $label])<div class="flex flex-col-reverse justify-end"><dt class="text-[16px] leading-snug text-[#4A584F]">{{ $label }}</dt><dd class="text-4xl font-bold leading-tight text-[#0A4527]">{{ $number }}</dd></div>@endforeach</dl>
@endif

@if($packages->isNotEmpty())
    <section class="mt-12">
        <h2 class="text-2xl font-bold leading-tight text-[#0A4527]">{{ $S['packages'] }}</h2>
        <div class="mt-5 grid gap-4 md:grid-cols-3">
            @foreach($packages as $package)
                <article class="flex flex-col rounded-[18px] p-6 {{ $loop->first ? 'bg-[#0A4527] text-white' : 'bg-white ring-1 ring-[#cfdad2]' }}">
                    <h3 class="text-3xl font-bold leading-tight">{{ $package->nama }}</h3>
                    <p class="mt-1 text-[16px] font-bold {{ $loop->first ? 'text-[#E9B41A]' : 'text-[#7a5d00]' }}">{{ $price($package->harga_teks) }}</p>
                    @if($package->localized('deskripsi'))<p class="mt-3 text-[16px]">{!! nl2br(e($package->localized('deskripsi'))) !!}</p>@endif
                    <ul class="mb-6 mt-5 space-y-2.5 text-[16px] leading-snug">@foreach($benefits($package) as $benefit)<li class="flex gap-2.5"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">check</span>{{ $benefit }}</li>@endforeach</ul>
                    @if($package->kuota !== null)<p class="mb-4 text-[15px]">{{ __('asic-public.quota', ['count' => $package->kuota]) }}</p>@endif
                    <a href="#request" x-data @click="$dispatch('pick-package', '{{ $package->id_package }}')" class="mt-auto rounded-full px-5 py-2.5 text-center text-[16px] font-bold {{ $loop->first ? 'bg-[#E9B41A] text-[#06291A] hover:bg-[#F4C63C]' : 'text-[#0A4527] ring-1 ring-[#0A4527] hover:bg-[#E2ECE5]' }}">{{ str_replace(':name', $package->nama, $S['choose']) }}</a>
                </article>
            @endforeach
        </div>
    </section>
@endif

@if($exhibition->isNotEmpty())<div class="mt-12">@foreach($exhibition as $block)@include('public.info._block', ['block' => $block])@endforeach</div>@endif

@if($sponsors->isNotEmpty())
    <section class="border-t border-[#cfdad2] pt-8"><h2 class="mb-6 text-2xl font-bold leading-tight text-[#0A4527]">{{ __('asic-public.partners_title') }}</h2>@include('public.partials.sponsor-logos', ['sponsors' => $sponsors])</section>
@endif
@if($blocks->isEmpty() && $packages->isEmpty() && $sponsors->isEmpty())@include('public.info._empty')@endif

@if($event)
    <div id="request" class="mt-12 scroll-mt-28 rounded-[18px] bg-white p-6 ring-1 ring-[#cfdad2] sm:p-8">
        @include('public._sponsorship_form', ['event' => $event, 'packages' => $packages])
        <div class="mt-8 border-t border-[#cfdad2] pt-6"><h3 class="text-[18px] font-bold">{{ $S['steps_title'] }}</h3><ol class="mt-3 grid gap-x-8 gap-y-3 text-[16px] leading-snug text-[#3b4a40] md:grid-cols-3">@foreach($S['steps'] as $step)<li class="flex gap-3"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-[#E2ECE5] font-bold text-[#0A4527]">{{ $loop->iteration }}</span>{{ $step }}</li>@endforeach</ol></div>
    </div>
@endif
@endsection
