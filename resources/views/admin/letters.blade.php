{{-- Papan letak tanda tangan dan stempel di surat resmi (resources/js/studio/letters.js). Isi suratnya mengikuti template panitia dan tidak diubah di sini. --}}
@php $t = trans('asic-studio'); $l = $t['letters']; @endphp
@extends('layouts.portal', ['role' => 'admin', 'roleName' => $t['title'], 'title' => $t['title']])

@section('content')
<style>body { overflow: hidden; }</style>
<div class="studio fixed inset-0 z-[60] flex flex-col bg-[#E7ECE8]" @keydown.window="$event.target.closest('input, textarea, select') || help || studioKey($event)"
    x-data="letterStudio({ layouts: @js($layouts), start: @js($doc), urls: @js($urls), i18n: @js(['docs' => $t['docs'], 'save_failed' => $t['save_failed'], 'copied' => $l['copied'], 'defaults' => $defaults]) })">
    @include('admin.studio._top', ['doc' => $doc])

    <div class="flex min-h-0 flex-1 flex-col-reverse lg:flex-row">
        <aside class="max-h-[44vh] shrink-0 space-y-6 overflow-y-auto bg-white p-5 lg:max-h-none lg:w-[340px] lg:border-r lg:border-[#d5dfd8]">
            <div><h2 class="text-xl font-bold" x-text="i18n.docs[doc]"></h2><p class="mt-1 text-[16px] text-on-surface-variant">{{ $l['lead'] }}</p></div>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-1">
                @foreach(['signature', 'stamp'] as $part)
                    <section class="rounded-2xl p-3 ring-1" :class="sel === '{{ $part }}' ? 'bg-[#F6F1FE] ring-2 ring-[#7c3aed]' : 'ring-[#cfdad2]'">
                        <button type="button" @click="layout.{{ $part }}.visible && (sel = '{{ $part }}')" class="flex w-full items-center gap-3 text-left max-lg:flex-col">
                            <span class="block h-16 w-24 shrink-0 rounded-lg bg-white p-1 ring-1 ring-[#dde6df]"><img :src="url('{{ $part }}')" alt="" class="h-full w-full object-contain" :class="layout.{{ $part }}.visible ? '' : 'opacity-25'"></span>
                            <span><b class="block text-[17px]">{{ $l[$part] }}</b><span class="text-[15px] text-on-surface-variant" x-text="layout.{{ $part }}.visible ? @js($l['shown']) : @js($l['hidden'])"></span></span>
                        </button>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <button type="button" @click="grow('{{ $part }}', 1 / 1.12)" class="st-soft" aria-label="{{ $l['smaller'] }} {{ $l[$part] }}"><span class="material-symbols-outlined" aria-hidden="true">remove</span></button>
                            <button type="button" @click="grow('{{ $part }}', 1.12)" class="st-soft" aria-label="{{ $l['bigger'] }} {{ $l[$part] }}"><span class="material-symbols-outlined" aria-hidden="true">add</span></button>
                            <button type="button" @click="toggle('{{ $part }}')" class="st-soft" x-text="layout.{{ $part }}.visible ? @js($l['hide']) : @js($l['show'])"></button>
                        </div>
                    </section>
                @endforeach
            </div>
            <div>
                <h3 class="font-bold">{{ $l['place'] }}</h3>
                <div class="mt-2 grid grid-cols-3 gap-2">@foreach(['left', 'center', 'right'] as $side)<button type="button" @click="align('{{ $side }}')" :aria-pressed="(layout.align === '{{ $side }}').toString()" :class="layout.align === '{{ $side }}' ? 'ring-[3px] ring-[#0F6238]' : ''" class="rounded-xl bg-[#F1F6F2] p-2 text-[15px] font-bold hover:bg-[#E2ECE5]"><span class="mb-1.5 flex h-12 flex-col justify-end gap-1 rounded bg-white p-1.5 ring-1 ring-[#dde6df]"><i class="h-[3px] w-full bg-[#cfdad2]"></i><i class="h-[3px] w-full bg-[#cfdad2]"></i><i class="h-2.5 w-1/3 bg-[#0A4527] {{ ['left' => '', 'center' => 'mx-auto', 'right' => 'ml-auto'][$side] }}"></i></span>{{ $l['sides'][$side] }}</button>@endforeach</div>
            </div>
            <label class="block font-bold">{{ $l['gap'] }}<input type="range" min="12" max="42" step="1" :value="layout.gap" @pointerdown="remember()" @input="layout.gap = Number($event.target.value); redrawSoon()" class="mt-1.5 w-full accent-[#0A4527]"></label>
            <div class="space-y-1 border-t border-[#dde6df] pt-4 text-[16px] font-bold text-primary">
                <button type="button" @click="flip()" class="flex w-full items-center gap-2.5 rounded-lg px-2 py-2 text-left hover:bg-[#F1F6F2]"><span class="material-symbols-outlined" aria-hidden="true">swap_vert</span><span x-text="layout.stamp_on_top ? @js($l['signature_front']) : @js($l['stamp_front'])"></span></button>
                <button type="button" @click="copyToAll()" class="flex w-full items-center gap-2.5 rounded-lg px-2 py-2 text-left hover:bg-[#F1F6F2]"><span class="material-symbols-outlined" aria-hidden="true">content_copy</span>{{ $l['copy_all'] }}</button>
                <button type="button" @click="resetDoc()" class="flex w-full items-center gap-2.5 rounded-lg px-2 py-2 text-left hover:bg-[#F1F6F2]"><span class="material-symbols-outlined" aria-hidden="true">restart_alt</span>{{ $l['reset'] }}</button>
                <a href="{{ route('portal.admin.signatures') }}" class="flex w-full items-center gap-2.5 rounded-lg px-2 py-2 hover:bg-[#F1F6F2]"><span class="material-symbols-outlined" aria-hidden="true">draw</span>{{ $l['change_images'] }}</a>
            </div>
        </aside>

        <div class="flex min-h-0 min-w-0 flex-1 flex-col">
            <div x-ref="view" class="relative min-h-0 flex-1 overflow-auto p-4 sm:p-8" @pointerdown.self="sel = null">
                <div class="mx-auto" :style="`width:${Math.round(780 * zoom)}px;max-width:${zoom > 1 ? 'none' : '100%'}`">
                    <div x-ref="paper" tabindex="0" aria-label="{{ $l['paper'] }}" class="st-paper relative aspect-[210/297] w-full touch-none select-none bg-white shadow-[0_16px_50px_-14px_rgb(4_23_13/.5)] outline-none">
                        <canvas x-ref="sheet" @pointerdown="sel = null" class="absolute inset-0 h-full w-full" aria-hidden="true"></canvas>
                        <p x-show="loading" class="absolute inset-x-0 top-6 z-30 text-center"><span role="status" class="rounded-full bg-[#06291A] px-5 py-2.5 font-bold text-white">{{ $l['loading'] }}</span></p>
                        <p x-show="failed" style="display: none" role="alert" class="absolute inset-0 grid place-items-center p-8 text-center text-lg font-bold text-error">{{ $l['failed'] }}</p>
                        <div class="pointer-events-none absolute border-2 border-dashed border-[#7c3aed]/35" :style="failed || loading ? 'display:none' : `left:${anchor.x * scale}px;top:${anchor.y * scale}px;width:${80 * scale}px;height:${layout.gap * scale}px`"></div>
                        <template x-for="e in items()" :key="e.id">
                            <div :data-el="e.id" @pointerdown="start($event, e)" :style="box(e)" :class="sel === e.id ? 'outline outline-2 outline-[#7c3aed]' : 'hover:outline hover:outline-2 hover:outline-[#7c3aed]/50'" class="absolute cursor-move">
                                <img :src="url(e.id)" alt="" draggable="false" class="pointer-events-none h-full w-full object-contain">
                                <template x-if="sel === e.id"><span @pointerdown.stop="start($event, e, 'corner')" class="st-corner"></span></template>
                            </div>
                        </template>
                        <template x-if="current && current.visible && ! busyDrag && ! failed"><div class="absolute z-20 flex -translate-x-1/2 items-center rounded-full bg-white p-1 shadow-[0_6px_24px_-6px_rgb(0_0_0/.45)] ring-1 ring-[#d5dfd8]" :style="bar(current)">
                            <button type="button" @click="grow(sel, 1 / 1.12)" class="st-mini" aria-label="{{ $l['smaller'] }}" data-tip="{{ $l['smaller'] }}"><span class="material-symbols-outlined" aria-hidden="true">remove</span></button>
                            <button type="button" @click="grow(sel, 1.12)" class="st-mini" aria-label="{{ $l['bigger'] }}" data-tip="{{ $l['bigger'] }}"><span class="material-symbols-outlined" aria-hidden="true">add</span></button>
                            <button type="button" @click="toggle(sel)" class="st-mini" aria-label="{{ $l['hide'] }}" data-tip="{{ $l['hide'] }}"><span class="material-symbols-outlined" aria-hidden="true">visibility_off</span></button>
                        </div></template>
                        <span class="pointer-events-none absolute inset-y-0 w-px bg-[#e8368f]" :style="guides.x === null ? 'display:none' : `left:${guides.x * scale}px`"></span>
                        <span class="pointer-events-none absolute inset-x-0 h-px bg-[#e8368f]" :style="guides.y === null ? 'display:none' : `top:${guides.y * scale}px`"></span>
                    </div>
                </div>
            </div>
            <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-[#d5dfd8] bg-white px-4 py-2 text-[15px]">
                <button type="button" @click="showSign()" class="st-text"><span class="material-symbols-outlined" aria-hidden="true">my_location</span>{{ $l['show_sign'] }}</button>
                <div class="flex items-center gap-1"><button type="button" @click="zoomBy(-0.25)" class="st-tool" aria-label="{{ $t['zoom_out'] }}"><span class="material-symbols-outlined" aria-hidden="true">zoom_out</span></button><button type="button" @click="zoom = 1" class="h-10 w-14 rounded-lg font-bold tabular-nums hover:bg-[#F1F6F2]" x-text="zoomLabel" aria-label="{{ $t['zoom_fit'] }}">100%</button><button type="button" @click="zoomBy(0.25)" class="st-tool" aria-label="{{ $t['zoom_in'] }}"><span class="material-symbols-outlined" aria-hidden="true">zoom_in</span></button></div>
            </footer>
        </div>
    </div>
    @include('admin.studio._help', ['steps' => $l['steps']])
</div>
@endsection
