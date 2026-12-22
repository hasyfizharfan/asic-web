{{-- Daftar bertahap (permintaan Bang, Des 2026): nama → kontak → Registrasi Seminar → kata sandi, dalam satu formulir.
     Registrasi seminar dibuat server setelah email diverifikasi (App\Services\SeminarRegistrar). --}}
@extends('layouts.auth', ['title' => __('asic-auth.wizard.title') . ' - ASIC 2027', 'photo' => 'images/asic/photos/farmers-planting.jpg', 'formWidth' => 'max-w-[460px]', 'anchorTop' => true])

@php
    $R = trans('asic-auth.split');
    $W = trans('asic-auth.wizard');
    $G = trans('asic-participant.portal.reg');
    $choices = [
        ['category', 'registration_type', $G['category'], $G['categories']],
        ['mode', 'attendance_mode', $G['mode'], $G['modes']],
        ['publication', 'tujuan_publikasi', $G['publication'], $G['publications']],
    ];
    $err = fn (string $f) => new \Illuminate\Support\HtmlString('<span x-show="errors.'.$f.'" x-text="errors.'.$f.'" role="alert" class="mt-1 block text-[13px] font-medium text-error" style="display:none"></span>');
    $primaryBtn = 'inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-primary px-5 text-[15px] font-bold text-white transition hover:bg-[#0F6238] active:scale-[.98] disabled:opacity-60';
    $h1 = 'font-serif text-[28px] font-semibold leading-tight text-[#182820]';
@endphp

