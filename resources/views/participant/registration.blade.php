@extends('layouts.portal', ['role' => 'participant', 'roleName' => __('asic-participant.portal.reg.title')])

@php
    $t = trans('asic-participant.portal.reg');
    $currency = \App\Support\Currency::forParticipant($participant ?? null);
    $startType = request()->query('type') === 'listener' ? 'Listener' : 'Oral Presenter';
@endphp

@section('content')
@if($active = $registrations->where('registration_status', 'Terdaftar')->sortBy(fn ($r) => $r->id_parent ? 1 : 0)->first())
    <main class="mx-auto max-w-3xl space-y-5">
        <h1 class="font-bold">{{ $t['title'] }}</h1>
        <section data-tour="reg-summary" class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6">
            <p class="flex items-center gap-2.5 text-xl font-bold text-primary"><span class="material-symbols-outlined text-[28px]" aria-hidden="true">check_circle</span>{{ $t['done_title'] }}</p>
            <dl class="mt-5 grid gap-x-8 gap-y-4 sm:grid-cols-2">
                @foreach([[$t['event'], $active->event?->nama_event], [$t['period'], $active->registrationPeriod?->nama_periode], [$t['step_type'], $t['types'][$active->participation_type]['title'] ?? $active->participation_type], [$t['category'], $t['categories'][$active->registration_type] ?? $active->registration_type], [$t['mode'], $t['modes'][$active->attendance_mode] ?? $active->attendance_mode], [$t['publication'], $t['publications'][$active->publication_option] ?? $active->publication_option], [$t['trip']['title'], $active->field_trip === null ? null : ($active->field_trip ? $t['trip']['join'] : $t['trip']['skip'])]] as [$label, $value])
                    <div><dt class="text-[15px] text-on-surface-variant">{{ $label }}</dt><dd class="text-lg font-bold">{{ $value ?: '-' }}</dd></div>
                @endforeach
            </dl>
            <p class="mt-6 flex items-center gap-2 border-t border-surface-container-high pt-4 text-[15px] text-on-surface-variant"><span class="material-symbols-outlined text-[19px]" aria-hidden="true">lock</span>{{ $t['done_locked'] }}@php($mail = config('asic.contact_email') ?: 'asic@agr.unand.ac.id') <a href="mailto:{{ $mail }}" class="font-bold text-primary underline">{{ $mail }}</a></p>
        </section>
        @if($paperBlock === null)
            <section data-tour="paper-add" class="flex flex-wrap items-center justify-between gap-5 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6">
                <div class="min-w-0 max-w-md flex-1 basis-72"><h2 class="text-xl font-bold">{{ __('asic-papers.add_title') }}</h2><p class="mt-1 text-[16px] text-on-surface-variant">{{ __('asic-papers.add_body', ['max' => \App\Services\PaperFamily::MAX_PAPERS]) }}</p></div>
                <a href="{{ route('portal.participant.abstract', ['baru' => 1]) }}" class="inline-flex h-12 items-center gap-2 rounded-xl border border-primary px-6 font-bold text-primary hover:bg-[#E2ECE5]"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>{{ __('asic-papers.add_cta') }}</a>
            </section>
        @endif
    </main>
