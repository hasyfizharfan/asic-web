{{-- Bilah atas papan desain: kembali, pilih dokumen, urungkan, lihat PDF, simpan. $doc = sertifikat | LOA | Penolakan | Invoice | Receipt. --}}
@php $s = trans('asic-studio'); $letters = $doc !== 'certificate'; @endphp
<header class="flex flex-wrap items-center gap-x-1 gap-y-2 bg-[#06291A] px-2 sm:gap-x-3 py-2 text-white sm:px-4">
    <a href="{{ route('portal.admin.dashboard') }}" class="inline-flex h-10 items-center gap-1.5 rounded-lg px-2 text-[15px] font-bold hover:bg-white/10"><span class="material-symbols-outlined text-[21px]" aria-hidden="true">arrow_back</span><span class="max-sm:sr-only">{{ $s['back'] }}</span></a>
    <h1 class="sr-only">{{ $s['title'] }}</h1>
    <nav aria-label="{{ $s['documents'] }}" class="order-last flex w-full gap-1 overflow-x-auto rounded-xl bg-white/10 p-1 text-[15px] font-bold lg:order-none lg:w-auto">
        <a href="{{ route('portal.admin.certificate') }}" @if(! $letters) aria-current="page" @endif class="shrink-0 rounded-lg px-3.5 py-1.5 {{ $letters ? 'text-white/85 hover:bg-white/10' : 'bg-white text-[#06291A]' }}">{{ $s['docs']['certificate'] }}</a>
        @foreach(\App\Support\SignatureLayout::DOCUMENTS as $jenis)
            @if($letters)
                <button type="button" @click="open('{{ $jenis }}')" :aria-pressed="(doc === '{{ $jenis }}').toString()" :class="doc === '{{ $jenis }}' ? 'bg-white text-[#06291A]' : 'text-white/85 hover:bg-white/10'" class="shrink-0 rounded-lg px-3.5 py-1.5">{{ $s['docs'][$jenis] }}</button>
            @else
                <a href="{{ route('portal.admin.letters', ['doc' => $jenis]) }}" class="shrink-0 rounded-lg px-3.5 py-1.5 text-white/85 hover:bg-white/10">{{ $s['docs'][$jenis] }}</a>
            @endif
        @endforeach
    </nav>
    <div class="ml-auto flex items-center sm:gap-1">
        <button type="button" @click="undo()" :disabled="! past.length" class="st-top" data-tip="{{ $s['undo'] }}" aria-label="{{ $s['undo'] }}"><span class="material-symbols-outlined" aria-hidden="true">undo</span></button>
        <button type="button" @click="redo()" :disabled="! future.length" class="st-top" data-tip="{{ $s['redo'] }}" aria-label="{{ $s['redo'] }}"><span class="material-symbols-outlined" aria-hidden="true">redo</span></button>
        <button type="button" @click="help = true" class="st-top" data-tip="{{ $s['how'] }}" aria-label="{{ $s['how'] }}"><span class="material-symbols-outlined" aria-hidden="true">help</span></button>
        <button type="button" @click="preview()" :disabled="previewing" class="ml-1 inline-flex h-10 items-center gap-2 rounded-lg px-2.5 text-[15px] font-bold ring-1 sm:px-3 ring-white/40 hover:bg-white/10 disabled:opacity-60"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span><span class="max-sm:sr-only">{{ $s['preview'] }}</span></button>
        <button type="button" @click="save()" :disabled="saving || ! dirty" :class="dirty ? 'bg-[#E9B41A] text-[#06291A] hover:bg-[#F4C63C]' : 'bg-white/15 text-white'" class="ml-1 inline-flex h-10 items-center gap-2 rounded-lg px-3 text-[15px] font-bold sm:px-4"><span class="material-symbols-outlined text-[20px] max-sm:!hidden" aria-hidden="true" x-text="dirty ? 'save' : 'check'">check</span><span x-text="saving ? @js($s['saving']) : (dirty ? @js($s['save']) : @js($s['is_saved']))">{{ $s['is_saved'] }}</span></button>
    </div>
</header>
