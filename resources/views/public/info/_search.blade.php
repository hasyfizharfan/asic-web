{{-- Kotak cari halaman informasi: saran langsung saat mengetik, Enter membuka semua hasil. --}}
@php $X = trans('asic-info.search'); @endphp
<form action="{{ route('public.search') }}" method="GET" role="search" class="relative {{ $class ?? 'max-w-xl' }}" x-data="{
        q: @js($q ?? ''), items: [], open: false, at: -1, timer: null, seq: 0,
        type() { clearTimeout(this.timer); this.at = -1; if (this.q.trim().length < 2) { this.items = []; this.open = false; return; } this.timer = setTimeout(() => this.load(), 180); },
        async load() { const run = ++this.seq; const r = await window.asicApi.get('{{ route('public.search', [], false) }}', { q: this.q }); if (run !== this.seq || !r.ok) return; this.items = r.data.data; this.open = true; },
        move(d) { if (!this.items.length) return; this.open = true; this.at = (this.at + d + this.items.length) % this.items.length; },
        enter(e) { if (this.at >= 0 && this.items[this.at]) { e.preventDefault(); window.location.assign(this.items[this.at].url); } }
    }" @click.outside="open = false" @keydown.escape="open = false">
    <label><span class="sr-only">{{ $X['label'] }}</span>
        <span class="material-symbols-outlined pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-[#4A584F]" aria-hidden="true">search</span>
        <input type="search" name="q" x-model="q" value="{{ $q ?? '' }}" maxlength="80" placeholder="{{ $X['placeholder'] }}" autocomplete="off" role="combobox" aria-expanded="false" :aria-expanded="open.toString()" aria-controls="info-search-list"
            @input="type()" @focus="items.length && (open = true)" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter="enter($event)"
            class="h-[52px] w-full rounded-full border border-[#8fa196] bg-white pl-12 pr-5 text-[17px] text-[#182820]">
    </label>
    <div id="info-search-list" x-show="open" style="display: none" class="absolute inset-x-0 top-[60px] z-30 overflow-hidden rounded-[18px] bg-white text-[#182820] shadow-[0_24px_60px_-20px_rgb(4_23_13/.6)] ring-1 ring-[#cfdad2]">
        <template x-for="(item, i) in items" :key="item.url + i"><a :href="item.url" class="block px-5 py-3" :class="at === i ? 'bg-[#E2ECE5]' : 'hover:bg-[#EEF4F0]'"><span class="block font-bold leading-snug" x-text="item.title"></span><span class="text-[15px] text-[#4A584F]" x-text="item.page"></span></a></template>
        <p x-show="! items.length" class="px-5 py-4 text-[16px] text-[#3b4a40]">{{ $X['none_short'] }}</p>
        <button type="submit" x-show="items.length" class="block w-full border-t border-[#dde6df] px-5 py-3 text-left font-bold text-[#0A4527] hover:bg-[#EEF4F0]">{{ $X['see_all'] }}</button>
    </div>
</form>
