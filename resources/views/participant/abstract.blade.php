@php($t = trans('asic-participant.portal.abstract'))
@extends('layouts.portal', ['role' => 'participant', 'roleName' => __('asic-participant.portal.abstract.title'), 'nav' => $participantNav])

@section('content')
<main class="mx-auto {{ $sent ? 'max-w-5xl' : 'max-w-3xl' }} space-y-6" x-data="{
    i18n: @js($t), registrations: [], registration: null, abstractSubmission: null,
    loading: true, submitting: false, loadError: '', fieldErrors: {}, editing: false, adding: @js($adding), sent: @js($sent), quotes: @js($quotes), publication: '',
    get revising() { return this.abstractSubmission?.status_abstrak === 'Revisi' && (!this.abstractSubmission.batas_revisi || new Date(String(this.abstractSubmission.batas_revisi).slice(0, 10) + 'T23:59:59+07:00') > new Date()); },
    get canReplace() { return this.abstractSubmission?.status_abstrak === 'Diajukan' || this.revising; },
    startEdit() {
        this.editing = true;
        this.$nextTick(() => { const f = this.$refs.absForm; f.judul_abstrak.value = this.abstractSubmission.judul_abstrak || ''; f.scope.value = this.abstractSubmission.scope || ''; f.kata_kunci.value = this.abstractSubmission.kata_kunci || ''; f.metode_presentasi.value = this.registration.attendance_mode === 'Daring' ? 'Oral' : (this.abstractSubmission.metode_presentasi || 'Oral'); f.judul_abstrak.focus(); });
    },
    async init() {
        if (this.sent) { const url = new URL(location.href); url.searchParams.delete('terkirim'); history.replaceState(null, '', url); }
        await this.load();
    },
    async load() {
        this.loading = true;
        const response = await window.asicApi.get('/api/registrations');
        this.loading = false;
        if (!response.ok) { this.loadError = response.error || this.i18n.load_failed; return; }
        this.registrations = response.data?.data?.data || [];
        const requested = @js((string) ($registration?->id_registration ?? ''));
        // Kirim abstrak lain: formulir kosong, dikirim sebagai registrasi baru di bawah registrasi utama.
        this.registration = this.registrations.find(row => String(row.id_registration) === String(requested)) || this.registrations[0] || null;
        this.abstractSubmission = this.adding ? null : this.registration?.abstract_submission || null;
        if (!this.registration) this.loadError = this.i18n.no_registration;
        // Pilihan awal mengikuti jenis peserta yang didaftarkan.
        else if (!this.abstractSubmission && this.registration.participation_type === 'Poster Presenter' && this.registration.attendance_mode === 'Luring') this.$nextTick(() => { this.$refs.absForm.metode_presentasi.value = 'Poster'; });
    },
    async submit(event) {
        this.fieldErrors = {};
        this.submitting = true;
        const response = await window.asicApi.upload('/api/registrations/' + this.registration.id_registration + (this.adding ? '/papers' : '/abstract'), new FormData(event.target));
        this.submitting = false;
        if (!response.ok) { this.fieldErrors = response.errors || {}; window.asicApi.showToast(response.error || this.i18n.submit_failed); return; }
        // Kiriman baru (bukan ganti berkas): muat ulang supaya sisa jatah dan harga abstrak berikutnya ikut terbaru.
        if (this.adding || !this.abstractSubmission) { window.location.assign(@js(route('portal.participant.abstract')) + '?id_registration=' + (this.adding ? response.data.data.id_registration : this.registration.id_registration) + '&terkirim=1'); return; }
        this.editing = false; event.target.reset();
        await this.load();
        window.asicApi.showToast(response.data?.message || this.i18n.submitted, 'success');
    }
}">
    @includeWhen($sent, 'participant._abstract-sent')
    <header @if($sent) x-show="!sent" style="display: none;" @endif>
        @if($adding)<a href="{{ route('portal.participant.abstract', ['id_registration' => $registration->id_registration]) }}" class="mb-2 inline-flex items-center gap-1.5 text-[16px] font-bold text-primary hover:underline"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>{{ __('asic-papers.back') }}</a>@endif
        <h1 class="text-2xl font-bold text-on-surface">{{ $adding ? __('asic-papers.form_title') : $t['heading'] }}</h1>
        @if($adding)<p class="mt-2 text-[17px] text-on-surface-variant">{{ __('asic-papers.form_lead') }}</p>@endif
    </header>
    @unless($adding)@include('participant._papers', ['route' => 'portal.participant.abstract'])@endunless
    <p x-show="loading" role="status" class="rounded-xl bg-surface-container-low p-4 text-sm">{{ $t['loading'] }}</p>
    <p x-show="loadError" x-text="loadError" role="alert" class="rounded-xl bg-error-container p-4 text-sm text-on-error-container"></p>
    <section x-show="registration" class="space-y-4 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5">
        <template x-if="abstractSubmission">
            <div data-tour="abs-status" class="space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <p class="min-w-0 flex-1 text-[22px] font-bold leading-snug" x-text="abstractSubmission.judul_abstrak"></p>
                    <span class="rounded-2xl px-4 py-1.5 text-[16px] font-bold" :class="{ 'Diterima': 'bg-[#15803D] text-white', 'Ditolak': 'bg-error-container text-on-error-container' }[abstractSubmission.status_abstrak] || (abstractSubmission.status_abstrak === 'Revisi' ? 'bg-[#FEF6D8] text-[#7a5d00]' : 'bg-[#E8F0FE] text-[#1a4fa0]')" x-text="asicStatus(abstractSubmission.status_abstrak)"></span>
                </div>
                <dl class="flex flex-wrap gap-x-10 gap-y-3 border-t border-surface-container-highest pt-4">
                    <div><dt class="text-[15px] text-on-surface-variant">{{ $t['field_scope'] }}</dt><dd class="text-[18px] font-bold" x-text="(@js(config('abstract-scopes', [])))[abstractSubmission.scope] || abstractSubmission.scope || '-'"></dd></div>
                    <div><dt class="text-[15px] text-on-surface-variant">{{ $t['field_method'] }}</dt><dd class="text-[18px] font-bold" x-text="abstractSubmission.metode_presentasi || '-'"></dd></div>
                    <div><dt class="text-[15px] text-on-surface-variant">{{ $t['payment'] }}</dt><dd class="text-[18px] font-bold" x-text="asicStatus(registration?.invoice?.status_pembayaran) || (abstractSubmission.status_abstrak === 'Diterima' ? @js(__('asic-participant.portal.dashboard.preparing')) : @js(__('asic-participant.flow.invoice_after_acceptance')))"></dd></div>
                </dl>
                <div x-show="abstractSubmission.status_abstrak === 'Revisi'" class="rounded-xl bg-[#FEF6D8] p-4 text-[#5c4600]">
                    <p class="text-lg font-bold" x-text="(revising ? i18n.revise_until : i18n.revise_over).replace(':date', asicDate(abstractSubmission.batas_revisi))"></p>
                    <p class="mt-1.5 whitespace-pre-line text-[16px]" x-text="abstractSubmission.latest_review?.catatan_review || ''"></p>
                </div>
                <div x-show="['Diterima', 'Ditolak'].includes(abstractSubmission.status_abstrak) && abstractSubmission.latest_review?.catatan_review" class="rounded-xl bg-surface-container-low p-4"><p class="font-bold">{{ $t['review_note'] }}</p><p class="mt-1 whitespace-pre-line" x-text="abstractSubmission.latest_review?.catatan_review"></p></div>
                <template x-if="abstractSubmission.status_abstrak === 'Ditolak'"><div><x-ui.ask topic="abstract_rejected" :js="'{ id: registration?.id_registration }'" /></div></template>
                <div class="flex flex-wrap items-center gap-2.5" x-show="!editing">
                    <button type="button" x-show="canReplace" @click="startEdit()" class="inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-5 font-bold text-white hover:bg-primary-container"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">upload</span><span x-text="revising ? i18n.upload_revision : i18n.replace"></span></button>
                    <button type="button" @click="window.asicPreview('/api/registrations/' + registration.id_registration + '/abstract/download', abstractSubmission.judul_abstrak, window.asicFileKind(abstractSubmission.file_abstrak))" class="inline-flex h-11 items-center gap-2 rounded-xl border border-primary px-5 font-bold text-primary hover:bg-[#E2ECE5]"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>{{ __('asic-common.preview') }}</button>
                    <template x-if="abstractSubmission.status_abstrak === 'Revisi'"><x-ui.ask topic="abstract_revision" :js="'{ id: registration?.id_registration }'" class="!h-11" /></template>
                    <span x-show="!canReplace" class="inline-flex items-center gap-1.5 text-[15px] font-bold text-on-surface-variant"><span class="material-symbols-outlined text-[19px]" aria-hidden="true">lock</span>{{ $t['locked'] }}</span>
                </div>
            </div>
        </template>
        <div x-show="!abstractSubmission && !adding" class="rounded-xl bg-[#FEF6D8] p-4 text-[17px] font-bold text-[#5c4600]">{{ __('asic-participant.flow.abstract_payment_note') }}</div>
        <p x-show="!abstractSubmission || editing"><a href="{{ route('public.downloads') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 font-bold text-primary underline underline-offset-4"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">download</span>{{ __('asic-documents.public.title') }}</a></p>
        <form data-tour="abs-form" x-show="!abstractSubmission || editing" x-ref="absForm" class="space-y-4" @submit.prevent="submit($event)">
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
                <select name="metode_presentasi" required class="mt-1 block w-full rounded-xl border-surface-container-highest"><option value="Oral">Oral</option><template x-if="registration?.attendance_mode !== 'Daring'"><option value="Poster">Poster</option></template></select>
                <span x-show="registration?.attendance_mode === 'Daring'" class="mt-1 block font-normal text-on-surface-variant">{{ __('asic-api.messages.poster_onsite_only') }}</span>
            </label>
            <p x-show="fieldErrors.metode_presentasi" x-text="fieldErrors.metode_presentasi?.[0]" class="text-sm text-error"></p>
            @if($adding)
                <label class="block text-sm font-semibold">{{ __('asic-papers.publication') }}
                    <select name="publication_option" required x-model="publication" class="mt-1 block w-full rounded-xl border-surface-container-highest">
                        <option value="">{{ __('asic-papers.publication_choose') }}</option>
                        @foreach($quotes as $option => $quote)<option value="{{ $option }}">{{ __('asic-participant.portal.reg.publications')[$option] ?? $option }}</option>@endforeach
                    </select>
                </label>
                <div x-show="publication" class="rounded-xl bg-[#E9F6EE] px-4 py-3" aria-live="polite" style="display: none"><p class="text-[18px] font-bold text-primary" x-text="@js(__('asic-papers.price')).replace(':amount', quotes[publication] ? window.asicMoney(quotes[publication].amount, quotes[publication].currency) : '-')"></p><p class="mt-0.5 text-[15px]">{{ __('asic-papers.price_note') }}</p></div>
                <p x-show="fieldErrors.publication_option" x-text="fieldErrors.publication_option?.[0]" class="text-sm text-error"></p>
            @endif
            <label class="block text-sm font-semibold">{{ $t['field_keywords'] }}
                <input name="kata_kunci" maxlength="255" placeholder="{{ $t['keywords_ph'] }}" class="mt-1 block w-full rounded-xl border-surface-container-highest">
            </label>
            <p x-show="fieldErrors.kata_kunci" x-text="fieldErrors.kata_kunci?.[0]" class="text-sm text-error"></p>
            <label class="block text-sm font-semibold">{{ $t['field_file'] }}
                <input type="file" name="file_abstrak" required accept=".doc,.docx" class="mt-1 block w-full rounded-xl border-surface-container-highest text-sm">
            </label>
            <p x-show="fieldErrors.file_abstrak" x-text="fieldErrors.file_abstrak?.[0]" class="text-sm text-error"></p>
            <div class="flex flex-wrap gap-2">
                <button type="submit" :disabled="submitting" :aria-busy="submitting" class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50" x-text="submitting ? i18n.submitting : i18n.submit"></button>
                <button type="button" x-show="editing" @click="editing = false; fieldErrors = {}" class="rounded-xl border border-surface-container-highest px-5 py-2.5 text-sm font-semibold">{{ $t['cancel_edit'] }}</button>
            </div>
        </form>
    </section>
    @if(! $adding && $paperBlock === null)
        <section data-tour="paper-add" @if($sent) x-show="!sent" style="display: none;" @endif class="flex flex-wrap items-center justify-between gap-5 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6">
            <div class="min-w-0 max-w-md flex-1 basis-72">
                <h2 class="text-xl font-bold">{{ __('asic-papers.add_title') }}</h2>
                <p class="mt-1 text-[16px] text-on-surface-variant">{{ __('asic-papers.add_body', ['max' => \App\Services\PaperFamily::MAX_PAPERS]) }}</p>
                <p class="mt-1 text-[16px] font-bold">{{ __('asic-papers.add_left', ['n' => $papersLeft]) }}</p>
            </div>
            <a href="{{ route('portal.participant.abstract', ['baru' => 1]) }}" class="inline-flex h-12 items-center gap-2 rounded-xl border border-primary px-6 text-[16px] font-bold text-primary hover:bg-[#E2ECE5]"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>{{ __('asic-papers.add_cta') }}</a>
        </section>
    @elseif(! $adding && $paperBlock === 'limit')
        <p @if($sent) x-show="!sent" style="display: none;" @endif class="text-[16px] text-on-surface-variant">{{ __('asic-papers.limit', ['max' => \App\Services\PaperFamily::MAX_PAPERS]) }}</p>
    @endif
</main>
@endsection
