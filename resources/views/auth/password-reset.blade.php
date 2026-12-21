{{-- Dari tautan di email. Tautan yang sudah tidak berlaku langsung diberi tahu, bukan setelah formulir diisi. --}}
@extends('layouts.auth', ['title' => __('asic-auth.split.reset_title') . ' - ASIC 2027', 'photo' => 'images/asic/photos/farmer-field.jpg', 'formWidth' => 'max-w-[460px]'])

@php $R = trans('asic-auth.split'); $G = trans('asic-auth.forgot'); @endphp

@section('content')
<div class="auth-rise">
@if(! $valid)
    <span class="grid h-14 w-14 place-items-center rounded-full bg-[#FEF6D8] text-[#7a5d00]"><span class="material-symbols-outlined !text-[28px]" aria-hidden="true">link_off</span></span>
    <h1 class="mt-5 font-serif text-[30px] font-semibold leading-tight text-[#182820]">{{ $G['invalid_title'] }}</h1>
    <p class="mt-2 text-[16px] text-on-surface-variant">{{ $G['invalid_body'] }}</p>
    <a href="{{ route('password.request', $email !== '' ? ['email' => $email] : []) }}" class="mt-7 inline-flex h-12 w-full items-center justify-center bg-primary text-[16px] font-bold text-white hover:bg-[#0F6238]">{{ $G['new_link'] }}</a>
    @include('auth._committee_help')
@else
    <h1 class="font-serif text-[30px] font-semibold leading-tight text-[#182820]">{{ $R['reset_title'] }}</h1>
    <p class="mt-2 text-[16px] text-on-surface-variant">{{ $G['reset_for'] }} <strong class="break-all text-on-surface">{{ $email }}</strong></p>
    <form action="{{ route('api.password.update') }}" method="POST" data-asic-api-form data-success-redirect="{{ route('login') }}" class="mt-7 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}" autocomplete="username">
        <p data-form-error role="alert" class="hidden rounded-lg bg-error-container px-3 py-2 text-sm font-semibold text-on-error-container"></p>
        <div>
            <x-ui.input :label="$R['new_password']" name="password" type="password" autocomplete="new-password" required />
            <p class="mt-1.5 text-[15px] text-on-surface-variant">{{ $G['rules'] }}</p>
        </div>
        <x-ui.input :label="$R['password_confirm']" name="password_confirmation" type="password" autocomplete="new-password" required />
        <button type="submit" class="inline-flex h-12 w-full items-center justify-center bg-primary text-[16px] font-bold text-white hover:bg-[#0F6238] disabled:opacity-60">{{ $R['save_password'] }}</button>
    </form>
@endif
</div>
@endsection
