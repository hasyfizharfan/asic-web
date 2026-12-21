{{-- Lupa kata sandi: isi email, lalu petunjuk membuka tautan di email. Jawaban selalu sama agar tidak membocorkan email yang terdaftar. --}}
@extends('layouts.auth', ['title' => __('asic-auth.forgot.title') . ' - ASIC 2027', 'photo' => 'images/asic/photos/farmer-field.jpg', 'formWidth' => 'max-w-[460px]'])

@php $G = trans('asic-auth.forgot'); @endphp

@section('content')
<div class="auth-rise" x-data="{
    email: @js($email), sent: false, busy: false, error: '', wait: 0,
    async send() {
        if (this.busy || this.wait > 0) return;
        this.busy = true; this.error = '';
        const result = await window.asicApi.post('/api/password/forgot', { email: this.email.trim() });
        this.busy = false;
        if (!result.ok) { this.error = result.errors?.email?.[0] || result.error || @js($G['failed']); return; }
        this.sent = true; this.wait = 60;
        const timer = setInterval(() => { if (--this.wait <= 0) clearInterval(timer); }, 1000);
    }
}">
    <div x-show="! sent">
        <h1 class="font-serif text-[30px] font-semibold leading-tight text-[#182820]">{{ $G['title'] }}</h1>
        <p class="mt-2 text-[16px] text-on-surface-variant">{{ $G['lead'] }}</p>
        <form @submit.prevent="send()" class="mt-7 space-y-4">
            <label class="block text-sm font-semibold">{{ __('asic-auth.email_label') }}
                <input type="email" x-model="email" name="email" required maxlength="150" autocomplete="email" placeholder="{{ __('asic-auth.email_placeholder') }}" class="mt-1 h-12 w-full" :aria-invalid="(error !== '').toString()">
            </label>
            <p x-show="error" x-text="error" style="display: none" role="alert" class="text-[15px] font-semibold text-error"></p>
            <button type="submit" :disabled="busy" class="inline-flex h-12 w-full items-center justify-center bg-primary text-[16px] font-bold text-white hover:bg-[#0F6238] disabled:opacity-60" x-text="busy ? @js($G['sending']) : @js($G['send'])">{{ $G['send'] }}</button>
        </form>
    </div>
    <div x-show="sent" style="display: none" role="status">
        <span class="grid h-14 w-14 place-items-center rounded-full bg-[#E2ECE5] text-primary"><span class="material-symbols-outlined !text-[28px]" aria-hidden="true">mark_email_unread</span></span>
        <h1 class="mt-5 font-serif text-[30px] font-semibold leading-tight text-[#182820]">{{ $G['sent_title'] }}</h1>
        <p class="mt-2 text-[16px] text-on-surface-variant">{{ $G['sent_before'] }} <strong class="break-all text-on-surface" x-text="email"></strong>{{ $G['sent_after'] }}</p>
        <p class="mt-3 text-[16px] text-on-surface-variant">{{ __('asic-common.email_spam_note', ['from' => config('mail.from.address')]) }}</p>
        <div class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-[16px] font-bold text-primary">
            <button type="button" @click="send()" :disabled="busy || wait > 0" class="underline underline-offset-4 hover:no-underline disabled:text-on-surface-variant disabled:no-underline" x-text="wait > 0 ? @js($G['resend_in']).replace(':n', wait) : @js($G['resend'])"></button>
            <button type="button" @click="sent = false" class="underline underline-offset-4 hover:no-underline">{{ $G['change'] }}</button>
        </div>
        <p x-show="error" x-text="error" style="display: none" role="alert" class="mt-3 text-[15px] font-semibold text-error"></p>
    </div>
    @include('auth._committee_help')
    <a href="{{ $loginUrl }}" class="mt-6 inline-flex items-center gap-1.5 text-[16px] font-bold text-primary hover:underline"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>{{ $G['back'] }}</a>
</div>
@endsection
