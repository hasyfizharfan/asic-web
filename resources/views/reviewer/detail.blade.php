{{-- Penilaian abstrak: Terima, Minta revisi (sampai masa pendaftaran habis), atau Tolak. --}}
@php($abstractId = (int) ($id ?? 0))
@php($f = trans('asic-reviewer.form'))
@extends('layouts.portal', ['role' => 'reviewer', 'title' => $f['title'].' — ASIC 2027'])

@section('content')
<div class="space-y-5" x-data="{
    i18n: @js($f), scopes: @js(config('abstract-scopes', [])),
    decision: '', comments: '', abstractData: null, loading: true, loadError: '', confirming: false, submitting: false,
    errorMessage: '', fieldErrors: {}, warnings: [],
    get open() { return Boolean(this.abstractData?.awaits_decision); },
    get needsNote() { return ['Revisi', 'Ditolak'].includes(this.decision); },
    async init() { await this.loadDetail(); },
    async loadDetail() {
        this.loading = true;
        const response = await window.asicApi.get('/api/tim-abstrak/submissions/{{ $abstractId }}');
        this.loading = false;
        if (!response.ok) { this.loadError = response.error || this.i18n.load_failed; return; }
        this.abstractData = response.data?.data;
        this.decision = ''; this.comments = '';
    },
    ask() {
        this.errorMessage = ''; this.fieldErrors = {};
        if (!this.decision) { this.errorMessage = this.i18n.choose; return; }
        if (this.needsNote && this.comments.trim().length < 15) { this.errorMessage = this.i18n.note_required; return; }
        this.confirming = true;
    },
    async submit() {
        this.submitting = true;
        const res = await window.asicApi.post('/api/tim-abstrak/submissions/{{ $abstractId }}/review', { hasil_review: this.decision, catatan_review: this.comments });
        this.submitting = false; this.confirming = false;
        if (!res.ok) { this.fieldErrors = res.errors || {}; this.errorMessage = res.error || this.i18n.failed; if (res.status === 409) await this.loadDetail(); return; }
        this.warnings = res.data?.data?.warnings || [];
        window.asicApi.showToast(this.i18n.saved, 'success');
        await this.loadDetail();
    }
}">
    <a href="{{ route('portal.reviewer.queue') }}" class="inline-flex items-center gap-1.5 text-[15px] font-bold text-primary hover:underline"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>{{ $f['back'] }}</a>
    <p x-show="loading" role="status">{{ $f['loading'] }}</p>
    <p x-show="loadError" x-text="loadError" role="alert" class="rounded-xl bg-error-container p-4 text-on-error-container"></p>

    <div x-show="abstractData" class="grid items-start gap-5 lg:grid-cols-[1.2fr_1fr]">
        <section class="space-y-5 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6">
            <div>
                <span class="inline-block rounded-xl px-3 py-1 text-[15px] font-bold" :class="{ 'Diterima': 'bg-[#E2ECE5] text-primary', 'Ditolak': 'bg-error-container text-on-error-container' }[abstractData?.status_abstrak] || 'bg-[#FEF6D8] text-[#7a5d00]'" x-text="asicStatus(abstractData?.status_abstrak)"></span>
                <h1 class="mt-3 text-2xl font-bold leading-tight" x-text="abstractData?.judul_abstrak"></h1>
                <p class="mt-2 text-on-surface-variant" x-text="[scopes[abstractData?.scope] || abstractData?.scope, abstractData?.metode_presentasi, asicDate(abstractData?.tanggal_submit)].filter(Boolean).join(' · ')"></p>
                <p x-show="abstractData?.kata_kunci" class="mt-2"><b>{{ $f['keywords'] }}:</b> <span x-text="abstractData?.kata_kunci"></span></p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="window.asicPreview('/api/tim-abstrak/submissions/{{ $abstractId }}/file', abstractData.judul_abstrak, abstractData.file_ext)" class="inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-5 font-bold text-white hover:bg-primary-container"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>{{ $f['read'] }}</button>
                <a href="/api/tim-abstrak/submissions/{{ $abstractId }}/file" class="inline-flex h-11 items-center gap-2 rounded-xl border border-primary px-5 font-bold text-primary hover:bg-[#E2ECE5]"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">download</span>{{ __('asic-common.download') }}</a>
            </div>
            <div x-show="abstractData?.reviews?.length" class="border-t border-surface-container-high pt-4">
                <h2 class="text-lg font-bold">{{ $f['history'] }}</h2>
                <ul class="mt-2 space-y-3"><template x-for="review in [...(abstractData?.reviews || [])].reverse()" :key="review.id_review"><li><p><b x-text="asicStatus(review.hasil_review)"></b> <span class="text-[15px] text-on-surface-variant" x-text="asicDateTime(review.tanggal_review)"></span></p><p x-show="review.catatan_review" class="whitespace-pre-line text-[16px]" x-text="review.catatan_review"></p></li></template></ul>
            </div>
            <template x-for="(warning, index) in warnings" :key="index"><p class="rounded-xl bg-[#FEF6D8] p-3 text-[15px] font-bold text-[#5c4600]" x-text="warning"></p></template>
        </section>

        <section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6 lg:sticky lg:top-20">
            <h2 class="text-xl font-bold">{{ $f['title'] }}</h2>
            <p x-show="!open && abstractData?.status_abstrak === 'Revisi'" class="mt-4 rounded-xl bg-[#FEF6D8] p-4 font-bold text-[#5c4600]" x-text="i18n.waiting_revision.replace(':date', asicDate(abstractData?.batas_revisi))"></p>
            <p x-show="!open && abstractData?.status_abstrak !== 'Revisi'" class="mt-4 flex items-center gap-2 rounded-xl bg-surface-container-low p-4 font-bold"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">lock</span>{{ $f['locked'] }}</p>
            <form x-show="open" @submit.prevent="ask()" class="mt-4 space-y-4">
                <p x-show="abstractData?.status_abstrak === 'Revisi'" class="rounded-xl bg-[#FEF6D8] p-3 text-[15px] font-bold text-[#5c4600]">{{ $f['revision_over'] }}</p>
                <fieldset class="grid gap-2">
                    <legend class="sr-only">{{ $f['title'] }}</legend>
                    @foreach(['Diterima' => ['check_circle', 'accept'], 'Revisi' => ['edit_note', 'revise'], 'Ditolak' => ['cancel', 'reject']] as $value => [$icon, $key])
                        <label class="asic-choice flex cursor-pointer items-center gap-3 border-2 px-4 py-3" :class="decision === '{{ $value }}' ? 'is-on' : ''" @if($value === 'Revisi') x-show="abstractData?.can_request_revision" @endif>
                            <input type="radio" name="decision" value="{{ $value }}" x-model="decision" class="sr-only">
                            <span class="material-symbols-outlined text-[24px] text-primary" aria-hidden="true">{{ $icon }}</span>
                            <span><b class="block leading-tight">{{ $f[$key] }}</b><span class="text-[14px]" @if($value === 'Revisi') x-text="i18n.revise_hint.replace(':date', asicDate(abstractData?.revision_deadline))" @endif>{{ $f[$key.'_hint'] }}</span></span>
                        </label>
                    @endforeach
                </fieldset>
                <label class="block font-bold"><span x-text="needsNote ? i18n.note_must : i18n.note"></span><textarea x-model="comments" rows="5" maxlength="2000" class="mt-1 w-full"></textarea></label>
                <p x-show="fieldErrors.catatan_review" x-text="fieldErrors.catatan_review?.[0]" class="text-sm text-error"></p>
                <p x-show="errorMessage" x-text="errorMessage" role="alert" class="rounded-xl bg-error-container p-3 text-[15px] font-bold text-on-error-container"></p>
                <button type="submit" class="h-11 w-full rounded-xl bg-primary font-bold text-white hover:bg-primary-container">{{ $f['send'] }}</button>
            </form>
        </section>
    </div>

    <div x-show="confirming" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-black/50 p-4" role="dialog" aria-modal="true" @click.self="confirming = false" @keydown.escape.window="confirming = false">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <h2 class="text-xl font-bold" x-text="{ Diterima: i18n.accept, Revisi: i18n.revise, Ditolak: i18n.reject }[decision] + '?'"></h2>
            <p class="mt-2" x-text="{ Diterima: i18n.confirm_accept, Revisi: i18n.confirm_revise, Ditolak: i18n.confirm_reject }[decision]"></p>
            <div class="mt-5 flex justify-end gap-2"><button type="button" @click="confirming = false" class="h-11 rounded-xl border border-surface-container-highest px-5 font-bold">{{ $f['cancel'] }}</button><button type="button" @click="submit()" :disabled="submitting" class="h-11 rounded-xl bg-primary px-5 font-bold text-white disabled:opacity-50" x-text="submitting ? i18n.sending : i18n.yes"></button></div>
        </div>
    </div>
</div>
@endsection
