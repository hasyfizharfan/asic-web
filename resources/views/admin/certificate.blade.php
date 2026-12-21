{{-- Papan sertifikat (resources/js/studio/certificate.js): alasnya template unggahan panitia.
     Di sini hanya diatur letak isian peserta, tanda tangan, dan stempel. --}}
@php $t = trans('asic-studio'); $c = $t['certificate']; @endphp
@extends('layouts.portal', ['role' => 'admin', 'roleName' => $t['title'], 'title' => $t['title']])

@section('content')
<style>
    @foreach(['Regular' => [400, 'normal'], 'Bold' => [700, 'normal'], 'Italic' => [400, 'italic'], 'BoldItalic' => [700, 'italic']] as $file => [$weight, $style])
    @font-face { font-family: CarlitoPDF; font-weight: {{ $weight }}; font-style: {{ $style }}; src: url('{{ asset('fonts/carlito/Carlito-'.$file.'.ttf') }}') format('truetype'); }
    @endforeach
    body { overflow: hidden; }
</style>
<div class="studio fixed inset-0 z-[60] flex flex-col bg-[#E7ECE8]" @keydown.window="$event.target.closest('input, textarea, select') || help || studioKey($event)"
    x-data="certificateStudio({ layout: @js($layout), original: @js($original), samples: @js($samples), signers: @js($signers), urls: @js($urls), i18n: @js($c + ['save_failed' => $t['save_failed']]) })">
    @include('admin.studio._top', ['doc' => 'certificate'])

    <div class="flex min-h-0 flex-1 flex-col-reverse lg:flex-row">
        <aside class="max-h-[40vh] shrink-0 space-y-7 overflow-y-auto bg-white p-4 lg:max-h-none lg:w-[350px] lg:border-r lg:border-[#d5dfd8] lg:p-5">
            {{-- 1. Template --}}
            <section>
                <h2 class="text-lg font-bold">{{ $c['template'] }}</h2>
                <label class="mt-2 flex cursor-pointer items-center gap-3.5 rounded-2xl border-2 border-dashed border-[#0F6238]/45 bg-[#F1F6F2] p-3.5 focus-within:ring-2 focus-within:ring-[#0F6238] hover:border-[#0F6238] hover:bg-[#E7F1EA]" :class="uploading ? 'pointer-events-none opacity-60' : ''">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-primary text-white"><span class="material-symbols-outlined" aria-hidden="true">upload_file</span></span>
                    <span><b class="block text-[17px]" x-text="uploading ? i18n.uploading : (layout.template ? i18n.change_template : i18n.upload_template)">{{ $c['upload_template'] }}</b><span class="text-[15px] text-on-surface-variant">{{ $c['template_help'] }}</span></span>
                    <span class="relative"><input type="file" accept="application/pdf,image/png,image/jpeg" class="sr-only" @change="upload($event.target.files[0]); $event.target.value = ''"></span>
                </label>
                <p x-show="! layout.template" class="mt-2 text-[15px] text-on-surface-variant">{{ $c['builtin_note'] }}</p>
                <button type="button" x-show="layout.template" style="display: none" @click="useBuiltIn()" class="mt-1.5 rounded-lg px-1 py-1 text-[15px] font-bold text-primary underline underline-offset-4">{{ $c['use_builtin'] }}</button>
            </section>

            {{-- 2. Isian peserta --}}
            <section>
                <h2 class="text-lg font-bold">{{ $c['fields_title'] }}</h2>
                <p class="text-[15px] text-on-surface-variant">{{ $c['fields_help'] }}</p>
                <div class="mt-2 divide-y divide-[#e3eae5]">
                    @foreach(\App\Support\CertificateLayout::FIELDS as $field)
                        <button type="button" @click="{{ $field === 'name' ? "on('name') ? sel = 'name' : toggle('name')" : "toggle('$field')" }}" :aria-pressed="on('{{ $field }}').toString()" class="flex w-full items-center gap-3 rounded-lg px-1.5 py-2.5 text-left text-[16px] font-bold hover:bg-[#F1F6F2]" :class="sel === '{{ $field }}' ? 'bg-[#F6F1FE]' : ''">
                            <span class="material-symbols-outlined" aria-hidden="true" :class="on('{{ $field }}') ? 'text-[#0F6238]' : 'text-[#8b9a90]'" x-text="on('{{ $field }}') ? 'check_box' : 'check_box_outline_blank'">check_box_outline_blank</span>{{ $c['fields'][$field] }}
                        </button>
                    @endforeach
                </div>
            </section>

            {{-- 3. Tanda tangan --}}
            <section>
                <h2 class="text-lg font-bold">{{ $c['signers_title'] }}</h2>
                <p class="text-[15px] text-on-surface-variant">{{ $c['signers_help'] }}</p>
                <div class="mt-3 space-y-3">
                    @forelse($signers as $signer)
                        <article class="rounded-2xl p-3 ring-1 ring-[#cfdad2]" :class="on('signature-{{ $signer['id'] }}') || on('stamp-{{ $signer['id'] }}') ? 'bg-[#F1F6F2]' : ''">
                            <b class="block text-[16px] leading-snug">{{ $signer['name'] }}</b>
                            @if($signer['title'])<span class="text-[15px] text-on-surface-variant">{{ $signer['title'] }}</span>@endif
                            <div class="mt-2 grid grid-cols-2 gap-2">
                                @foreach(['signature' => true, 'stamp' => $signer['has_stamp']] as $kind => $ready)
                                    @php $id = $kind.'-'.$signer['id']; @endphp
                                    @if($ready)
                                        <button type="button" @click="toggle('{{ $id }}')" :aria-pressed="on('{{ $id }}').toString()" class="rounded-xl bg-white p-2 text-[15px] font-bold ring-1" :class="on('{{ $id }}') ? 'ring-2 ring-[#0F6238]' : 'ring-[#cfdad2] hover:ring-[#0F6238]'">
                                            <img src="{{ $urls['asset'] }}/{{ $id }}?v={{ $signer['version'] }}" alt="" class="mx-auto h-12 w-full object-contain">
                                            <span class="mt-1.5 flex items-center justify-center gap-1.5"><span class="material-symbols-outlined !text-[19px]" aria-hidden="true" :class="on('{{ $id }}') ? 'text-[#0F6238]' : ''" x-text="on('{{ $id }}') ? 'check_circle' : 'add_circle'">add_circle</span>{{ $c[$kind] }}</span>
                                        </button>
                                    @else
                                        <span class="grid place-items-center rounded-xl p-2 text-center text-[14px] text-on-surface-variant ring-1 ring-[#dde6df]">{{ $c['no_stamp'] }}</span>
                                    @endif
                                @endforeach
                            </div>
                        </article>
                    @empty
                        <p class="rounded-xl bg-[#F1F6F2] p-3 text-[15px]">{{ $c['no_signers'] }}</p>
                    @endforelse
                </div>
                <a href="{{ route('portal.admin.signatures') }}" class="mt-3 flex items-center gap-2.5 rounded-xl px-2 py-2.5 text-[16px] font-bold text-primary hover:bg-[#F1F6F2]"><span class="material-symbols-outlined" aria-hidden="true">person_add</span>{{ $c['add_signer'] }}</a>
            </section>
        </aside>

        {{-- Lembar --}}
        <div class="flex min-h-0 min-w-0 flex-1 flex-col">
            <div class="flex min-h-[56px] items-center gap-1 overflow-x-auto border-b border-[#d5dfd8] bg-white px-3 py-1.5" role="toolbar" aria-label="{{ $t['settings'] }}">
                <p x-show="! current" class="whitespace-nowrap text-[15px] text-on-surface-variant sm:text-[16px]">{{ $c['pick_hint'] }}</p>
                <template x-if="current"><div class="flex items-center gap-1">
                    <b class="mr-2 max-w-[260px] shrink-0 truncate text-[16px] max-sm:hidden" x-text="name(sel)"></b>
                    <button type="button" @click="grow(-1)" class="st-tool" data-tip="{{ $c['smaller'] }}" aria-label="{{ $c['smaller'] }}"><span class="material-symbols-outlined" aria-hidden="true">remove</span></button>
                    <template x-if="current?.type === 'text'"><input type="text" inputmode="decimal" :value="current?.size" @change="set('size', Math.max(6, Math.min(90, Number($event.target.value.replace(',', '.')) || current.size)))" aria-label="{{ $c['size'] }}" class="!h-10 !w-14 shrink-0 !px-1 !py-0 text-center font-bold"></template>
                    <button type="button" @click="grow(1)" class="st-tool" data-tip="{{ $c['bigger'] }}" aria-label="{{ $c['bigger'] }}"><span class="material-symbols-outlined" aria-hidden="true">add</span></button>
                    <button type="button" @click="center('x')" class="st-text"><span class="material-symbols-outlined" aria-hidden="true">align_horizontal_center</span>{{ $c['center'] }}</button>
                </div></template>
                <template x-if="current?.type === 'text'"><div class="flex items-center gap-1">
                    <select :value="current?.font" @change="set('font', $event.target.value)" aria-label="{{ $c['font'] }}" class="!h-10 !w-32 shrink-0 !py-0 !pl-3"><option value="carlito">Calibri</option><option value="times">Times</option></select>
                    <button type="button" @click="set('bold', ! current.bold)" :aria-pressed="String(current?.bold)" :class="current?.bold ? 'is-on' : ''" class="st-tool" data-tip="{{ $c['bold'] }}" aria-label="{{ $c['bold'] }}"><span class="material-symbols-outlined" aria-hidden="true">format_bold</span></button>
                    <button type="button" @click="set('italic', ! current.italic)" :aria-pressed="String(current?.italic)" :class="current?.italic ? 'is-on' : ''" class="st-tool" data-tip="{{ $c['italic'] }}" aria-label="{{ $c['italic'] }}"><span class="material-symbols-outlined" aria-hidden="true">format_italic</span></button>
                    <button type="button" @click="cycleAlign()" class="st-tool" data-tip="{{ $c['align'] }}" aria-label="{{ $c['align'] }}"><span class="material-symbols-outlined" aria-hidden="true" x-text="'format_align_' + (current?.align || 'left')"></span></button>
                    <label class="st-tool relative" data-tip="{{ $c['color'] }}"><span class="h-6 w-6 rounded-full ring-2 ring-[#9aaa9e]" :style="`background:${current?.color}`"></span><span class="sr-only">{{ $c['color'] }}</span><input type="color" :value="current?.color" @change="set('color', $event.target.value.toUpperCase())" class="absolute inset-0 h-full w-full cursor-pointer opacity-0"></label>
                </div></template>
                <template x-if="current?.type === 'image'"><button type="button" @click="front()" class="st-text"><span class="material-symbols-outlined" aria-hidden="true">flip_to_front</span>{{ $c['stack'] }}</button></template>
                <button type="button" x-show="current && sel !== 'name'" style="display: none" @click="remove()" class="st-text text-error"><span class="material-symbols-outlined" aria-hidden="true">delete</span>{{ $c['remove'] }}</button>
            </div>

            <div class="st-view relative min-h-0 flex-1 overflow-auto p-2 sm:p-8" @pointerdown.self="sel = null" @dragover.prevent="dropping = true" @dragleave.self="dropping = false" @drop.prevent="drop($event)">
                <div class="mx-auto" :style="`--st-ratio:${layout.width / layout.height};width:calc(var(--st-fit) * ${zoom})`">
                    <div x-ref="paper" tabindex="0" aria-label="{{ $c['paper'] }}" @pointerdown.self="sel = null" class="st-paper relative w-full touch-none select-none bg-white shadow-[0_16px_50px_-14px_rgb(4_23_13/.5)] outline-none" :style="`aspect-ratio:${layout.width} / ${layout.height}`">
                        <div class="pointer-events-none absolute inset-0 overflow-hidden">
                            <template x-if="layout.template"><img :src="url(layout.template)" alt="" draggable="false" class="absolute inset-0 h-full w-full"></template>
                            <div class="absolute" :style="frame(8, 0.9)"></div><div class="absolute" :style="frame(10, 0.35)"></div>
                        </div>
                        <template x-for="e in layout.elements" :key="e.id">
                            <div :data-el="e.id" @pointerdown="start($event, e)" :style="box(e)" :class="e.locked ? 'pointer-events-none' : (sel === e.id ? 'cursor-move outline outline-2 outline-[#7c3aed]' : 'cursor-move outline-dashed outline-1 outline-[#7c3aed]/50 hover:outline-2')" class="absolute">
                                <template x-if="e.type === 'text'"><span class="pointer-events-none block break-words" :class="[text(e) ? '' : 'opacity-40', e.id === 'paper_title' || e.locked ? '' : 'whitespace-nowrap']" x-text="text(e) || name(e.id)"></span></template>
                                <template x-if="e.type === 'image'"><img :src="url(e.source)" alt="" draggable="false" class="pointer-events-none h-full w-full object-contain"></template>
                                <template x-if="sel === e.id"><span>
                                    <template x-if="e.type === 'text'"><span><span @pointerdown.stop="start($event, e, 'left')" class="st-side -left-[6px]"></span><span @pointerdown.stop="start($event, e, 'right')" class="st-side -right-[6px]"></span></span></template>
                                    <span @pointerdown.stop="start($event, e, 'corner')" class="st-corner" title="{{ $c['drag_corner'] }}"></span>
                                </span></template>
                            </div>
                        </template>
                        <span class="pointer-events-none absolute inset-y-0 w-px bg-[#e8368f]" :style="guides.x === null ? 'display:none' : `left:${guides.x * scale}px`"></span>
                        <span class="pointer-events-none absolute inset-x-0 h-px bg-[#e8368f]" :style="guides.y === null ? 'display:none' : `top:${guides.y * scale}px`"></span>
                        <div x-show="uploading" style="display: none" class="absolute inset-0 z-30 grid place-items-center bg-white/80 text-xl font-bold" role="status">{{ $c['uploading'] }}</div>
                        <div x-show="dropping" style="display: none" class="pointer-events-none absolute inset-0 z-30 grid place-items-center bg-[#0A4527]/85 text-2xl font-bold text-white">{{ $c['drop'] }}</div>
                    </div>
                </div>
            </div>

            <footer class="flex items-center justify-between gap-1 border-t border-[#d5dfd8] bg-white px-2 py-2 text-[15px] sm:px-4">
                <div class="flex items-center gap-2"><span class="font-bold max-sm:sr-only">{{ $c['sample'] }}</span><div class="flex rounded-lg bg-[#E7ECE8] p-1 font-bold" role="group" aria-label="{{ $c['sample'] }}">@foreach($c['samples'] as $who => $label)<button type="button" @click="sample = '{{ $who }}'" :aria-pressed="(sample === '{{ $who }}').toString()" :class="sample === '{{ $who }}' ? 'bg-white shadow-sm' : 'text-on-surface-variant'" class="h-8 whitespace-nowrap rounded-md px-2 sm:px-3">{{ $label }}</button>@endforeach</div></div>
                <div class="flex items-center gap-1"><button type="button" @click="zoomBy(-0.25)" class="st-tool" aria-label="{{ $t['zoom_out'] }}"><span class="material-symbols-outlined" aria-hidden="true">zoom_out</span></button><button type="button" @click="zoom = 1" class="h-10 w-11 rounded-lg font-bold tabular-nums hover:bg-[#F1F6F2] sm:w-14" x-text="zoomLabel" aria-label="{{ $t['zoom_fit'] }}">100%</button><button type="button" @click="zoomBy(0.25)" class="st-tool" aria-label="{{ $t['zoom_in'] }}"><span class="material-symbols-outlined" aria-hidden="true">zoom_in</span></button></div>
            </footer>
        </div>
    </div>
    @include('admin.studio._help', ['steps' => $c['steps']])
</div>
@endsection
