{{-- Tabel peserta per peran. Kolom dan saringan datang dari App\Services\ParticipantDirectory::VIEWS. --}}
@php
    $d = trans('asic-directory');
    $v = $d['views'][$view];
    $empty = array_fill_keys(array_keys($filters), '');
@endphp
@extends('layouts.portal', ['role' => $portal, 'roleName' => $v['title'], 'title' => $v['title'], 'nav' => $nav])

@section('content')
<main class="space-y-5" x-data="{
    rows: [], counts: {}, total: 0, people: null, page: 1, last: 1, loading: true, error: '', timer: null, seq: 0, more: false,
    f: { search: '', id_event: '{{ $events->first()?->id_event }}', sort: 'newest', ...@js($empty) },
    async init() { await this.load(); },
    get params() { return Object.fromEntries(Object.entries(this.f).filter(([, v]) => v !== '' && v !== null)); },
    get query() { return new URLSearchParams(this.params).toString(); },
    get active() { return Object.entries(this.f).filter(([k, v]) => v !== '' && !['id_event', 'sort', 'search', '{{ $main }}'].includes(k)).length; },
    async load() {
        const run = ++this.seq; this.loading = true; this.error = '';
        const r = await window.asicApi.get('/api/directory/{{ $view }}', { ...this.params, page: this.page });
        if (run !== this.seq) return;
        this.loading = false;
        if (!r.ok) { this.error = r.error || @js($d['failed']); return; }
        this.rows = r.data.data; this.counts = r.data.counts; this.total = r.data.pagination.total; this.people = r.data.people; this.last = r.data.pagination.last_page;
    },
    changed(wait = 0) { clearTimeout(this.timer); this.timer = setTimeout(() => { this.page = 1; this.load(); }, wait); },
    pick(value) { this.f['{{ $main }}'] = this.f['{{ $main }}'] === value ? '' : value; this.changed(); },
    reset() { Object.assign(this.f, @js($empty), { search: '' }); this.changed(); },
    go(n) { if (n >= 1 && n <= this.last) { this.page = n; this.load(); this.$refs.top.scrollIntoView({ block: 'start', behavior: 'smooth' }); } },
    tone(value) { return { Terverifikasi: 'bg-[#15803D] text-white', Diterima: 'bg-[#15803D] text-white', Ditolak: 'bg-error-container text-on-error-container', Kedaluwarsa: 'bg-error-container text-on-error-container', Kadaluwarsa: 'bg-error-container text-on-error-container', Revisi: 'bg-[#FEF6D8] text-[#7a5d00]', 'Menunggu Pembayaran': 'bg-[#FEF6D8] text-[#7a5d00]', 'Menunggu Verifikasi': 'bg-[#E8F0FE] text-[#1a4fa0]', Diajukan: 'bg-[#E8F0FE] text-[#1a4fa0]' }[value] || 'bg-surface-container-high text-on-surface-variant'; }
}">
    <header x-ref="top" class="flex scroll-mt-24 flex-wrap items-end justify-between gap-4">
        <div><h1 class="font-bold">{{ $v['title'] }}</h1><p class="mt-1 text-[16px] text-on-surface-variant">{{ $v['lead'] }}</p></div>
        <div class="flex flex-wrap gap-2">
            @if($view === 'presentations')<a :href="'{{ route('portal.secretariat.presentations.zip') }}?' + query" class="inline-flex h-11 items-center gap-2 rounded-xl border border-primary px-5 font-bold text-primary hover:bg-[#E2ECE5]"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">folder_zip</span>{{ $d['zip'] }}</a>@endif
            <a :href="'/api/directory/{{ $view }}/export?' + query" class="inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-5 font-bold text-white hover:bg-primary-container"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">download</span>{{ $d['export_excel'] }}</a>
        </div>
    </header>
    @if(session('error'))<p role="alert" class="rounded-xl bg-[#FEF6D8] p-4 font-bold text-[#5c4700]">{{ session('error') }}</p>@endif

    <div class="flex flex-wrap gap-2" role="group" aria-label="{{ $d['filters'][$main] }}">
        @foreach(['' => $d['all']] + $filters[$main] as $value => $label)
            <button type="button" @click="{{ $value === '' ? "f['$main'] = ''; changed()" : 'pick('.\Illuminate\Support\Js::from((string) $value).')' }}" :aria-pressed="(f['{{ $main }}'] === {{ \Illuminate\Support\Js::from((string) $value) }}).toString()" :class="f['{{ $main }}'] === {{ \Illuminate\Support\Js::from((string) $value) }} ? 'border-primary bg-primary text-white' : 'border-surface-container-highest bg-surface-container-lowest hover:border-primary'" class="inline-flex h-11 items-center gap-2.5 rounded-xl border px-4 text-[15px] font-bold">{{ $label }}<span class="tabular-nums" x-text="counts[{{ \Illuminate\Support\Js::from((string) $value) }}] ?? ''"></span></button>
        @endforeach
    </div>

    <section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest">
        <div class="flex flex-wrap items-center gap-3 border-b border-surface-container-highest p-4">
            <label class="relative min-w-0 flex-1 basis-64"><span class="sr-only">{{ $v['search'] }}</span><span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant" aria-hidden="true">search</span><input type="search" x-model="f.search" @input="changed(300)" placeholder="{{ $v['search'] }}" class="w-full !pl-11"></label>
            <button type="button" @click="more = ! more" :aria-expanded="more.toString()" class="inline-flex h-11 items-center gap-2 rounded-xl border border-surface-container-highest px-4 font-bold hover:border-primary"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">tune</span>{{ $d['filter'] }}<span x-show="active" x-text="active" class="grid h-6 min-w-6 place-items-center rounded-full bg-[#E9B41A] px-1.5 text-[14px] text-[#06291A]"></span></button>
            <select x-model="f.sort" @change="changed()" aria-label="{{ $d['sort'] }}" class="w-full sm:w-auto">@foreach($d['sorts'] as $key => $label)<option value="{{ $key }}">{{ $view === 'reviewer' && $key === 'name' ? $d['sort_title'] : $label }}</option>@endforeach</select>
        </div>
        <div x-show="more" style="display: none" class="border-b border-surface-container-highest bg-surface-container-low">
            <div class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
                @if($events->count() > 1)<label class="text-[15px] font-bold">{{ $d['event'] }}<select x-model="f.id_event" @change="changed()" class="mt-1 w-full">@foreach($events as $event)<option value="{{ $event->id_event }}">{{ $event->nama_event }}</option>@endforeach</select></label>@endif
                @foreach($filters as $name => $options)
                    @continue($name === $main)
                    <label class="text-[15px] font-bold">{{ $d['filters'][$name] }}<select x-model="f['{{ $name }}']" @change="changed()" class="mt-1 w-full"><option value="">{{ $d['all'] }}</option>@foreach($options as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                @endforeach
                <p class="self-end"><button type="button" @click="reset()" class="h-11 font-bold text-primary underline underline-offset-4 hover:no-underline">{{ $d['reset'] }}</button></p>
            </div>
        </div>

        <p x-show="error" x-text="error" role="alert" style="display: none" class="p-8 text-center font-bold text-error"></p>
        <p x-show="loading && ! rows.length" role="status" class="p-10 text-center text-on-surface-variant">{{ $d['loading'] }}</p>
        <p x-show="! loading && ! error && ! rows.length" style="display: none" class="p-10 text-center text-on-surface-variant">{{ $d['empty'] }}</p>

        <div x-show="rows.length" style="display: none" class="relative overflow-x-auto" :class="loading ? 'opacity-60' : ''">
            <table class="w-full text-left text-[15px]">
                <thead><tr class="border-b border-surface-container-highest bg-surface-container-low">@foreach($columns as $c)<th scope="col" class="whitespace-nowrap px-4 py-3 font-bold {{ $loop->first ? 'sticky left-0 z-10 bg-surface-container-low' : '' }}">{{ $d['columns'][$c] }}</th>@endforeach @if(in_array($view, ['treasurer', 'reviewer'], true))<th class="px-4 py-3"><span class="sr-only">{{ $d['open'] }}</span></th>@endif</tr></thead>
                <tbody>
                    <template x-for="row in rows" :key="row.id">
                        <tr class="group border-b border-surface-container-high align-top last:border-0 hover:bg-[#F1F6F2]">
                            @foreach($columns as $c)
                                <td class="px-4 py-3 {{ $loop->first ? 'sticky left-0 z-10 bg-surface-container-lowest group-hover:bg-[#F1F6F2]' : '' }}">
                                    @switch($c)
                                        @case('person')<b class="block min-w-[11rem] max-w-[15rem] text-[16px] leading-snug" x-text="row.person.name"></b><span class="block max-w-[15rem] text-on-surface-variant" x-text="row.person.sub"></span><span x-show="row.person.tag" x-text="row.person.tag" class="mt-0.5 block text-[14px] font-bold text-primary"></span>@break
                                        @case('contact')<a :href="'mailto:' + row.contact.email" class="block text-primary hover:underline" x-text="row.contact.email"></a><span class="whitespace-nowrap text-on-surface-variant" x-text="row.contact.phone || ''"></span>@break
                                        @case('type')<b class="block whitespace-nowrap" x-text="row.type.label"></b><span class="whitespace-nowrap text-on-surface-variant" x-text="row.type.mode + ', ' + row.type.category"></span>@break
                                        @case('title')<b class="block min-w-[17rem] max-w-[26rem] leading-snug" x-text="row.title"></b>@break
                                        @case('payment') @case('abstract')<span class="inline-block whitespace-nowrap rounded-lg px-2.5 py-1 font-bold" :class="row.{{ $c }}.value ? tone(row.{{ $c }}.value) : 'px-0 font-normal text-on-surface-variant'" x-text="row.{{ $c }}.label"></span>@break
                                        @case('trip') @case('reregistered') @case('presented') @case('slides') @case('certificate')<span class="inline-flex items-center gap-1.5 whitespace-nowrap" :class="row.{{ $c }}.on ? 'font-bold text-[#15803D]' : 'text-on-surface-variant'"><span x-show="row.{{ $c }}.on !== undefined" class="material-symbols-outlined text-[19px]" aria-hidden="true" x-text="row.{{ $c }}.on ? 'check_circle' : 'remove'"></span><span x-text="row.{{ $c }}.label ?? row.{{ $c }}"></span></span>@break
                                        @case('file')<template x-if="row.file"><a :href="row.file.url" :title="row.file.name" class="inline-flex h-9 items-center gap-1.5 whitespace-nowrap rounded-lg bg-primary px-3.5 font-bold text-white hover:bg-primary-container"><span class="material-symbols-outlined text-[19px]" aria-hidden="true">download</span>{{ $d['download'] }}</a></template><template x-if="! row.file"><span class="whitespace-nowrap text-on-surface-variant">{{ $d['uploaded'][0] }}</span></template>@break
                                        @case('amount')<b class="whitespace-nowrap tabular-nums" x-text="row.amount"></b>@break
                                        @default<span class="{{ in_array($c, ['scope'], true) ? 'block min-w-[9rem]' : 'whitespace-nowrap' }} tabular-nums" x-text="row.{{ $c }} ?? '–'"></span>
                                    @endswitch
                                </td>
                            @endforeach
                            @if(in_array($view, ['treasurer', 'reviewer'], true))<td class="px-4 py-3 text-right"><a x-show="row.link" :href="row.link" class="inline-flex h-9 items-center rounded-lg border border-primary px-3.5 font-bold text-primary hover:bg-primary hover:text-white">{{ $d['open'] }}</a></td>@endif
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-surface-container-highest p-4 text-[15px]">
            <span class="text-on-surface-variant" role="status" x-text="(people !== null && people < total ? @js($d['count_people']) : @js($d['count'])).replace(':total', total).replace(':people', people)"></span>
            <div x-show="last > 1" class="flex items-center gap-3"><button type="button" @click="go(page - 1)" :disabled="page <= 1" class="h-10 rounded-xl border border-surface-container-highest px-4 font-bold disabled:opacity-40">{{ $d['prev'] }}</button><span class="tabular-nums" x-text="page + ' / ' + last"></span><button type="button" @click="go(page + 1)" :disabled="page >= last" class="h-10 rounded-xl border border-surface-container-highest px-4 font-bold disabled:opacity-40">{{ $d['next'] }}</button></div>
        </div>
    </section>
</main>
@endsection