@section('content')
<div x-data="registerWizard(@js(['i18n' => $W]))" class="auth-rise">
    {{-- Kemajuan --}}
    <div class="asic-reveal" :class="step <= total ? 'is-open' : ''"><div><div class="pb-6">
        <div class="flex gap-1.5" role="progressbar" aria-valuemin="1" aria-valuemax="4" aria-valuenow="1" :aria-valuenow="step" aria-label="{{ $W['title'] }}">
            @foreach (range(1, 4) as $n)
                <span class="h-1 flex-1 overflow-hidden rounded-2xl bg-surface-container-highest"><span class="block h-full origin-left rounded-2xl bg-primary transition-transform duration-500 ease-out" :class="step >= {{ $n }} ? 'scale-x-100' : 'scale-x-0'"></span></span>
            @endforeach
        </div>
        <p class="mt-3 text-[13px] text-on-surface-variant" aria-live="polite" x-text="i18n.step_of.replace(':n', step).replace(':total', total)"></p>
    </div></div></div>

    <div>
        <form x-ref="form" action="{{ route('api.register') }}" method="POST" novalidate @submit.prevent="step < total ? next() : submit()" @input="clearError($event.target)" @change="clearError($event.target)">
            @csrf
            <div x-ref="stage" class="asic-stage">

            {{-- 1. Nama --}}
            <section data-step="1" x-show="step === 1">
                <h1 class="{{ $h1 }}">{{ $W['steps'][0] }}</h1>
                <div class="mt-5"><x-form.name-with-titles /></div>
            </section>

            {{-- 2. Kontak --}}
            <section data-step="2" x-show="step === 2" style="display:none">
                <h1 class="{{ $h1 }}">{{ $W['steps'][1] }}</h1>
                <div class="mt-5 space-y-4">
                    <label class="block text-sm font-semibold">{{ __('asic-auth.email_label') }}
                        <input name="email" type="email" required maxlength="100" autocomplete="email" placeholder="{{ __('asic-auth.email_placeholder') }}" class="mt-1 w-full" x-model="email">
                        <span x-show="!errors.email" class="mt-1 block text-[13px] font-normal text-on-surface-variant">{{ __('asic-auth.email_hint') }}</span>
                        {{ $err('email') }}
                    </label>
                    <label class="block text-sm font-semibold">
                        <span class="flex items-baseline justify-between">{{ __('asic-auth.country_label') }}<span class="text-xs font-normal text-on-surface-variant" x-text="i18n.billed_in.replace(':currency', currency)"></span></span>
                        <x-form.country-select name="country" value="Indonesia" required x-model="country" @change="syncSeminar()" />
                        {{ $err('country') }}
                    </label>
                    <div>
                        <label for="reg-affiliation" class="block text-sm font-semibold">{{ $R['affiliation'] }}</label>
                        <x-form.institution-input id="reg-affiliation" name="affiliation" :placeholder="$R['affiliation_ph']" :hint-on-focus="true" :allow-none="true" />
                        {{ $err('affiliation') }}
                    </div>
                    <label class="block text-sm font-semibold">{{ $R['phone'] }}
                        <input name="phone" type="tel" maxlength="20" autocomplete="tel" placeholder="+62 812…" class="mt-1 w-full">
                        {{ $err('phone') }}
                    </label>
                </div>
            </section>

            {{-- 3. Registrasi Seminar --}}
            <section data-step="3" x-show="step === 3" style="display:none">
                <div class="flex items-baseline justify-between gap-4">
                    <h1 class="{{ $h1 }}">{{ $W['steps'][2] }}</h1>
                    <button type="button" x-show="seminarReady" @click="skipSeminar()" class="shrink-0 rounded-lg py-1 text-[15px] font-bold text-primary underline underline-offset-4 hover:text-[#0F6238]">{{ $W['later'] }}</button>
                </div>
                <p x-show="seminarReady && events.length === 1 && periods.length === 1" class="mt-1 text-sm text-on-surface-variant" x-text="[events[0]?.nama_event, periods[0]?.nama_periode].filter(Boolean).join(' · ')"></p>
                <p x-show="loading" role="status" class="mt-5 text-sm text-on-surface-variant">{{ $G['loading'] }}</p>
                <p x-show="!loading && !seminarReady" class="mt-5 rounded-xl bg-surface-container-low p-4 text-sm">{{ $W['seminar_closed'] }}</p>

                <div x-show="seminarReady" class="mt-5 space-y-4">
                    <div x-show="events.length > 1 || periods.length > 1" class="grid grid-cols-2 gap-3">
                        <label class="block text-sm font-semibold">{{ $G['event'] }}
                            <select x-model="idEvent" @change="idPeriod = ''; syncSeminar()" class="mt-1 w-full"><template x-for="e in events" :key="e.id_event"><option :value="String(e.id_event)" x-text="e.nama_event" :selected="String(e.id_event) === idEvent"></option></template></select>
                        </label>
                        <label class="block text-sm font-semibold">{{ $G['period'] }}
                            <select x-model="idPeriod" @change="syncSeminar()" class="mt-1 w-full"><template x-for="p in periods" :key="p.id_period"><option :value="String(p.id_period)" x-text="p.nama_periode" :selected="String(p.id_period) === idPeriod"></option></template></select>
                        </label>
                    </div>

                    <fieldset>
                        <legend class="sr-only">{{ $G['step_type'] }}</legend>
                        <div class="grid grid-cols-3 gap-2 px-2 py-1" x-jelly="type" data-swell="0.05" data-barge="2">
                            @foreach (['Oral Presenter' => 'record_voice_over', 'Poster Presenter' => 'image', 'Listener' => 'hearing'] as $value => $icon)
                                <label class="asic-choice relative flex cursor-pointer flex-col items-center gap-1 rounded-xl border-2 px-1 py-3 text-center text-[13px] font-semibold leading-tight" :class="type === @js($value) ? 'is-on' : ''">
                                    <input type="radio" value="{{ $value }}" x-model="type" @change="$nextTick(() => syncSeminar())" class="sr-only"><span class="material-symbols-outlined text-[24px] text-primary" aria-hidden="true">{{ $icon }}</span>{{ $G['types'][$value]['title'] }}
                                </label>
                            @endforeach
                        </div>
                        <x-form.type-points model="type" />
                    </fieldset>

                    @foreach ($choices as [$model, $field, $label, $labels])
                        <fieldset>
                            <legend class="text-sm font-semibold">{{ $label }}</legend>
                            <div class="flex flex-wrap gap-2.5 px-2 py-2.5" x-jelly="{{ $model }}">
                                <template x-for="v in options(@js($field))" :key="v">
                                    <label class="asic-choice relative cursor-pointer rounded-2xl border-2 px-3.5 py-1.5 text-[13px] font-semibold" :class="{{ $model }} === v ? 'is-on' : ''">
                                        <input type="radio" class="sr-only" :value="v" x-model="{{ $model }}" @change="$nextTick(() => syncSeminar())"><span x-text="(@js($labels))[v] || v"></span>
                                    </label>
                                </template>
                            </div>
                            @if ($model === 'mode')<x-form.field-trip-choice mode="mode" />@endif
                            @if ($model === 'publication')<x-form.publication-note model="publication" />@endif
                        </fieldset>
                    @endforeach

                    <fieldset x-show="extras.length">
                        <legend class="text-sm font-semibold">{{ $G['extras'] }}</legend>
                        <template x-for="a in extras" :key="a.id_add_on">
                            <label class="mt-2 flex cursor-pointer items-start gap-2.5 text-sm">
                                <input type="checkbox" :value="String(a.id_add_on)" x-model="chosen" class="mt-0.5" data-addon-option>
                                <span class="flex-1">
                                    <span class="flex justify-between gap-3"><span x-text="a.nama_add_on"></span><span class="whitespace-nowrap font-semibold text-primary" x-text="'+ ' + money(price(a))"></span></span>
                                    <span x-show="a.deskripsi" x-text="a.deskripsi" class="block text-xs text-on-surface-variant"></span>
                                </span>
                            </label>
                        </template>
                    </fieldset>

                    <div class="flex items-baseline justify-between border-t border-surface-container-highest pt-3">
                        <span class="text-sm font-semibold">{{ $G['total'] }}</span>
                        <span class="text-xl font-bold text-primary" aria-live="polite" x-text="fee ? (isFree ? i18n.free : money(totalFee)) : i18n.no_fee" data-wizard-total></span>
                    </div>
                </div>
                {{ $err('seminar') }}
            </section>

            {{-- 4. Kata sandi --}}
            <section data-step="4" x-show="step === 4" style="display:none">
                <h1 class="{{ $h1 }}">{{ $W['steps'][3] }}</h1>
                <div class="mt-5 space-y-4">
                    <div>
                        <label for="reg-password" class="block text-sm font-semibold">{{ __('asic-auth.password_label') }}</label>
                        <span class="relative mt-1 block">
                            <input id="reg-password" data-no-eye name="password" type="password" :type="showPassword ? 'text' : 'password'" required autocomplete="new-password" class="w-full !pr-12" x-model="password">
                            <button type="button" @click="showPassword = !showPassword" :aria-pressed="showPassword" aria-label="{{ $W['show_password'] }}" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-on-surface-variant hover:text-primary"><span class="material-symbols-outlined text-[20px]" x-text="showPassword ? 'visibility_off' : 'visibility'">visibility</span></button>
                        </span>
                        <ul class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-xs">
                            @foreach ($W['rules'] as $key => $label)
                                <li class="inline-flex items-center gap-1 transition-colors duration-300" :class="rules.{{ $key }} ? 'text-primary' : 'text-on-surface-variant'"><span class="material-symbols-outlined text-[15px]" aria-hidden="true" x-text="rules.{{ $key }} ? 'check_circle' : 'radio_button_unchecked'">radio_button_unchecked</span>{{ $label }}</li>
                            @endforeach
                        </ul>
                        {{ $err('password') }}
                    </div>
                    <label class="block text-sm font-semibold">{{ $R['password_confirm'] }}
                        <span class="relative mt-1 block">
                            <input name="password_confirmation" data-no-eye type="password" :type="showPassword ? 'text' : 'password'" required autocomplete="new-password" class="w-full !pr-12">
                            <button type="button" @click="showPassword = !showPassword" :aria-pressed="showPassword" aria-label="{{ $W['show_password'] }}" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-on-surface-variant hover:text-primary"><span class="material-symbols-outlined text-[20px]" x-text="showPassword ? 'visibility_off' : 'visibility'">visibility</span></button>
                        </span>
                        {{ $err('password_confirmation') }}
                    </label>
                    <div>
                        <label class="flex items-start gap-2.5 text-[13px] leading-snug text-on-surface-variant">
                            <input name="agree_terms" type="checkbox" value="1" required class="mt-0.5">
                            <span>{!! __('asic-public.register_terms', [
                                'terms' => '<a href="'.e(route('public.terms')).'" target="_blank" rel="noopener" class="font-semibold text-primary underline">'.e(__('asic-public.nav.terms')).'</a>',
                                'privacy' => '<a href="'.e(route('public.privacy')).'" target="_blank" rel="noopener" class="font-semibold text-primary underline">'.e(__('asic-public.nav.privacy')).'</a>',
                                'ethics' => '<a href="'.e(route('public.ethics')).'" target="_blank" rel="noopener" class="font-semibold text-primary underline">'.e(__('asic-public.nav.ethics')).'</a>',
                            ]) !!}</span>
                        </label>
                        {{ $err('agree_terms') }}
                    </div>
                </div>
            </section>

            {{-- Kode verifikasi, atau "akun siap" bila email tidak perlu diverifikasi --}}
            <section data-step="5" x-show="step === 5" class="text-center" style="display:none">
                <div x-show="needsVerification">
                    <h1 class="{{ $h1 }}">{{ __('asic-auth.code.title') }}</h1>
                    <p class="mt-2 text-[16px] text-on-surface-variant">{{ __('asic-auth.code.sent_to') }} <strong class="break-all text-on-surface" x-text="email"></strong></p>
                    <div class="mt-7"><x-form.code-slots email="email" /></div>
                    <p class="mt-4 text-[15px] text-on-surface-variant">{{ __('asic-common.email_spam_short') }} <span x-show="withSeminar" x-text="i18n.done_seminar"></span></p>
                </div>
                <div x-show="!needsVerification">
                    <svg viewBox="0 0 72 72" class="asic-check mx-auto h-20 w-20" :class="step === 5 ? 'is-drawn' : ''" aria-hidden="true"><circle cx="36" cy="36" r="33"/><path d="M22 37.5 32 47l19-21"/></svg>
                    <h1 class="mt-5 {{ $h1 }}">{{ $W['done_ready'] }}</h1>
                    <p class="mt-3 text-sm text-on-surface-variant" x-show="withSeminar" x-text="type === 'Listener' ? (isFree ? i18n.after_listener_free : i18n.after_listener) : i18n.after_presenter"></p>
                    <a href="{{ route('auth.participant.login') }}" class="{{ $primaryBtn }} mt-6 w-full">{{ __('asic-auth.sign_in_btn') }}</a>
                </div>
            </section>
            </div>

            <p x-show="formError" x-text="formError" role="alert" class="mt-4 rounded-lg bg-error-container px-3 py-2 text-sm font-semibold text-on-error-container" style="display:none"></p>

            <div class="asic-reveal" :class="step <= total ? 'is-open' : ''"><div class="-mx-1 px-1"><div class="flex items-center pb-1 pt-6">
                <button type="button" @click="back()" aria-label="{{ $W['back'] }}" :disabled="step === 1" class="asic-back flex h-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border text-primary hover:border-primary" :class="step > 1 ? 'is-open' : ''"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span></button>
                <button type="submit" :disabled="busy || (step === 3 && loading)" :aria-busy="busy" class="{{ $primaryBtn }} flex-1"><span x-text="busy ? i18n.sending : (step < total ? i18n.next : (withSeminar ? i18n.finish_seminar : i18n.finish))">{{ $W['next'] }}</span><span x-show="!busy" class="material-symbols-outlined asic-arrow text-[20px]" aria-hidden="true">arrow_forward</span></button>
            </div></div></div>
        </form>
    </div>

    <div class="asic-reveal" :class="step <= total ? 'is-open' : ''"><div><p class="pt-5 text-center text-sm text-on-surface-variant">{{ $R['have_account'] }} <a href="{{ route('auth.participant.login') }}" class="font-bold text-primary hover:underline">{{ __('asic-auth.sign_in_btn') }}</a></p></div></div>
</div>
@endsection
