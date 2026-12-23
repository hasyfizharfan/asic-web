{{-- Rilis sertifikat serentak (Admin > Pengaturan dan Sekretariat > Kehadiran). Izin manage_registrations. --}}
@php
    $r = trans('asic-documents.release');
    $releaseEvent = \App\Models\Event::whereIn('status_event', ['Aktif', 'Selesai'])->orderBy('status_event')->orderByDesc('tanggal_mulai')->first();
@endphp
@if($releaseEvent)
<section id="certificate-release" class="space-y-5 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5 sm:p-6" x-data="{
    i18n: @js($r), url: '/api/events/{{ $releaseEvent->id_event }}/certificate-release', data: null, at: '', busy: false, error: '', errors: {},
    async init() { this.apply(await window.asicApi.get(this.url)); },
    apply(response, toast = false) {
        this.busy = false; this.error = ''; this.errors = {};
        if (!response.ok) { this.errors = response.errors || {}; this.error = this.errors.release_at?.[0] || response.error || this.i18n.failed; return; }
        this.data = response.data.data; this.at = this.data.released ? '' : (this.data.release_at || '');
        if (toast) window.asicApi.showToast(response.data.message, 'success');
    },
    async save() { this.busy = true; this.apply(await window.asicApi.put(this.url, { release_at: this.at }), true); },
    async now() {
        if (!window.confirm(this.i18n.confirm_now.replace(':n', this.data.ready))) return;
        this.busy = true; this.apply(await window.asicApi.post(this.url + '/now', {}), true);
    },
    async mark(row) {
        this.busy = true;
        const response = await window.asicApi.patch('/api/attendance/' + row.id_attendance + '/presentation', { status_presentasi: 'Sudah' });
        if (!response.ok) { this.busy = false; this.error = response.error || this.i18n.failed; return; }
        this.apply(await window.asicApi.get(this.url));
    }
}">
    <div class="flex items-start gap-4">
        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-[#E2ECE5] text-primary"><span class="material-symbols-outlined" aria-hidden="true">workspace_premium</span></span>
        <div class="min-w-0"><h2 class="text-xl font-bold leading-tight">{{ $r['title'] }}</h2>
            <p class="mt-0.5 text-[17px]" x-show="data" x-text="(data?.released ? i18n.since : i18n.scheduled).replace(':date', data?.label || '-')"></p>
            <p class="text-[15px] text-on-surface-variant" x-show="data" x-text="i18n.counts.replace(':issued', data?.issued).replace(':ready', data?.ready)"></p></div>
    </div>
    <p x-show="data && !data.released && data.before_end" x-cloak class="rounded-xl bg-[#FEF6D8] p-4 text-[16px] font-bold text-[#5c4600]">{{ $r['before_end'] }}</p>
    <p x-show="error" x-text="error" x-cloak role="alert" class="rounded-xl bg-error-container p-4 text-[16px] text-on-error-container"></p>
    <form x-show="data" x-cloak @submit.prevent="save()" class="flex flex-wrap items-end gap-3">
        <label class="w-full text-[15px] font-bold sm:w-auto"><span x-text="data?.released ? i18n.change : i18n.when"></span><input type="datetime-local" x-model="at" required class="mt-1 block w-full sm:w-64"></label>
        <button type="submit" :disabled="busy || !at" class="h-11 rounded-xl bg-primary px-5 font-bold text-white disabled:opacity-40">{{ $r['save'] }}</button>
        <button type="button" x-show="!data?.released" @click="now()" :disabled="busy" class="h-11 rounded-xl border border-primary px-5 font-bold text-primary hover:bg-[#E2ECE5] disabled:opacity-40">{{ $r['now'] }}</button>
    </form>
    <div x-show="data?.unmarked.length" x-cloak>
        <h3 class="text-[17px] font-bold" x-text="i18n.unmarked.replace(':n', data?.unmarked.length)"></h3>
        <p class="text-[15px] text-on-surface-variant">{{ $r['unmarked_help'] }}</p>
        <ul class="mt-2 max-h-96 divide-y divide-surface-container-high overflow-y-auto">
            <template x-for="row in data?.unmarked || []" :key="row.id_registration">
                <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-2.5"><span class="min-w-0 flex-1 basis-60"><b class="block" x-text="row.name + ' #' + row.id_registration"></b><span class="block text-[15px] text-on-surface-variant" x-text="row.title"></span></span>
                    <button type="button" @click="mark(row)" :disabled="busy" class="h-10 rounded-xl border border-primary px-4 text-[15px] font-bold text-primary hover:bg-[#E2ECE5] disabled:opacity-40">{{ $r['mark'] }}</button></li>
            </template>
        </ul>
    </div>
</section>
@endif
