{{-- Bantuan panitia: WhatsApp narahubung (pesan awal berisi nama dan nomor registrasi) dan email. --}}
@php
    $people = $contacts->filter(fn ($c) => filled($c->whatsapp));
    $email = $contacts->pluck('email')->filter()->first();
    $message = __('asic-participant.portal.help.message', ['name' => $participant?->full_name ?: auth()->user()->email]).(($reg ?? null) ? ' '.__('asic-participant.portal.help.message_reg', ['id' => $reg->id_registration]) : '');
@endphp
@if($people->isNotEmpty() || $email)
<section data-tour="help" class="grow rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5">
    <h2 class="text-lg font-bold">{{ __('asic-participant.portal.help.title') }}</h2>
    <ul class="mt-1 divide-y divide-surface-container-high">
        @foreach($people as $person)
            <li><a href="{{ $person->whatsappUrl($message) }}" target="_blank" rel="noopener noreferrer" class="group flex items-center gap-3 py-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#E9F6EE] text-[#15803D]">@include('partials.whatsapp-icon')</span>
                <span class="min-w-0"><span class="block text-[16px] font-bold leading-snug group-hover:underline">{{ $person->nama }}</span><span class="block text-[15px] text-on-surface-variant">{{ $person->localized('peran') }}</span></span>
            </a></li>
        @endforeach
        @if($email)
            <li><a href="mailto:{{ $email }}" class="group flex items-center gap-3 py-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#E2ECE5] text-primary"><span class="material-symbols-outlined text-[22px]" aria-hidden="true">mail</span></span>
                <span class="min-w-0 break-words text-[16px] font-bold group-hover:underline">{{ $email }}</span>
            </a></li>
        @endif
    </ul>
</section>
@endif
