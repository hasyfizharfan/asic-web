@extends('layouts.auth', ['title' => __('asic-auth.code.title') . ' - ASIC 2027', 'photo' => 'images/asic/photos/farmers-planting.jpg', 'formWidth' => 'max-w-[460px]'])

@section('content')
<div class="auth-rise text-center" x-data="{ email: @js($email) }">
    <h1 class="font-serif text-[30px] font-semibold leading-tight text-[#182820]">{{ __('asic-auth.code.title') }}</h1>
    @if ($email !== '')
        <p class="mt-2 text-[16px] text-on-surface-variant">{{ __('asic-auth.code.sent_to') }} <strong class="break-all text-on-surface">{{ $email }}</strong></p>
    @else
        <label class="mt-5 block text-left text-sm font-semibold">{{ __('asic-auth.email_label') }}
            <input type="email" x-model="email" autocomplete="email" maxlength="100" placeholder="{{ __('asic-auth.email_placeholder') }}" class="mt-1 w-full">
        </label>
    @endif
    <div class="mt-7"><x-form.code-slots email="email" /></div>
    <p class="mt-4 text-[15px] text-on-surface-variant">{{ __('asic-common.email_spam_short') }}</p>
    @php $people = app(\App\Services\PublicContent::class)->contacts(app(\App\Services\PublicContent::class)->activeEvent())->filter(fn ($c) => filled($c->whatsapp)); @endphp
    @if($people->isNotEmpty())
        <p class="mt-3 text-[15px] text-on-surface-variant">{{ __('asic-auth.code.help') }} @foreach($people as $person)<a href="{{ $person->whatsappUrl(__('asic-info.contact.wa_message')) }}" target="_blank" rel="noopener noreferrer" class="whitespace-nowrap font-bold text-[#15803D] hover:underline">{{ $person->nama }}</a>@if(! $loop->last), @endif @endforeach</p>
    @endif
    <a href="{{ route('auth.participant.login') }}" class="mt-6 inline-block text-[15px] font-bold text-primary hover:underline">{{ __('asic-auth.sign_in_btn') }}</a>
</div>
@endsection
