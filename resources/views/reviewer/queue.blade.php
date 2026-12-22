@php($t = trans('asic-reviewer.list'))
@extends('layouts.portal', ['role' => 'reviewer', 'roleName' => __('asic-reviewer.queue_title'), 'title' => __('asic-reviewer.queue_title')])

@section('content')
<main class="space-y-5" x-data="{
    i18n: @js($t), search: '', statusFilter: 'Diajukan', areaFilter: '', reviewedFilter: '', abstracts: [],
    stats: {}, page: 1, lastPage: 1, total: 0, perPage: 15, loading: true, loadError: '', timer: null,
    async init() { await this.loadPage(); if (!this.loadError && !this.total) { this.statusFilter = ''; await this.loadPage(); } },
    async loadPage() {
        this.loading = true; this.loadError = '';
        const params = new URLSearchParams({page: this.page, per_page: this.perPage});
        if (this.search.trim()) params.set('search', this.search.trim());
        if (this.statusFilter) params.set('status_abstrak', this.statusFilter);
        if (this.areaFilter) params.set('scope', this.areaFilter);
        if (this.reviewedFilter) params.set('reviewed_by_me', this.reviewedFilter === 'mine' ? 'true' : 'false');
        const response = await window.asicApi.get('/api/tim-abstrak/submissions?' + params.toString());
        this.loading = false;
        if (!response.ok) { this.loadError = response.error || this.i18n.failed; return; }
        const pageData = response.data?.data || {};
        this.stats = response.data?.stats || this.stats;
        this.page = pageData.current_page || 1; this.lastPage = pageData.last_page || 1; this.total = pageData.total || 0;
        this.abstracts = (pageData.data || []).map(row => ({id: row.id_abstract, title: row.judul_abstrak, area: row.scope, type: row.metode_presentasi, status: row.status_abstrak, open: row.awaits_decision}));
    },
    pick(status) { this.statusFilter = status; this.page = 1; this.loadPage(); },
    filtersChanged() { clearTimeout(this.timer); this.timer = setTimeout(() => { this.page = 1; this.loadPage(); }, 300); },
    changePage(next) { if (next >= 1 && next <= this.lastPage) { this.page = next; this.loadPage(); } }
}">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-bold">{{ __('asic-reviewer.queue_title') }}</h1>
        @if($blindReview ?? false)<p class="inline-flex items-center gap-1.5 text-[15px] text-on-surface-variant"><span class="material-symbols-outlined text-[19px]" aria-hidden="true">visibility_off</span>{{ $t['blind'] }}</p>@endif
    </header>

    <div class="flex flex-wrap gap-2" role="group" aria-label="{{ $t['status'] }}">
        @foreach(['Diajukan' => 'pending', 'Revisi' => 'revision', 'Diterima' => 'accepted', 'Ditolak' => 'rejected', '' => 'total'] as $value => $stat)
            <button type="button" @click="pick('{{ $value }}')" :aria-pressed="(statusFilter === '{{ $value }}').toString()" :class="statusFilter === '{{ $value }}' ? 'border-primary bg-primary text-white' : 'border-surface-container-highest bg-surface-container-lowest hover:border-primary'" class="inline-flex h-11 items-center gap-2.5 rounded-xl border px-4 text-[15px] font-bold">{{ $value === '' ? $t['all'] : \App\Support\StatusLabel::of($value) }}<span class="tabular-nums opacity-75" x-text="stats.{{ $stat }} ?? ''"></span></button>
        @endforeach
    </div>

    <section class="overflow-hidden rounded-2xl border border-surface-container-highest bg-surface-container-lowest">
        <div class="flex flex-wrap gap-3 border-b border-surface-container-highest p-4">
            <input type="search" x-model="search" @input="filtersChanged()" @keydown.enter.prevent="loadPage()" placeholder="{{ $t['search'] }}" aria-label="{{ $t['search'] }}" class="min-w-0 flex-1 basis-56">
            <select x-model="areaFilter" @change="filtersChanged()" aria-label="{{ $t['scope'] }}" class="w-full sm:w-auto"><option value="">{{ $t['filter_scope'] }}</option>@foreach($scopes as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select>
            <select x-model="reviewedFilter" @change="filtersChanged()" aria-label="{{ $t['mine_all'] }}" class="w-full sm:w-auto"><option value="">{{ $t['mine_all'] }}</option><option value="mine">{{ $t['mine'] }}</option><option value="not_mine">{{ $t['not_mine'] }}</option></select>
        </div>
        <p x-show="loading" role="status" class="p-8 text-center text-on-surface-variant">{{ $t['loading'] }}</p>
        <p x-show="loadError" x-text="loadError" role="alert" class="p-8 text-center text-error"></p>
        <p x-show="!loading && !loadError && !abstracts.length" class="p-10 text-center text-on-surface-variant">{{ $t['empty'] }}</p>
        <ul class="divide-y divide-surface-container-high" x-show="!loading && !loadError">
            <template x-for="item in abstracts" :key="item.id">
                <li><a :href="'{{ url('/reviewer/abstracts') }}/' + item.id" class="flex flex-wrap items-center gap-x-5 gap-y-2 px-5 py-3.5 hover:bg-surface-container-low">
                    <span class="min-w-0 flex-1 basis-72"><b class="block text-[17px] leading-snug" x-text="item.title"></b><span class="text-[15px] text-on-surface-variant" x-text="[(@js($scopes))[item.area] || item.area, item.type].filter(Boolean).join(' · ')"></span></span>
                    <span class="rounded-xl px-3 py-1 text-[14px] font-bold" :class="{ 'Diterima': 'bg-[#15803D] text-white', 'Ditolak': 'bg-error-container text-on-error-container', 'Revisi': 'bg-[#FEF6D8] text-[#7a5d00]' }[item.status] || 'bg-[#E8F0FE] text-[#1a4fa0]'" x-text="asicStatus(item.status)"></span>
                    <span class="inline-flex h-10 items-center gap-1.5 rounded-xl px-4 text-[15px] font-bold" :class="item.open ? 'bg-[#E9B41A] text-[#06291A]' : 'border border-surface-container-highest'"><span x-text="item.open ? i18n.open : i18n.view"></span><span class="material-symbols-outlined asic-arrow text-[18px]" aria-hidden="true">arrow_forward</span></span>
                </a></li>
            </template>
        </ul>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-surface-container-highest p-4 text-[15px]"><span class="text-on-surface-variant" x-text="i18n.count.replace(':shown', abstracts.length).replace(':total', total)"></span><div x-show="lastPage > 1" class="flex items-center gap-3"><button type="button" @click="changePage(page - 1)" :disabled="page <= 1 || loading" class="h-10 rounded-xl border border-surface-container-highest px-4 font-bold disabled:opacity-40">{{ $t['prev'] }}</button><span x-text="page + ' / ' + lastPage"></span><button type="button" @click="changePage(page + 1)" :disabled="page >= lastPage || loading" class="h-10 rounded-xl border border-surface-container-highest px-4 font-bold disabled:opacity-40">{{ $t['next'] }}</button></div></div>
    </section>
</main>
@endsection
