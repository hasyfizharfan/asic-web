{{-- Jendela atur gambar bersama (resources/js/cropper.js). Dibuka lewat window.asicCrop atau atribut data-crop di input berkas. --}}
@php $c = trans('asic-common.crop'); @endphp
<div x-data="cropper(@js($c))" @asic-crop.window="show($event.detail)" @resize.window="open && fit()" @keydown.escape.window="open && cancel()">
    <div x-show="open" x-cloak class="fixed inset-0 z-[95] flex items-center justify-center bg-black/70 p-0 sm:p-6" role="dialog" aria-modal="true" :aria-label="title">
        <div class="flex h-full w-full max-w-4xl flex-col overflow-hidden bg-white sm:h-[min(820px,94vh)] sm:rounded-2xl">
            <div class="flex items-center justify-between gap-3 px-5 py-4"><h2 class="text-xl font-bold" x-text="title"></h2><button type="button" @click="cancel()" class="icon-btn tip-below tip-end" aria-label="{{ $c['cancel'] }}"><span class="material-symbols-outlined" aria-hidden="true">close</span></button></div>
            <div x-ref="stage" tabindex="0" aria-label="{{ $c['stage'] }}" class="relative min-h-0 flex-1 cursor-grab touch-none select-none overflow-hidden bg-[#14211a] outline-none active:cursor-grabbing"
                @pointerdown="down($event)" @pointermove="move($event)" @pointerup="up($event)" @pointercancel="up($event)" @wheel.prevent="zoomTo(zoom * ($event.deltaY < 0 ? 1.08 : 1 / 1.08))" @keydown="key($event)">
                <img x-show="src" :src="src" alt="" draggable="false" class="absolute left-1/2 top-1/2 max-w-none" :style="style()">
                <div class="pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 shadow-[0_0_0_9999px_rgb(10_20_14/.72)] ring-2 ring-white" :style="`width:${frame.w}px;height:${frame.h}px`" :class="options.contain ? 'bg-[length:20px_20px]' : ''">
                    <span x-show="! touched" class="absolute inset-0 grid place-items-center"><span class="flex items-center gap-2 rounded-full bg-[#06291A]/90 px-5 py-2.5 text-[17px] font-bold text-white"><span class="material-symbols-outlined" aria-hidden="true">open_with</span>{{ $c['drag'] }}</span></span>
                    <span class="absolute inset-y-0 left-1/3 w-px bg-white/35"></span><span class="absolute inset-y-0 left-2/3 w-px bg-white/35"></span><span class="absolute inset-x-0 top-1/3 h-px bg-white/35"></span><span class="absolute inset-x-0 top-2/3 h-px bg-white/35"></span>
                </div>
            </div>
            <div class="space-y-4 px-5 py-4">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                    <div class="flex w-full items-center gap-2 sm:w-auto sm:flex-1"><button type="button" @click="zoomTo(zoom / 1.12)" class="st-soft !w-11 !flex-none" aria-label="{{ $c['smaller'] }}"><span class="material-symbols-outlined" aria-hidden="true">remove</span></button><label class="min-w-0 flex-1"><span class="sr-only">{{ $c['zoom'] }}</span><input type="range" min="0" max="100" x-model="slider" class="w-full accent-[#0A4527]"></label><button type="button" @click="zoomTo(zoom * 1.12)" class="st-soft !w-11 !flex-none" aria-label="{{ $c['bigger'] }}"><span class="material-symbols-outlined" aria-hidden="true">add</span></button></div>
                    <button type="button" @click="rotate()" class="inline-flex h-10 items-center gap-2 rounded-xl border border-surface-container-highest px-4 font-bold hover:border-primary"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">rotate_90_degrees_cw</span>{{ $c['rotate'] }}</button>
                    <button type="button" @click="fit()" class="inline-flex h-10 items-center gap-2 rounded-xl border border-surface-container-highest px-4 font-bold hover:border-primary"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">center_focus_strong</span>{{ $c['reset'] }}</button>
                </div>
                <div x-show="options.free" class="flex flex-wrap gap-2" role="group" aria-label="{{ $c['shape'] }}">
                    @foreach([[0, $c['original']], [1, '1:1'], [1.3333, '4:3'], [1.5, '3:2'], [1.7778, '16:9'], [0.6667, '2:3']] as [$ratio, $label])
                        <button type="button" @click="shape({{ $ratio }})" :class="Math.abs(aspect - ({{ $ratio }} || size.w / size.h)) < 0.01 ? 'border-primary bg-primary text-white' : 'border-surface-container-highest hover:border-primary'" class="h-9 rounded-lg border px-3 text-[15px] font-bold">{{ $label }}</button>
                    @endforeach
                </div>
                <div class="flex items-center justify-between gap-3"><p class="hidden text-[15px] text-on-surface-variant sm:block">{{ $c['hint'] }}</p><div class="ml-auto flex gap-2"><button type="button" @click="cancel()" class="h-11 rounded-xl border border-surface-container-highest px-5 font-bold">{{ $c['cancel'] }}</button><button type="button" @click="apply()" :disabled="busy" class="h-11 rounded-xl bg-primary px-6 font-bold text-white disabled:opacity-60">{{ $c['apply'] }}</button></div></div>
            </div>
        </div>
    </div>
</div>
