{{-- Tautan pengiriman makalah lengkap: dibuka peserta yang memilih prosiding atau jurnal. --}}
@php $s = trans('asic-content.submission'); @endphp
<section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6" x-data="{
    links: { Prosiding: '', Jurnal: '' }, errors: {}, saving: false,
    async init() { const r = await window.asicApi.get('/api/content/submission-links'); if (r.ok) this.links = { Prosiding: r.data.data.Prosiding || '', Jurnal: r.data.data.Jurnal || '' }; },
    async save() {
        this.saving = true; this.errors = {};
        const r = await window.asicApi.put('/api/content/submission-links', { Prosiding: this.links.Prosiding || null, Jurnal: this.links.Jurnal || null });
        this.saving = false;
        if (!r.ok) { this.errors = r.errors || {}; return; }
        window.asicApi.showToast(r.data?.message || '', 'success');
    }
}">
    <h2 class="text-lg font-bold">{{ $s['title'] }}</h2>
    <p class="mt-1 text-[16px] text-on-surface-variant">{{ $s['lead'] }}</p>
    <form @submit.prevent="save()" class="mt-4 grid gap-4 md:grid-cols-[1fr_1fr_auto] md:items-end">
        @foreach(\App\Support\SubmissionLinks::OPTIONS as $option)
            <label class="block text-sm font-semibold">{{ __('asic-participant.portal.reg.publications.'.$option) }}
                <input type="url" x-model="links.{{ $option }}" placeholder="https://" class="mt-1 w-full">
                <span x-show="errors.{{ $option }}" x-text="errors.{{ $option }}?.[0]" class="mt-1 block text-sm font-normal text-error"></span>
            </label>
        @endforeach
        <button type="submit" :disabled="saving" class="h-11 rounded-xl bg-primary px-6 font-bold text-white disabled:opacity-60">{{ $s['save'] }}</button>
    </form>
</section>
