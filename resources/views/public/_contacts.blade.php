{{-- Kontak PIC: hanya kolom yang diisi panitia. --}}
<div class="grid gap-4 md:grid-cols-2">
    @foreach($contacts as $contact)
        <article class="rounded-2xl border border-[#d9e3d0] bg-white p-5 text-sm">
            <p class="font-bold text-[#0A4527]">{{ $contact->nama }}</p>
            @if($contact->localized('peran'))<p class="text-xs text-[#3b4a40]">{{ $contact->localized('peran') }}</p>@endif
            <ul class="mt-2 space-y-1">
                @if($contact->email)<li><a class="text-[#0A4527] underline" href="mailto:{{ $contact->email }}">{{ $contact->email }}</a></li>@endif
                @if($contact->telepon)<li>{{ $contact->telepon }}</li>@endif
                @if($contact->whatsapp)<li><a class="inline-flex items-center gap-1.5 font-bold text-[#15803D] hover:underline" href="{{ $contact->whatsappUrl(__('asic-info.contact.wa_message')) }}" target="_blank" rel="noopener noreferrer">@include('partials.whatsapp-icon', ['class' => 'h-[18px] w-[18px]']){{ $contact->whatsapp }}</a></li>@endif
            </ul>
        </article>
    @endforeach
</div>
