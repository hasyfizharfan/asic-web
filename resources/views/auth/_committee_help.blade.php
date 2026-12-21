{{-- Bantuan WhatsApp panitia untuk halaman yang belum masuk akun. --}}
@php $helpContent = app(\App\Services\PublicContent::class); $people = $helpContent->contacts($helpContent->activeEvent())->filter(fn ($c) => filled($c->whatsapp)); @endphp
@if($people->isNotEmpty())
    <p class="mt-5 text-[15px] text-on-surface-variant">{{ __('asic-auth.code.help') }} @foreach($people as $person)<a href="{{ $person->whatsappUrl(__('asic-info.contact.wa_message')) }}" target="_blank" rel="noopener noreferrer" class="whitespace-nowrap font-bold text-[#15803D] hover:underline">{{ $person->nama }}</a>@if(! $loop->last), @endif @endforeach</p>
@endif
