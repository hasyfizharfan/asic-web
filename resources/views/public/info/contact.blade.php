@extends('layouts.info', ['active' => 'contact'])

@section('info')
@php $C = trans('asic-info.contact'); $email = config('asic.contact_email') ?: $contacts->pluck('email')->filter()->first(); @endphp
@if($email)
    <ul class="divide-y divide-[#cfdad2] border-y border-[#cfdad2]">
        @foreach($C['topics'] as [$icon, $title, $about, $subject])
            <li><a href="mailto:{{ $email }}?subject={{ rawurlencode('ASIC 2027: '.$subject) }}" class="group flex items-center gap-4 py-4 sm:gap-5">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-[#E2ECE5] text-[#0A4527]"><span class="material-symbols-outlined" aria-hidden="true">{{ $icon }}</span></span>
                <span class="min-w-0 flex-1"><span class="block text-[18px] font-bold leading-snug text-[#182820] group-hover:text-[#0A4527]">{{ $title }}</span><span class="block text-[16px] leading-snug text-[#4A584F]">{{ $about }}</span></span>
                <span class="hidden shrink-0 text-[16px] font-bold text-[#0A4527] underline-offset-4 group-hover:underline sm:block">{{ $C['write'] }}</span>
                <span class="material-symbols-outlined asic-arrow text-[22px] text-[#0A4527]" aria-hidden="true">arrow_forward</span>
            </a></li>
        @endforeach
    </ul>
    <p class="mt-4 text-[17px] text-[#3b4a40]">{{ $C['tip'] }}</p>
@endif

<div class="mt-12 grid gap-x-12 gap-y-10 md:grid-cols-2">
    @if($contacts->isNotEmpty())
        <section>
            <h2 class="text-2xl font-bold text-[#0A4527]">{{ $C['people'] }}</h2>
            <ul class="mt-4 space-y-5 text-[17px]">
                @foreach($contacts as $contact)
                    <li>
                        <p class="font-bold leading-snug">{{ $contact->nama }}</p>
                        @if($contact->localized('peran'))<p class="text-[16px] text-[#4A584F]">{{ $contact->localized('peran') }}</p>@endif
                        @if($contact->email && $contact->email !== $email)<p><a class="font-bold text-[#0A4527] underline underline-offset-4" href="mailto:{{ $contact->email }}">{{ $contact->email }}</a></p>@endif
                        @if($contact->telepon)<p>{{ $contact->telepon }}</p>@endif
                        @if($contact->whatsapp)<p class="mt-2"><a class="inline-flex items-center gap-2 rounded-full bg-[#15803D] px-4 py-2 text-[16px] font-bold text-white hover:bg-[#126c34]" href="{{ $contact->whatsappUrl($C['wa_message']) }}" target="_blank" rel="noopener noreferrer">@include('partials.whatsapp-icon'){{ $contact->whatsapp }}</a></p>@endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
    <section>
        <h2 class="text-2xl font-bold text-[#0A4527]">{{ $C['office'] }}</h2>
        <address class="mt-4 text-[17px] not-italic leading-relaxed">@foreach($C['office_lines'] as $line){{ $line }}<br>@endforeach</address>
        @if($email)<a href="mailto:{{ $email }}" class="mt-2 inline-block text-[17px] font-bold text-[#0A4527] underline underline-offset-4 hover:no-underline">{{ $email }}</a>@endif
    </section>
    @if($channels->isNotEmpty())
        <section>
            <h2 class="text-2xl font-bold text-[#0A4527]">{{ $C['groups'] }}</h2>
            <ul class="mt-4 space-y-2 text-[17px]">@foreach($channels as $channel)<li>@if(preg_match('#^https://#i', $channel->url))<a href="{{ $channel->url }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#0A4527] underline underline-offset-4">{{ $channel->nama_kanal }}</a>@else<span class="font-bold">{{ $channel->nama_kanal }}</span>@endif <span class="text-[#4A584F]">({{ $channel->jenis_kanal }})</span></li>@endforeach</ul>
        </section>
    @endif
</div>
@endsection
