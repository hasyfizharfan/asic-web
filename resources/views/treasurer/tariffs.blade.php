{{-- Tarif: satu tabel per periode dan mata uang. Klik sel harga untuk mengubah (permintaan Bang, Des 2026). --}}
@php($t = fn ($k, $r = []) => __('asic-treasurer.tariffs.'.$k, $r))
@extends('layouts.portal', ['role' => 'treasurer', 'roleName' => __('asic-treasurer.tariffs.title'), 'title' => __('asic-treasurer.tariffs.title').' — ASIC 2027'])

@section('content')
<main class="space-y-5" x-data="{
    i18n: @js(trans('asic-treasurer.tariffs')),
    tab: 'fees',
    events: @js($events->map(fn($event) => ['id_event' => $event->id_event, 'nama_event' => $event->nama_event, 'status_event' => $event->status_event])->values()),
    periods: @js($periods->map(fn($period) => ['id_period' => $period->id_period, 'id_event' => $period->id_event, 'nama_periode' => $period->nama_periode, 'mulai' => \App\Support\DateRange::short($period->tanggal_mulai, $period->tanggal_selesai), 'aktif' => $period->status_periode === 'Aktif', 'lewat' => \Illuminate\Support\Carbon::parse($period->tanggal_selesai)->endOfDay()->isPast()])->values()),
    fees: [], loading: true, saving: false, loadError: '', fieldErrors: {}, form: null,
    idEvent: '', idPeriod: '', currency: 'IDR',
    modes: ['Luring', 'Daring'], publications: ['Tidak', 'Prosiding', 'Jurnal'],
    money(value) { return window.asicMoney(value, this.currency); },
    get eventPeriods() { return this.periods.filter(p => String(p.id_event) === this.idEvent); },
    get rows() {
        const own = this.fees.filter(f => String(f.id_period) === this.idPeriod);
        const base = [['Presenter', 'Regular'], ['Presenter', 'Student'], ['Listener', 'Regular'], ['Listener', 'Student']];
        own.forEach(f => { const key = [f.jenis_peserta || 'Semua', f.registration_type]; if (!base.some(b => b[0] === key[0] && b[1] === key[1])) base.push(key); });
        return base;
    },
    cell(group, type, mode, publication) { return this.fees.find(f => String(f.id_period) === this.idPeriod && (f.jenis_peserta || 'Semua') === group && f.registration_type === type && f.attendance_mode === mode && f.tujuan_publikasi === publication && (f.mata_uang || 'IDR') === this.currency) || null; },
    price(fee) { return Number(fee.final_amount) <= 0 ? this.i18n.free : this.money(fee.final_amount); },
    async init() {
        const active = this.events.find(e => e.status_event === 'Aktif') || this.events[0];
        this.idEvent = String(active?.id_event || ''); this.pickPeriod(); await this.load();
    },
    pickPeriod() { const list = this.eventPeriods; this.idPeriod = String((list.find(p => p.aktif) || list.find(p => !p.lewat) || list[0])?.id_period || ''); },
    async load() {
        this.loading = true; this.loadError = '';
        const response = await window.asicApi.get('/api/registration-fees', { per_page: 100, id_event: this.idEvent });
        this.loading = false;
        if (!response.ok) { this.loadError = response.error || this.i18n.load_failed; return; }
        const rows = response.data?.data;
        this.fees = Array.isArray(rows) ? rows : (rows?.data || []);
    },
    edit(group, type, mode, publication) {
        const fee = this.cell(group, type, mode, publication);
        this.fieldErrors = {};
        this.form = { id_fee: fee?.id_fee || null, used: Boolean(fee?.is_used), jenis_peserta: group, registration_type: type, attendance_mode: mode, tujuan_publikasi: publication, amount: fee ? String(Number(fee.amount)) : '', discount: fee ? String(Number(fee.discount)) : '0' };
        this.$nextTick(() => this.$refs.amount?.focus());
    },
    async save() {
        this.saving = true; this.fieldErrors = {};
        const { id_fee, used, ...rest } = this.form;
        const payload = { ...rest, id_event: Number(this.idEvent), id_period: Number(this.idPeriod), mata_uang: this.currency, amount: Number(rest.amount), discount: Number(rest.discount || 0) };
        const response = id_fee ? await window.asicApi.patch('/api/registration-fees/' + id_fee, payload) : await window.asicApi.post('/api/registration-fees', payload);
        this.saving = false;
        if (!response.ok) { this.fieldErrors = response.errors || {}; window.asicApi.showToast(response.error || this.i18n.save_failed); return; }
        this.form = null; window.asicApi.showToast(response.data?.message || this.i18n.saved, 'success'); await this.load();
    },
    async remove() {
        if (!window.confirm(this.i18n.delete_confirm)) return;
        const response = await window.asicApi.delete('/api/registration-fees/' + this.form.id_fee);
        if (!response.ok) { window.asicApi.showToast(response.error || this.i18n.delete_failed); return; }
        this.form = null; window.asicApi.showToast(response.data?.message || this.i18n.saved, 'success'); await this.load();
    }
}">
    <h1 class="font-bold">{{ $t('heading') }}</h1>

    <div class="flex flex-wrap gap-1 rounded-2xl bg-surface-container p-1 sm:w-fit" role="tablist">
        @foreach(['fees' => 'sell', 'addons' => 'add_shopping_cart', 'settings' => 'event'] as $key => $icon)
            <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="(tab === '{{ $key }}').toString()" :class="tab === '{{ $key }}' ? 'bg-primary text-white' : 'text-on-surface hover:bg-surface-container-high'" class="inline-flex h-10 items-center gap-2 rounded-xl px-4 text-[15px] font-bold"><span class="material-symbols-outlined text-[19px]" aria-hidden="true">{{ $icon }}</span>{{ $t('tabs.'.$key) }}</button>
        @endforeach
    </div>

    <section x-show="tab === 'fees'" class="space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <template x-if="events.length > 1"><select x-model="idEvent" @change="pickPeriod(); load()" aria-label="{{ $t('event') }}" class="w-auto"><template x-for="event in events" :key="event.id_event"><option :value="String(event.id_event)" x-text="event.nama_event" :selected="String(event.id_event) === idEvent"></option></template></select></template>
            <div class="flex flex-wrap gap-2" role="group" aria-label="{{ $t('period') }}">
                <template x-for="period in eventPeriods" :key="period.id_period">
                    <button type="button" @click="idPeriod = String(period.id_period)" :aria-pressed="(idPeriod === String(period.id_period)).toString()" :class="idPeriod === String(period.id_period) ? 'border-primary bg-[#E2ECE5]' : 'border-surface-container-highest bg-surface-container-lowest hover:border-primary'" class="rounded-xl border px-4 py-1.5 text-left leading-tight"><b class="block text-[15px]" x-text="period.nama_periode"></b><span class="text-[13px] text-on-surface-variant" x-text="period.lewat ? i18n.ended : period.mulai"></span></button>
                </template>
            </div>
            <div class="ml-auto flex rounded-xl bg-surface-container p-1" role="group" aria-label="{{ $t('currency') }}">
                @foreach(\App\Support\Currency::ALL as $c)<button type="button" @click="currency = '{{ $c }}'" :aria-pressed="(currency === '{{ $c }}').toString()" :class="currency === '{{ $c }}' ? 'bg-primary text-white' : ''" class="rounded-lg px-4 py-1.5 text-[15px] font-bold">{{ $c }}</button>@endforeach
            </div>
        </div>

        <p x-show="loading" role="status" class="rounded-xl bg-surface-container-low p-4">{{ $t('loading') }}</p>
        <p x-show="loadError" x-text="loadError" role="alert" class="rounded-xl bg-error-container p-4 text-on-error-container"></p>
        <p x-show="!loading && !eventPeriods.length" class="rounded-xl bg-surface-container-low p-4">{{ $t('no_period') }}</p>

        <div x-show="!loading && !loadError && idPeriod" class="overflow-x-auto rounded-2xl border border-surface-container-highest bg-surface-container-lowest">
            <table class="w-full min-w-[720px] text-left">
                <thead><tr class="border-b border-surface-container-highest"><th class="px-5 py-3">{{ $t('group') }}</th><template x-for="publication in publications" :key="publication"><th class="px-3 py-3" x-text="i18n.pubs[publication]"></th></template></tr></thead>
                <template x-for="mode in modes" :key="mode">
                    <tbody>
                        <tr class="bg-surface-container-low"><th colspan="4" class="px-5 py-2 text-left text-primary" x-text="i18n.modes[mode]"></th></tr>
                        <template x-for="[group, type] in rows" :key="mode + group + type">
                            <tr class="border-b border-surface-container-high last:border-0">
                                <td class="px-5 py-2.5"><b class="text-[16px]" x-text="i18n.groups[group]"></b> <span class="text-on-surface-variant" x-text="i18n.types[type] || type"></span></td>
                                <template x-for="publication in publications" :key="publication">
                                    <td class="px-3 py-2">
                                        <button type="button" x-show="group !== 'Listener' || publication === 'Tidak' || cell(group, type, mode, publication)" @click="edit(group, type, mode, publication)" x-data="{ get fee() { return cell(group, type, mode, publication); } }" class="group inline-flex min-h-10 min-w-[128px] items-center justify-between gap-2 rounded-xl border px-3 text-[16px] tabular-nums" :class="fee ? 'border-surface-container-highest font-bold hover:border-primary hover:bg-[#E2ECE5]' : 'border-dashed border-surface-container-highest text-on-surface-variant hover:border-primary'">
                                            <span x-text="fee ? price(fee) : i18n.set"></span><span class="material-symbols-outlined text-[17px] text-on-surface-variant" aria-hidden="true" x-text="fee ? (fee.is_used ? 'lock' : 'edit') : 'add'"></span>
                                        </button>
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </template>
            </table>
        </div>
    </section>

    {{-- Ubah satu harga --}}
    <div x-show="form" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-black/50 p-4" role="dialog" aria-modal="true" @click.self="form = null" @keydown.escape.window="form = null">
        <template x-if="form">
            <form @submit.prevent="save()" class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-2xl">
                <div><h2 class="text-xl font-bold" x-text="i18n.groups[form.jenis_peserta] + ', ' + (i18n.types[form.registration_type] || form.registration_type)"></h2><p class="mt-0.5 text-on-surface-variant" x-text="[i18n.modes[form.attendance_mode], i18n.pubs[form.tujuan_publikasi], eventPeriods.find(p => String(p.id_period) === idPeriod)?.nama_periode].join(' · ')"></p></div>
                <p x-show="form.used" class="rounded-xl bg-[#FEF6D8] p-3 text-[15px] font-bold text-[#5c4600]">{{ $t('used_note') }}</p>
                <label class="block font-bold"><span x-text="i18n.amount.replace(':currency', currency)"></span><input x-ref="amount" x-model="form.amount" type="number" min="0" step="0.01" required :disabled="form.used" class="mt-1 w-full"><span x-show="fieldErrors.amount" x-text="fieldErrors.amount?.[0]" class="text-sm text-error"></span></label>
                <label class="block font-bold"><span x-text="i18n.discount.replace(':currency', currency)"></span><input x-model="form.discount" type="number" min="0" step="0.01" :disabled="form.used" class="mt-1 w-full"><span x-show="fieldErrors.discount" x-text="fieldErrors.discount?.[0]" class="text-sm text-error"></span></label>
                <p x-show="fieldErrors.registration_type" x-text="fieldErrors.registration_type?.[0]" class="text-sm text-error"></p>
                <div class="flex items-center gap-2">
                    <button x-show="!form.used" type="submit" :disabled="saving" class="h-11 rounded-xl bg-primary px-5 font-bold text-white disabled:opacity-50" x-text="saving ? i18n.saving : i18n.save"></button>
                    <button type="button" @click="form = null" class="h-11 rounded-xl border border-surface-container-highest px-5 font-bold">{{ $t('cancel') }}</button>
                    <button x-show="form.id_fee && !form.used" type="button" @click="remove()" class="ml-auto h-11 rounded-xl px-4 font-bold text-error hover:bg-error-container">{{ $t('btn_delete') }}</button>
                </div>
            </form>
        </template>
    </div>

    <div x-show="tab === 'addons'" x-cloak>@include('treasurer._addons')</div>
    <div x-show="tab === 'settings'" x-cloak>@include('settings._periods_payment')</div>
</main>
@endsection
