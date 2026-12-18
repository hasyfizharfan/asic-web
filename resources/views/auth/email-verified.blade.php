@extends('layouts.auth', ['title' => __('asic-auth.verify.page_title') . ' - ASIC 2027', 'photo' => 'images/asic/photos/farmer-field.jpg'])

@php $V = trans('asic-auth.verify'); $already = $status === 'already'; @endphp

@section('content')
<div class="text-center">
    <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-[#E6F4EA] text-primary" aria-hidden="true">
        <span class="material-symbols-outlined text-[46px]">{{ $already ? 'verified' : 'mark_email_read' }}</span>
    </span>
    <h1 class="mt-5 font-serif text-[30px] font-semibold leading-tight text-[#182820]">{{ $already ? $V['already_title'] : $V['verified_title'] }}</h1>
    <p class="mx-auto mt-2 max-w-md text-[15px] leading-relaxed text-on-surface-variant">
        {{ __($already ? 'asic-auth.verify.already_body' : 'asic-auth.verify.done_body', ['email' => $email]) }}
    </p>
</div>

<div class="mt-7 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5">
    <p class="text-sm font-bold text-[#182820]">{{ $V['next_title'] }}</p>
    <ol class="mt-3 space-y-3 text-sm text-on-surface-variant">
        @foreach (['next_1', 'next_2', 'next_3'] as $i => $step)
            <li class="flex items-start gap-3">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-bold text-white">{{ $i + 1 }}</span>
                <span class="pt-0.5 leading-relaxed">{{ $V[$step] }}</span>
            </li>
        @endforeach
    </ol>
</div>

<a href="{{ route('auth.participant.login') }}" class="mt-6 inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary text-[15px] font-bold text-white transition hover:bg-[#168348]">
    {{ $V['sign_in'] }}<span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_forward</span>
</a>
@endsection
