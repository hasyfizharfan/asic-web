@extends('layouts.auth', ['title' => __('asic-auth.participant_portal') . ' - ASIC 2027', 'photo' => 'images/asic/photos/farmer-field.jpg'])

@section('content')
@php
    $verifyStatus = session('verify_status');
    $banner = match (true) {
        $verifyStatus === 'verified' => ['ok', 'verified', __('asic-auth.verify.verified_title'), __('asic-auth.verify.verified_body')],
        $verifyStatus === 'invalid' => ['warn', 'link_off', __('asic-auth.verify.invalid_title'), __('asic-auth.verify.invalid_body')],
        (bool) session('registered_needs_verification') => ['ok', 'mark_email_unread', __('asic-auth.verify.title'), __('asic-auth.verify.sent', ['email' => session('registered_email')])],
        (bool) (session('registered_email') || request('registered')) => ['ok', 'mark_email_read', __('asic-auth.registered_title'), session('registered_email_sent') ? __('asic-auth.registered_sent', ['email' => session('registered_email')]) : __('asic-auth.registered_plain')],
        default => null,
    };
@endphp
@if ($banner)
    <div role="status" class="auth-rise mb-5 flex items-start gap-3 rounded-xl border p-4 text-sm {{ $banner[0] === 'ok' ? 'border-[#cfe3d5] bg-[#E2ECE5] text-[#0A4527]' : 'border-[#E9B41A]/50 bg-[#FEF6D8] text-[#5c4600]' }}">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ $banner[1] }}</span>
        <div><p class="font-bold">{{ $banner[2] }}</p><p class="mt-0.5 text-[13px] leading-relaxed">{{ $banner[3] }}</p></div>
    </div>
@endif
@include('auth._login_form', [
    'badge' => __('asic-auth.participant_portal'), 'icon' => 'person',
    'desc' => __('asic-auth.participant_desc'), 'emailLabel' => __('asic-auth.email_label'), 'emailPlaceholder' => __('asic-auth.email_placeholder'),
])
@if (session('verify_status') === 'invalid' || session('registered_needs_verification'))
    <a href="{{ route('auth.email.code') }}" class="mt-4 flex h-12 items-center justify-center gap-2 border border-primary text-[15px] font-bold text-primary hover:bg-surface-container-low"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">pin</span>{{ session('verify_status') === 'invalid' ? __('asic-auth.code.open') : __('asic-auth.code.enter') }}</a>
@endif
<p class="mt-6 text-center text-sm text-on-surface-variant">
    {{ __('asic-auth.no_account') }} <a href="{{ route('auth.participant.register') }}" class="font-bold text-primary hover:underline">{{ __('asic-auth.register_now') }}</a>
</p>
@endsection
