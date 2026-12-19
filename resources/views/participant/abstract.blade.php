@php($t = trans('asic-participant.portal.abstract'))
@extends('layouts.portal', ['role' => 'participant', 'roleName' => __('asic-participant.portal.abstract.title'), 'nav' => $participantNav])

@section('content')
<main class="mx-auto max-w-3xl space-y-6" x-data="{
    i18n: @js($t), registrations: [], registration: null, abstractSubmission: null,
    loading: true, submitting: false, loadError: '', fieldErrors: {}, editing: false,
    startEdit() {
        this.editing = true;
        this.$nextTick(() => { const f = this.$refs.absForm; f.judul_abstrak.value = this.abstractSubmission.judul_abstrak || ''; f.scope.value = this.abstractSubmission.scope || ''; f.metode_presentasi.value = this.abstractSubmission.metode_presentasi || 'Oral'; f.judul_abstrak.focus(); });
    },
    async init() { await this.load(); },
    async load() {
        this.loading = true;
        const response = await window.asicApi.get('/api/registrations');
        this.loading = false;
        if (!response.ok) { this.loadError = response.error || this.i18n.load_failed; return; }
        this.registrations = response.data?.data?.data || [];
        const requested = new URLSearchParams(window.location.search).get('id_registration');
        this.registration = this.registrations.find(row => String(row.id_registration) === String(requested)) || this.registrations[0] || null;
        this.abstractSubmission = this.registration?.abstract_submission || null;
        if (!this.registration) this.loadError = this.i18n.no_registration;
    },
    async submit(event) {
        this.fieldErrors = {};
        this.submitting = true;
        const response = await window.asicApi.upload('/api/registrations/' + this.registration.id_registration + '/abstract', new FormData(event.target));
        this.submitting = false;
        if (!response.ok) { this.fieldErrors = response.errors || {}; window.asicApi.showToast(response.error || this.i18n.submit_failed); return; }
        this.editing = false; event.target.reset();
        await this.load();
        window.asicApi.showToast(response.data?.message || this.i18n.submitted, 'success');
    }
}">
    <header>
        <h1 class="text-2xl font-bold text-on-surface">{{ $t['heading'] }}</h1>
        <p class="mt-1 text-sm text-on-surface-variant">{{ $t['subtitle'] }}</p>
    </header>
    <p x-show="loading" role="status" class="rounded-xl bg-surface-container-low p-4 text-sm">{{ $t['loading'] }}</p>
    <p x-show="loadError" x-text="loadError" role="alert" class="rounded-xl bg-error-container p-4 text-sm text-on-error-container"></p>
    <section x-show="registration" class="space-y-4 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5">
        <template x-if="abstractSubmission">
            <div class="space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <p class="min-w-0 flex-1 text-[22px] font-bold leading-snug" x-text="abstractSubmission.judul_abstrak"></p>
                    <span class="rounded-full px-4 py-1.5 text-[16px] font-bold" :class="{ 'Diterima': 'bg-[#E6F4EA] text-primary', 'Ditolak': 'bg-error-container text-on-error-container' }[abstractSubmission.status_abstrak] || 'bg-[#E8F0FE] text-[#1a4fa0]'" x-text="asicStatus(abstractSubmission.status_abstrak)"></span>
                </div>
                <dl class="flex flex-wrap gap-x-10 gap-y-3 border-t border-surface-container-highest pt-4">
                    <div><dt class="text-[15px] text-on-surface-variant">{{ $t['field_scope'] }}</dt><dd class="text-[18px] font-bold" x-text="(@js(config('abstract-scopes', [])))[abstractSubmission.scope] || abstractSubmission.scope || '-'"></dd></div>
                    <div><dt class="text-[15px] text-on-surface-variant">{{ $t['field_method'] }}</dt><dd class="text-[18px] font-bold" x-text="abstractSubmission.metode_presentasi || '-'"></dd></div>
                    <div><dt class="text-[15px] text-on-surface-variant">{{ $t['payment'] }}</dt><dd class="text-[18px] font-bold" x-text="asicStatus(registration?.invoice?.status_pembayaran) || @js(__('asic-participant.flow.invoice_after_acceptance'))"></dd></div>
                </dl>
                <template x-if="abstractSubmission.status_abstrak !== 'Diajukan' && abstractSubmission.latest_review?.catatan_review">
                    <div class="rounded-lg border border-surface-container-highest bg-surface-container-lowest p-3 text-sm"><p class="font-semibold">{{ $t['review_note'] }}</p><p class="mt-1 whitespace-pre-line" x-text="abstractSubmission.latest_review.catatan_review"></p></div>
                </template>
                <div class="flex flex-wrap gap-2">
                    <a :href="'/api/registrations/' + registration.id_registration + '/abstract/download'" class="inline-flex rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white">{{ $t['download'] }}</a>
                    <button type="button" x-show="abstractSubmission.status_abstrak === 'Diajukan' && !editing" @click="startEdit()" class="inline-flex rounded-lg border border-primary px-4 py-2 text-sm font-semibold text-primary">{{ $t['replace'] }}</button>
                </div>
                <p x-show="abstractSubmission.status_abstrak === 'Diajukan'" class="text-xs text-on-surface-variant">{{ $t['replace_hint'] }}</p>
            </div>
        </template>
        <div x-show="!abstractSubmission" class="rounded-xl bg-[#FEF6D8] p-4 text-[17px] font-bold text-[#5c4600]">{{ __('asic-participant.flow.abstract_payment_note') }}</div>
        <p x-show="!abstractSubmission || editing"><a href="{{ route('public.downloads') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 font-bold text-primary underline underline-offset-4"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">download</span>{{ __('asic-documents.public.title') }}</a></p>
        <form x-show="!abstractSubmission || editing" x-ref="absForm" class="space-y-4" @submit.prevent="submit($event)">
            <h2 x-show="editing" class="font-bold">{{ $t['replace'] }}</h2>
            <label class="block text-sm font-semibold">{{ $t['field_title'] }}
                <input name="judul_abstrak" required maxlength="255" class="mt-1 block w-full rounded-xl border-surface-container-highest">
            </label>
            <p x-show="fieldErrors.judul_abstrak" x-text="fieldErrors.judul_abstrak?.[0]" class="text-sm text-error"></p>
            <label class="block text-sm font-semibold">{{ $t['field_scope'] }}
                <select name="scope" required class="mt-1 block w-full rounded-xl border-surface-container-highest">
                    <option value="">{{ $t['choose_scope'] }}</option>@foreach(config('abstract-scopes', []) as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                </select>
            </label>
            <p x-show="fieldErrors.scope" x-text="fieldErrors.scope?.[0]" class="text-sm text-error"></p>
            <label class="block text-sm font-semibold">{{ $t['field_method'] }}
                <select name="metode_presentasi" required class="mt-1 block w-full rounded-xl border-surface-container-highest"><option value="Oral">Oral</option><option value="Poster">Poster</option></select>
            </label>
            <p x-show="fieldErrors.metode_presentasi" x-text="fieldErrors.metode_presentasi?.[0]" class="text-sm text-error"></p>
            <label class="block text-sm font-semibold">{{ $t['field_file'] }}
                <input type="file" name="file_abstrak" required accept=".pdf,.doc,.docx" class="mt-1 block w-full rounded-xl border-surface-container-highest text-sm">
            </label>
            <p x-show="fieldErrors.file_abstrak" x-text="fieldErrors.file_abstrak?.[0]" class="text-sm text-error"></p>
            <div class="flex flex-wrap gap-2">
                <button type="submit" :disabled="submitting" class="rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50" x-text="submitting ? i18n.submitting : i18n.submit"></button>
                <button type="button" x-show="editing" @click="editing = false; fieldErrors = {}" class="rounded-xl border border-surface-container-highest px-5 py-2.5 text-sm font-semibold">{{ $t['cancel_edit'] }}</button>
            </div>
        </form>
    </section>
</main>
@endsection