@else
<div class="mx-auto max-w-4xl space-y-6" x-data="{
    i18n: @js($t),
    participationType: @js($startType),
    currency: @js($currency),
    category: '', attendanceMode: '', publicationOption: '',
    events: [], fees: [], addOns: [], chosenAddOns: [], fieldTrip: false, loading: true, loadError: '', fieldErrors: {},
    idEvent: '', idPeriod: '', submitting: false,
    order: { type: ['Student', 'Regular', 'Committee'], mode: ['Luring', 'Daring'], pub: ['Jurnal', 'Prosiding', 'Tidak'] },
    async init() {
        try {
            const [events, fees, addOns] = await Promise.all([window.asicApi.get('/api/public/events'), window.asicApi.get('/api/public/registration-fees'), window.asicApi.get('/api/public/add-ons')]);
            if (!events.ok || !fees.ok) throw new Error(events.error || fees.error || this.i18n.load_failed);
            const eventData = events.data?.data, feeData = fees.data?.data;
            this.events = Array.isArray(eventData) ? eventData : (eventData?.data || []);
            const allFees = Array.isArray(feeData) ? feeData : (feeData?.data || []);
            this.fees = allFees.filter(f => (f.mata_uang || 'IDR') === this.currency);
            this.addOns = addOns.ok ? (addOns.data?.data || []) : [];
            this.idEvent = String(this.fees[0]?.id_event || '');
            this.syncPeriod();
            if (!this.fees.length) this.loadError = @js(__('asic-participant.flow.no_fee_currency')).replace(':currency', this.currency);
        } catch (error) { this.loadError = error.message || this.i18n.load_failed; }
        finally { this.loading = false; }
    },
    get eventOptions() { return this.events.filter(e => this.fees.some(f => String(f.id_event) === String(e.id_event))); },
    get periodFees() { return window.asicFeesFor(this.fees.filter(f => String(f.id_event) === this.idEvent && String(f.id_period) === this.idPeriod), this.participationType); },
    get periods() { return [...new Map(this.fees.filter(f => String(f.id_event) === this.idEvent).map(f => [String(f.id_period), f.period])).values()].filter(Boolean); },
    options(field, key) { const values = new Set(this.periodFees.map(f => f[field])); return this.order[key].filter(v => values.has(v)); },
    pick(field, key, current, fallback = '') { const list = this.options(field, key); return list.includes(current) ? current : (list.includes(fallback) ? fallback : (list[0] || '')); },
    syncPeriod() { this.idPeriod = String(this.periods[0]?.id_period || ''); this.syncOptions(); },
    syncOptions() {
        this.category = this.pick('registration_type', 'type', this.category || 'Regular');
        this.attendanceMode = this.pick('attendance_mode', 'mode', this.attendanceMode || 'Luring');
        this.publicationOption = this.pick('tujuan_publikasi', 'pub', this.publicationOption, 'Tidak');
    },
    get selectedFee() { return this.periodFees.find(f => f.registration_type === this.category && f.attendance_mode === this.attendanceMode && f.tujuan_publikasi === this.publicationOption); },
    money(v) { return window.asicMoney(v, this.currency); },
    addOnPrice(a) { const v = Number(this.currency === 'USD' ? a.harga_usd : a.harga); return v > 0 ? v : null; },
    get eventAddOns() { return this.addOns.filter(a => String(a.id_event) === this.idEvent && this.addOnPrice(a) !== null && (!a.is_field_trip || this.attendanceMode === 'Luring')); },
    get trips() { return this.addOns.filter(a => a.is_field_trip && String(a.id_event) === this.idEvent && this.addOnPrice(a) !== null); },
    get extras() { return this.eventAddOns.filter(a => !a.is_field_trip); },
    hasAddOn(id) { return this.chosenAddOns.includes(String(id)); },
    setAddOn(id, on) { this.chosenAddOns = this.chosenAddOns.filter(c => c !== String(id)).concat(on ? [String(id)] : []); },
    setTrip(on) { this.fieldTrip = on; this.trips.forEach((a, i) => this.setAddOn(a.id_add_on, on && i === 0)); },
    addOnLabel(a) { return this.money(this.addOnPrice(a)); },
    get addOnTotal() { return this.eventAddOns.filter(a => this.chosenAddOns.includes(String(a.id_add_on))).reduce((s, a) => s + this.addOnPrice(a), 0); },
    async handleSubmit() {
        this.fieldErrors = {}; this.submitting = true;
        const res = await window.asicApi.post('/api/registrations', {
            id_event: Number(this.idEvent), id_period: Number(this.idPeriod), registration_type: this.category,
            attendance_mode: this.attendanceMode, participation_type: this.participationType, publication_option: this.publicationOption, field_trip: this.attendanceMode === 'Luring' ? this.fieldTrip : null,
            add_ons: this.eventAddOns.filter(a => this.chosenAddOns.includes(String(a.id_add_on))).map(a => ({ id_add_on: a.id_add_on, jumlah: 1 }))
        });
        this.submitting = false;
        if (!res.ok || res.status !== 201) { this.fieldErrors = res.errors || {}; window.asicApi.showToast(res.error || this.i18n.submit_failed); return; }
        const id = res.data?.data?.id_registration;
        const target = this.participationType === 'Listener' ? @js(route('portal.participant.payment.checkout')) : @js(route('portal.participant.abstract'));
        if (id) window.location.assign(target + '?id_registration=' + encodeURIComponent(id));
        else window.asicApi.showToast(this.i18n.saved_no_invoice);
    }
}">
    <header>
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-primary">{{ $t['eyebrow'] }}</p>
        <h1 class="mt-1 text-[27px] font-bold leading-tight sm:text-[34px]">{{ $t['title'] }}</h1>
        <p class="mt-1 text-[15px] text-on-surface-variant">{{ $t['subtitle'] }}</p>
    </header>

    {{-- Data pribadi diambil dari profil --}}
    <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5">
        <div class="flex items-center gap-4">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#E2ECE5] text-primary"><span class="material-symbols-outlined">badge</span></span>
            <div>
                <p class="font-bold">{{ $participant?->full_name ?: auth()->user()->email }}</p>
                <p class="text-sm text-on-surface-variant">{{ collect([$participant?->institution, $participant?->country, auth()->user()->email])->filter()->implode(' · ') }}</p>
                <p class="mt-1 text-sm"><span class="rounded-2xl bg-[#FEF6D8] px-2 py-0.5 font-semibold text-[#7a5d00]">{{ str_replace(':currency', $currency, $t['currency_note']) }}</span></p>
            </div>
        </div>
        <a href="{{ route('portal.participant.profile') }}" class="inline-flex min-h-10 items-center gap-2 rounded-2xl border border-surface-container-highest px-4 py-2 text-sm font-semibold text-primary hover:border-primary"><span class="material-symbols-outlined text-[18px]">edit</span>{{ $t['edit_profile'] }}</a>
    </section>

    <p x-show="loading" role="status" class="rounded-xl bg-surface-container-low p-4 text-sm">{{ $t['loading'] }}</p>
    <p x-show="loadError" x-text="loadError" role="alert" class="rounded-xl bg-error-container p-4 text-sm text-on-error-container" style="display: none;"></p>

    <form x-show="!loading && !loadError" @submit.prevent="handleSubmit()" class="space-y-6" style="display: none;">
        {{-- 1. Event & periode --}}
        <section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5 sm:p-6">
            <h2 class="flex items-center gap-2 text-lg font-bold"><span class="flex h-7 w-7 items-center justify-center rounded-2xl bg-primary text-sm text-white">1</span>{{ $t['step_event'] }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-semibold">{{ $t['event'] }}
                    <select x-model="idEvent" @change="syncPeriod(); chosenAddOns = []" class="mt-1.5 w-full">
                        <template x-for="event in eventOptions" :key="event.id_event"><option :value="String(event.id_event)" x-text="event.nama_event"></option></template>
                    </select>
                    <span x-show="fieldErrors.id_event" x-text="fieldErrors.id_event?.[0]" class="mt-1 block text-sm font-normal text-error"></span>
                </label>
                <label class="block text-sm font-semibold">{{ $t['period'] }}
                    <select x-model="idPeriod" @change="syncOptions()" class="mt-1.5 w-full">
                        <template x-for="period in periods" :key="period.id_period"><option :value="String(period.id_period)" x-text="period.nama_periode"></option></template>
                    </select>
                    <span x-show="fieldErrors.id_period" x-text="fieldErrors.id_period?.[0]" class="mt-1 block text-sm font-normal text-error"></span>
                </label>
            </div>
        </section>

        {{-- 2. Jenis partisipasi --}}
        <fieldset data-tour="reg-type" class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5 sm:p-6">
            <legend class="sr-only">{{ $t['step_type'] }}</legend>
            <h2 class="flex items-center gap-2 text-lg font-bold" aria-hidden="true"><span class="flex h-7 w-7 items-center justify-center rounded-2xl bg-primary text-sm text-white">2</span>{{ $t['step_type'] }}</h2>
            <div class="mt-4 grid gap-3 px-2 sm:grid-cols-3" x-jelly="participationType" data-swell="0.04" data-barge="2">
                @foreach(['Oral Presenter' => 'record_voice_over', 'Poster Presenter' => 'image', 'Listener' => 'hearing'] as $value => $icon)
                    <label class="asic-choice relative flex cursor-pointer gap-3 border-2 p-4" :class="participationType === @js($value) ? 'is-on' : ''">
                        <input type="radio" name="participation_type" value="{{ $value }}" x-model="participationType" @change="$nextTick(() => syncOptions())" class="sr-only">
                        <span>
                            <span class="flex items-center gap-1.5 font-bold"><span class="material-symbols-outlined text-[20px] text-primary">{{ $icon }}</span>{{ $t['types'][$value]['title'] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            <x-form.type-points model="participationType" />
            <span x-show="fieldErrors.participation_type" x-text="fieldErrors.participation_type?.[0]" class="mt-2 block text-sm text-error"></span>
        </fieldset>

        {{-- 3. Kategori, kehadiran, publikasi --}}
        <section data-tour="reg-options" class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5 sm:p-6">
            <h2 class="flex items-center gap-2 text-lg font-bold"><span class="flex h-7 w-7 items-center justify-center rounded-2xl bg-primary text-sm text-white">3</span>{{ $t['step_options'] }}</h2>
            @foreach([['category', 'registration_type', 'type', $t['category'], $t['categories']], ['attendanceMode', 'attendance_mode', 'mode', $t['mode'], $t['modes']], ['publicationOption', 'tujuan_publikasi', 'pub', $t['publication'], $t['publications']]] as [$model, $field, $key, $label, $labels])
                <fieldset class="mt-5">
                    <legend class="text-sm font-semibold">{{ $label }}</legend>
                    <div class="flex flex-wrap gap-3 px-3 py-2.5" x-jelly="{{ $model }}">
                        <template x-for="value in options(@js($field), @js($key))" :key="value">
                            <label class="asic-choice relative cursor-pointer border-2 px-4 py-2.5 text-sm font-semibold" :class="{{ $model }} === value ? 'is-on' : ''">
                                <input type="radio" class="sr-only" :value="value" x-model="{{ $model }}">
                                <span x-text="(@js($labels))[value] || value"></span>
                            </label>
                        </template>
                    </div>
                    <span x-show="fieldErrors.{{ $field === 'tujuan_publikasi' ? 'publication_option' : $field }}" x-text="fieldErrors.{{ $field === 'tujuan_publikasi' ? 'publication_option' : $field }}?.[0]" class="mt-1 block text-sm text-error"></span>
                    @if($model === 'attendanceMode')<div class="max-w-lg"><x-form.field-trip-choice mode="attendanceMode" /></div>@endif
                    @if($model === 'publicationOption')<div class="max-w-lg"><x-form.publication-note model="publicationOption" /></div>@endif
                </fieldset>
            @endforeach
            <span x-show="fieldErrors.add_ons" x-text="fieldErrors.add_ons?.[0]" class="mt-2 block text-sm text-error"></span>
        </section>

        {{-- 4. Layanan tambahan, mis. Field Trip (permintaan panitia Des 2026) --}}
        <section x-show="extras.length" class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5 sm:p-6" style="display: none;">
            <h2 class="flex items-center gap-2 text-lg font-bold"><span class="flex h-7 w-7 items-center justify-center rounded-2xl bg-primary text-sm text-white">4</span>{{ $t['extras'] }}</h2>
            <p class="mt-1 text-sm text-on-surface-variant">{{ $t['addons_hint'] }}</p>
            <div class="mt-4 grid gap-3">
                <template x-for="addOn in extras" :key="addOn.id_add_on">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 p-4 transition" :class="chosenAddOns.includes(String(addOn.id_add_on)) ? 'border-primary bg-[#E2ECE5]' : 'border-surface-container-highest hover:border-[#9aaa9e]'">
                        <input type="checkbox" :value="String(addOn.id_add_on)" x-model="chosenAddOns" class="mt-1" data-addon-option>
                        <span class="flex-1">
                            <span class="flex flex-wrap items-baseline justify-between gap-2"><span class="font-bold" x-text="addOn.nama_add_on"></span><span class="font-mono font-bold text-primary" x-text="'+ ' + money(addOnPrice(addOn))"></span></span>
                            <span x-show="addOn.deskripsi" class="mt-1 block text-sm text-on-surface-variant" x-text="addOn.deskripsi"></span>
                        </span>
                    </label>
                </template>
            </div>
        </section>

        {{-- Ringkasan --}}
        <section data-tour="reg-submit" class="sticky bottom-4 z-10 flex flex-col gap-4 rounded-2xl border border-primary/30 bg-surface-container-lowest p-5 shadow-lg sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-on-surface-variant">{{ $t['total'] }}</p>
                <p class="font-mono text-2xl font-bold text-primary" x-text="!selectedFee ? i18n.fee_unavailable : (Number(selectedFee.final_amount) + addOnTotal > 0 ? money(Number(selectedFee.final_amount) + addOnTotal) : i18n.free)"></p>
                <p class="text-sm text-on-surface-variant" x-text="participationType === 'Listener' ? i18n.next_listener : i18n.next_presenter"></p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('portal.participant.dashboard') }}" class="inline-flex min-h-11 items-center rounded-2xl border border-surface-container-highest px-5 text-sm font-semibold hover:border-primary">{{ $t['cancel'] }}</a>
                <button type="submit" :disabled="submitting || !selectedFee" class="inline-flex min-h-11 items-center gap-2 rounded-2xl bg-primary px-6 text-sm font-bold text-white hover:bg-primary-container">
                    <span x-text="submitting ? i18n.submitting : i18n.submit"></span><span class="material-symbols-outlined asic-arrow text-[18px]">arrow_forward</span>
                </button>
            </div>
        </section>
    </form>
</div>
@endif
@endsection
