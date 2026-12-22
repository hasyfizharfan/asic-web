@extends('layouts.auth', ['title' => __('asic-auth.verify.page_title') . ' - ASIC 2027', 'photo' => 'images/asic/photos/farmer-field.jpg'])

@php
    $V = trans('asic-auth.verify');
    $already = $status === 'already';
    $next = match (true) {
        $seminarType === 'Listener' && $seminarFree => __('asic-auth.wizard.after_listener_free'),
        $seminarType === 'Listener' => __('asic-auth.wizard.after_listener'),
        filled($seminarType) => __('asic-auth.wizard.after_presenter'),
        $seminarFailed => __('asic-auth.wizard.failed_note'),
        default => null,
    };
@endphp

@section('content')
<div class="auth-rise text-center">
    <svg viewBox="0 0 72 72" class="asic-check is-drawn mx-auto h-20 w-20" aria-hidden="true"><circle cx="36" cy="36" r="33"/><path d="M22 37.5 32 47l19-21"/></svg>
    <h1 class="mt-5 font-serif text-[28px] font-semibold leading-tight text-[#182820]">{{ $already ? $V['already_title'] : $V['verified_title'] }}</h1>
    <p class="mt-2 break-words text-[15px] text-on-surface-variant">{{ $email }}</p>
    @if ($next)
        <p class="mt-4 rounded-xl p-3.5 text-sm {{ $seminarFailed ? 'bg-[#FEF6D8] text-[#5c4600]' : 'bg-[#E2ECE5] text-[#0A4527]' }}">{{ $next }}</p>
    @else
        <ol class="mt-5 space-y-2.5 text-left text-sm text-on-surface-variant">
            @foreach (['next_1', 'next_2', 'next_3'] as $i => $step)
                <li class="flex items-start gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-2xl bg-primary text-xs font-bold text-white">{{ $i + 1 }}</span><span class="pt-0.5">{{ $V[$step] }}</span></li>
            @endforeach
        </ol>
    @endif
    <a href="{{ route('auth.participant.login') }}" class="mt-6 inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary text-[15px] font-bold text-white transition hover:bg-[#0F6238]">{{ $V['sign_in'] }}<span class="material-symbols-outlined asic-arrow text-[20px]" aria-hidden="true">arrow_forward</span></a>
</div>
@endsection
