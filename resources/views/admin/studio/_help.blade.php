{{-- Cara pakai: muncul sekali saat pertama dibuka, lalu bisa dibuka lagi dari tombol tanda tanya. $steps: [[ikon, judul, isi], ...] --}}
@php $s = trans('asic-studio'); @endphp
<div x-show="help" style="display: none" x-transition.opacity class="fixed inset-0 z-[80] grid place-items-center bg-black/60 p-4" @click.self="help = false" @keydown.escape.window="help = false">
    <section role="dialog" aria-modal="true" aria-label="{{ $s['how'] }}" class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 sm:p-8">
        <h2 class="text-2xl font-bold">{{ $s['how'] }}</h2>
        <ol class="mt-5 grid gap-x-8 gap-y-5 sm:grid-cols-2">
            @foreach($steps as [$icon, $title, $text])
                <li class="flex gap-3.5"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-[#E2ECE5] text-primary"><span class="material-symbols-outlined" aria-hidden="true">{{ $icon }}</span></span><span><b class="block text-[17px]">{{ $title }}</b><span class="text-[16px] text-on-surface-variant">{{ $text }}</span></span></li>
            @endforeach
        </ol>
        <button type="button" @click="help = false" class="mt-7 h-12 w-full rounded-xl bg-primary px-8 text-[17px] font-bold text-white hover:bg-primary-container sm:w-auto">{{ $s['start'] }}</button>
    </section>
</div>
