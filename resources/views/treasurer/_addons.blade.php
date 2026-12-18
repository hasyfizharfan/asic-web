{{-- Layanan tambahan berbayar, mis. Field Trip (permintaan panitia Des 2026). Tarif diisi panitia per mata uang. --}}
@php($a = fn ($k, $r = []) => __('asic-treasurer.addons.'.$k, $r))
<section class="mt-6 space-y-4" x-data="{
    i18n: @js(trans('asic-treasurer.addons')),
    events: @js($events->map(fn($event) => ['id_event' => $event->id_event, 'nama_event' => $event->nama_event, 'status_event' => $event->status_event])->values()),
    rows: [], loading: true, saving: false, fieldErrors: {}, editingId: null, form: null,
    blank() { const active = this.events.find(e => e.status_event === 'Aktif') || this.events[0]; return { id_event: String(active?.id_event || ''), nama_add_on: '', deskripsi: '', harga: '', harga_usd: '', status: 'Aktif' }; },
    money(v, c) { return v === null || v === '' || Number(v) <= 0 ? this.i18n.not_set : window.asicMoney(v, c); },
    async init() { this.form = this.blank(); await this.load(); },
    async load() { this.loading = true; const r = await window.asicApi.get('/api/add-ons'); this.loading = false; this.rows = r.ok ? (r.data?.data || []) : []; },
    reset() { this.editingId = null; this.fieldErrors = {}; this.form = this.blank(); },
    edit(row) { this.editingId = row.id_add_on; this.fieldErrors = {}; this.form = { id_event: String(row.id_event), nama_add_on: row.nama_add_on, deskripsi: row.deskripsi || '', harga: Number(row.harga) > 0 ? String(row.harga) : '', harga_usd: row.harga_usd !== null && Number(row.harga_usd) > 0 ? String(row.harga_usd) : '', status: row.status }; this.$el.scrollIntoView({ behavior: 'smooth' }); },
    async save() {
        this.saving = true; this.fieldErrors = {};
        const p = { ...this.form, id_event: Number(this.form.id_event), harga: this.form.harga === '' ? null : Number(this.form.harga), harga_usd: this.form.harga_usd === '' ? null : Number(this.form.harga_usd) };
        const r = this.editingId ? await window.asicApi.patch('/api/add-ons/' + this.editingId, p) : await window.asicApi.post('/api/add-ons', p);
        this.saving = false;
        if (!r.ok) { this.fieldErrors = r.errors || {}; window.asicApi.showToast(r.error || this.i18n.failed); return; }
        window.asicApi.showToast(r.data?.message || this.i18n.saved, 'success'); this.reset(); await this.load();
    },
    async remove(row) {
        if (!window.confirm(this.i18n.delete_confirm)) return;
        const r = await window.asicApi.delete('/api/add-ons/' + row.id_add_on);
        if (!r.ok) { window.asicApi.showToast(r.error || this.i18n.failed); return; }
        window.asicApi.showToast(r.data?.message, 'success'); await this.load();
    }
}">
    <header><h2 class="text-xl font-bold text-on-surface">{{ $a('heading') }}</h2><p class="mt-1 text-sm text-on-surface-variant">{{ $a('subtitle') }}</p></header>
    
    <form x-show="form" @submit.prevent="save()" class="grid gap-4 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5 sm:grid-cols-2 lg:grid-cols-4">
        <h3 class="font-bold sm:col-span-2 lg:col-span-4" x-text="editingId ? i18n.edit : i18n.add"></h3>
        <label class="text-sm font-semibold">{{ $a('event') }}<select x-model="form.id_event" required class="mt-1 block w-full rounded-xl border-surface-container-highest"><template x-for="event in events" :key="event.id_event"><option :value="String(event.id_event)" x-text="event.nama_event"></option></template></select><span x-show="fieldErrors.id_event" x-text="fieldErrors.id_event?.[0]" class="text-xs text-error"></span></label>
        <label class="text-sm font-semibold sm:col-span-1 lg:col-span-3">{{ $a('name') }}<input x-model="form.nama_add_on" required maxlength="100" placeholder="{{ $a('name_ph') }}" class="mt-1 block w-full rounded-xl border-surface-container-highest"><span x-show="fieldErrors.nama_add_on" x-text="fieldErrors.nama_add_on?.[0]" class="text-xs text-error"></span></label>
        <label class="text-sm font-semibold sm:col-span-2 lg:col-span-4">{{ $a('description') }}<input x-model="form.deskripsi" maxlength="500" placeholder="{{ $a('description_ph') }}" class="mt-1 block w-full rounded-xl border-surface-container-highest"></label>
        <label class="text-sm font-semibold">{{ $a('price_idr') }}<input x-model="form.harga" type="number" min="0" step="0.01" placeholder="{{ $a('not_set') }}" class="mt-1 block w-full rounded-xl border-surface-container-highest"><span x-show="fieldErrors.harga" x-text="fieldErrors.harga?.[0]" class="text-xs text-error"></span></label>
        <label class="text-sm font-semibold">{{ $a('price_usd') }}<input x-model="form.harga_usd" type="number" min="0" step="0.01" placeholder="{{ $a('not_set') }}" class="mt-1 block w-full rounded-xl border-surface-container-highest"><span x-show="fieldErrors.harga_usd" x-text="fieldErrors.harga_usd?.[0]" class="text-xs text-error"></span></label>
        <label class="text-sm font-semibold">{{ $a('status') }}<select x-model="form.status" class="mt-1 block w-full rounded-xl border-surface-container-highest"><option value="Aktif">{{ $a('active') }}</option><option value="Tidak Aktif">{{ $a('inactive') }}</option></select></label>
        <div class="flex items-end gap-2"><button type="submit" :disabled="saving" class="rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50" x-text="saving ? i18n.saving : (editingId ? i18n.save : i18n.add)"></button><button x-show="editingId" type="button" @click="reset()" class="rounded-xl border border-surface-container-highest px-5 py-2.5 text-sm font-semibold">{{ $a('cancel') }}</button></div>
    </form>
    
    <div x-show="!loading" class="overflow-x-auto rounded-2xl border border-surface-container-highest bg-surface-container-lowest">
        <table class="w-full min-w-[720px] text-left text-sm"><thead><tr class="border-b border-surface-container-high text-xs uppercase text-on-surface-variant"><th class="p-3">{{ $a('col_service') }}</th><th class="p-3">{{ $a('price_idr') }}</th><th class="p-3">{{ $a('price_usd') }}</th><th class="p-3">{{ $a('status') }}</th><th class="p-3">{{ $a('col_actions') }}</th></tr></thead>
            <tbody><template x-for="row in rows" :key="row.id_add_on"><tr class="border-b border-surface-container-highest">
                <td class="p-3"><span class="font-semibold" x-text="row.nama_add_on"></span><span class="block text-xs text-on-surface-variant" x-text="[row.event?.nama_event, row.deskripsi].filter(Boolean).join(' · ')"></span><span x-show="row.registration_add_ons_count > 0" class="block text-xs text-primary" x-text="i18n.used.replace(':count', row.registration_add_ons_count)"></span></td>
                <td class="p-3" x-text="money(row.harga, 'IDR')"></td><td class="p-3" x-text="money(row.harga_usd, 'USD')"></td>
                <td class="p-3"><span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="row.status === 'Aktif' ? 'bg-[#E6F4EA] text-primary' : 'bg-surface-container-high text-on-surface-variant'" x-text="row.status === 'Aktif' ? i18n.active : i18n.inactive"></span></td>
                <td class="space-x-2 p-3"><button type="button" @click="edit(row)" class="icon-btn" aria-label="{{ $a('edit') }}"><span class="material-symbols-outlined" aria-hidden="true">edit</span></button><button type="button" @click="remove(row)" class="icon-btn icon-btn-danger" aria-label="{{ $a('col_actions') }}"><span class="material-symbols-outlined" aria-hidden="true">delete</span></button></td>
            </tr></template></tbody>
        </table>
        <p x-show="!rows.length" class="p-5 text-sm text-on-surface-variant">{{ $a('empty') }}</p>
    </div>
</section>
