{{-- Papan desain sertifikat (resources/js/certificate-designer.js). --}}
@php $t = trans('asic-certificate'); @endphp
@extends('layouts.portal', ['role' => 'admin', 'roleName' => $t['title'], 'title' => $t['title']])

@section('content')
<style>
    @foreach(['Regular' => [400, 'normal'], 'Bold' => [700, 'normal'], 'Italic' => [400, 'italic'], 'BoldItalic' => [700, 'italic']] as $file => [$weight, $style])
    @font-face { font-family: CarlitoPDF; font-weight: {{ $weight }}; font-style: {{ $style }}; src: url('{{ asset('fonts/carlito/Carlito-'.$file.'.ttf') }}') format('truetype'); }
    @endforeach
    .cert-paper { font-size-adjust: none; }
</style>
<main class="space-y-5" x-data="certificateDesigner({ layout: @js($layout), samples: @js($samples), urls: @js($urls), i18n: @js($t) })">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div><h1 class="font-bold">{{ $t['title'] }}</h1><p class="mt-1 text-[16px] text-on-surface-variant">{{ $t['lead'] }}</p></div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="undo()" :disabled="! past.length" class="icon-btn disabled:opacity-35" aria-label="{{ $t['undo'] }}"><span class="material-symbols-outlined" aria-hidden="true">undo</span></button>
            <button type="button" @click="redo()" :disabled="! future.length" class="icon-btn disabled:opacity-35" aria-label="{{ $t['redo'] }}"><span class="material-symbols-outlined" aria-hidden="true">redo</span></button>
            <button type="button" @click="preview()" :disabled="previewing" class="inline-flex h-11 items-center gap-2 rounded-xl border border-primary px-5 font-bold text-primary hover:bg-[#E2ECE5] disabled:opacity-60"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>{{ $t['preview'] }}</button>
            <button type="button" @click="save()" :disabled="saving || ! dirty" class="h-11 rounded-xl bg-primary px-6 font-bold text-white hover:bg-primary-container disabled:opacity-50" x-text="saving ? i18n.saving : (dirty ? i18n.save : i18n.is_saved)">{{ $t['save'] }}</button>
        </div>
    </header>

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_330px]">
        <div class="space-y-3">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="addText()" class="inline-flex h-10 items-center gap-2 rounded-xl border border-surface-container-highest bg-surface-container-lowest px-4 font-bold hover:border-primary"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">title</span>{{ $t['add_text'] }}</button>
                <label class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-xl border border-surface-container-highest bg-surface-container-lowest px-4 font-bold hover:border-primary focus-within:border-primary"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">add_photo_alternate</span><span x-text="uploading ? i18n.uploading : i18n.add_image">{{ $t['add_image'] }}</span><input type="file" accept="image/png,image/jpeg" class="sr-only" @change="upload($event, 'image')"></label>
                <label class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-xl border border-surface-container-highest bg-surface-container-lowest px-4 font-bold hover:border-primary focus-within:border-primary"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">wallpaper</span>{{ $t['background'] }}<input type="file" accept="image/png,image/jpeg" class="sr-only" @change="upload($event, 'background')"></label>
                <button type="button" x-show="layout.background" @click="remember(); layout.background = null" class="h-10 px-2 font-bold text-error hover:underline">{{ $t['background_remove'] }}</button>
                <div class="ml-auto flex rounded-xl bg-surface-container-high p-1 text-[15px] font-bold" role="group" aria-label="{{ $t['sample'] }}">
                    @foreach(['presenter', 'listener'] as $who)<button type="button" @click="sample = '{{ $who }}'" :aria-pressed="(sample === '{{ $who }}').toString()" :class="sample === '{{ $who }}' ? 'bg-white shadow-sm' : 'text-on-surface-variant'" class="h-8 rounded-lg px-3">{{ $t['samples'][$who] }}</button>@endforeach
                </div>
            </div>

            <div x-ref="paper" tabindex="0" aria-label="{{ $t['paper'] }}" @keydown="key($event)" @pointerdown.self="sel = null" class="cert-paper relative aspect-[297/210] w-full touch-none select-none overflow-hidden bg-white shadow-[0_10px_40px_-12px_rgb(4_23_13/.45)] outline-none ring-1 ring-[#b9c6bd]">
                <template x-if="layout.background"><img :src="url(layout.background)" alt="" draggable="false" class="pointer-events-none absolute inset-0 h-full w-full"></template>
                <div x-show="layout.frame.style !== 'none'" class="pointer-events-none absolute" :style="frame(0, layout.frame.style === 'double' ? 0.9 : 0.7)"></div>
                <div x-show="layout.frame.style === 'double'" class="pointer-events-none absolute" :style="frame(2, 0.35)"></div>
                <template x-for="e in layout.elements" :key="e.id">
                    <div x-show="e.visible" :data-el="e.id" @pointerdown="start($event, e)" :style="box(e)" :class="sel === e.id ? 'outline outline-2 outline-[#1a73e8]' : 'hover:outline hover:outline-1 hover:outline-[#1a73e8]/60'" class="absolute cursor-move">
                        <template x-if="e.type === 'text'"><span class="pointer-events-none block whitespace-pre-line break-words" :class="text(e) ? '' : 'opacity-35'" x-text="text(e) || e.text"></span></template>
                        <template x-if="e.type === 'image'"><img :src="url(e.source)" alt="" draggable="false" class="pointer-events-none h-full w-full object-contain" @@error="$el.replaceWith(Object.assign(document.createElement('span'), { className: 'pointer-events-none grid h-full w-full place-items-center border border-dashed border-[#9aaa9e] text-center text-[12px] text-[#4A584F]', textContent: i18n.missing[e.source] || i18n.image }))"></template>
                        <template x-if="sel === e.id"><span>
                            <span x-show="e.type === 'text'" @pointerdown.stop="start($event, e, 'left')" class="absolute -left-[7px] top-1/2 h-6 w-3 -translate-y-1/2 cursor-ew-resize rounded-full border-2 border-white bg-[#1a73e8]"></span>
                            <span x-show="e.type === 'text'" @pointerdown.stop="start($event, e, 'right')" class="absolute -right-[7px] top-1/2 h-6 w-3 -translate-y-1/2 cursor-ew-resize rounded-full border-2 border-white bg-[#1a73e8]"></span>
                            <span x-show="e.type === 'image'" @pointerdown.stop="start($event, e, 'corner')" class="absolute -bottom-2 -right-2 h-4 w-4 cursor-nwse-resize rounded-full border-2 border-white bg-[#1a73e8]"></span>
                        </span></template>
                    </div>
                </template>
                <span x-show="guides.x !== null" class="pointer-events-none absolute inset-y-0 w-px bg-[#e8368f]" :style="`left:${guides.x * scale}px`"></span>
                <span x-show="guides.y !== null" class="pointer-events-none absolute inset-x-0 h-px bg-[#e8368f]" :style="`top:${guides.y * scale}px`"></span>
            </div>
            <p class="text-[15px] text-on-surface-variant">{{ $t['hint'] }}</p>
        </div>

        <aside class="space-y-4 xl:sticky xl:top-24">
            {{-- Pengaturan elemen terpilih --}}
            <section x-show="current" style="display: none" class="space-y-4 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5">
                <div class="flex items-center justify-between gap-2"><h2 class="min-w-0 truncate text-lg font-bold" x-text="current ? name(current) : ''"></h2><div class="flex shrink-0">
                    <button type="button" @click="duplicate()" class="icon-btn" aria-label="{{ $t['duplicate'] }}"><span class="material-symbols-outlined" aria-hidden="true">content_copy</span></button>
                    <button type="button" @click="remove()" class="icon-btn icon-btn-danger tip-end" aria-label="{{ $t['delete'] }}"><span class="material-symbols-outlined" aria-hidden="true">delete</span></button>
                </div></div>
                <template x-if="current?.type === 'text'"><div class="space-y-4">
                    <label class="block text-[15px] font-bold">{{ $t['text'] }}<textarea x-ref="textarea" rows="3" maxlength="600" :value="current.text" @focus="remember()" @input="current.text = $event.target.value" class="mt-1 w-full"></textarea></label>
                    <details class="group"><summary class="cursor-pointer text-[15px] font-bold text-primary">{{ $t['insert'] }}</summary><div class="mt-2 flex flex-wrap gap-1.5">@foreach($t['tokens'] as $token => $label)<button type="button" @click="insert('{{ $token }}')" class="rounded-lg bg-[#E2ECE5] px-2.5 py-1 text-[14px] font-bold text-primary hover:bg-[#C6D9CC]">{{ $label }}</button>@endforeach</div></details>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="text-[15px] font-bold">{{ $t['size'] }}<input type="number" min="6" max="90" step="0.5" :value="current.size" @change="set('size', Number($event.target.value) || 14)" class="mt-1 w-full"></label>
                        <label class="text-[15px] font-bold">{{ $t['font'] }}<select :value="current.font" @change="set('font', $event.target.value)" class="mt-1 w-full"><option value="carlito">Calibri</option><option value="times">Times</option></select></label>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" @click="set('bold', ! current.bold)" :aria-pressed="current.bold.toString()" :class="current.bold ? 'bg-primary text-white' : 'bg-surface-container-high'" class="grid h-10 w-10 place-items-center rounded-lg" aria-label="{{ $t['bold'] }}"><span class="material-symbols-outlined" aria-hidden="true">format_bold</span></button>
                        <button type="button" @click="set('italic', ! current.italic)" :aria-pressed="current.italic.toString()" :class="current.italic ? 'bg-primary text-white' : 'bg-surface-container-high'" class="grid h-10 w-10 place-items-center rounded-lg" aria-label="{{ $t['italic'] }}"><span class="material-symbols-outlined" aria-hidden="true">format_italic</span></button>
                        <span class="mx-1 h-6 w-px bg-surface-container-highest"></span>
                        @foreach(['left', 'center', 'right'] as $align)<button type="button" @click="set('align', '{{ $align }}')" :aria-pressed="(current.align === '{{ $align }}').toString()" :class="current.align === '{{ $align }}' ? 'bg-primary text-white' : 'bg-surface-container-high'" class="grid h-10 w-10 place-items-center rounded-lg" aria-label="{{ $t['align'][$align] }}"><span class="material-symbols-outlined" aria-hidden="true">format_align_{{ $align }}</span></button>@endforeach
                        <label class="ml-auto"><span class="sr-only">{{ $t['color'] }}</span><input type="color" :value="current.color" @change="set('color', $event.target.value)" class="h-10 w-12 cursor-pointer !p-1"></label>
                    </div>
                    <label class="block text-[15px] font-bold">{{ $t['spacing'] }}<input type="range" min="0" max="6" step="0.1" :value="current.spacing" @pointerdown="remember()" @input="current.spacing = Number($event.target.value)" class="mt-1 w-full accent-[#0A4527]"></label>
                </div></template>
                <template x-if="current?.type === 'image'"><label class="block text-[15px] font-bold">{{ $t['opacity'] }}<input type="range" min="0.1" max="1" step="0.05" :value="current.opacity ?? 1" @pointerdown="remember()" @input="current.opacity = Number($event.target.value)" class="mt-1 w-full accent-[#0A4527]"></label></template>
                <template x-if="current"><div class="space-y-3 border-t border-surface-container-high pt-4">
                    <div class="grid grid-cols-3 gap-2">@foreach(['x', 'y', 'w'] as $k)<label class="text-[14px] font-bold">{{ $t['position'][$k] }}<input type="number" step="0.5" :value="current.{{ $k }}" @change="set('{{ $k }}', Number($event.target.value) || 0)" class="mt-1 w-full !px-2"></label>@endforeach</div>
                    <div class="flex flex-wrap gap-2 text-[15px] font-bold">
                        <button type="button" @click="center('x')" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-surface-container-high px-3"><span class="material-symbols-outlined text-[19px]" aria-hidden="true">align_horizontal_center</span>{{ $t['center_x'] }}</button>
                        <button type="button" @click="order(1)" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-surface-container-high px-3"><span class="material-symbols-outlined text-[19px]" aria-hidden="true">flip_to_front</span>{{ $t['front'] }}</button>
                        <button type="button" @click="order(-1)" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-surface-container-high px-3"><span class="material-symbols-outlined text-[19px]" aria-hidden="true">flip_to_back</span>{{ $t['back'] }}</button>
                    </div>
                </div></template>
            </section>

            <section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5">
                <h2 class="text-lg font-bold">{{ $t['parts'] }}</h2>
                <ul class="mt-2 max-h-[340px] overflow-y-auto">
                    <template x-for="e in layout.elements" :key="'l' + e.id">
                        <li class="flex items-center gap-1 rounded-lg" :class="sel === e.id ? 'bg-[#E8F0FE]' : 'hover:bg-surface-container-low'">
                            <button type="button" @click="sel = e.id" class="flex min-w-0 flex-1 items-center gap-2.5 px-2.5 py-2 text-left text-[16px]" :class="e.visible ? '' : 'text-on-surface-variant line-through'"><span class="material-symbols-outlined text-[19px]" aria-hidden="true" x-text="e.type === 'text' ? 'title' : 'image'"></span><span class="truncate" x-text="name(e)"></span></button>
                            <button type="button" @click="remember(); e.visible = ! e.visible" class="grid h-9 w-9 shrink-0 place-items-center rounded-lg hover:bg-surface-container-high" :aria-label="(e.visible ? i18n.hide : i18n.show) + ' ' + name(e)"><span class="material-symbols-outlined text-[20px]" aria-hidden="true" x-text="e.visible ? 'visibility' : 'visibility_off'"></span></button>
                        </li>
                    </template>
                </ul>
                <div class="mt-3 flex flex-wrap gap-1.5 border-t border-surface-container-high pt-3">@foreach($t['sources'] as $source => $label)<button type="button" x-show="! layout.elements.some(e => e.source === '{{ $source }}')" @click="addBuiltIn('{{ $source }}')" class="rounded-lg bg-[#E2ECE5] px-3 py-1.5 text-[15px] font-bold text-primary hover:bg-[#C6D9CC]">+ {{ $label }}</button>@endforeach</div>
            </section>

            <section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-5">
                <h2 class="text-lg font-bold">{{ $t['frame'] }}</h2>
                <div class="mt-3 flex items-center gap-3"><select :value="layout.frame.style" @change="remember(); layout.frame.style = $event.target.value" aria-label="{{ $t['frame'] }}" class="min-w-0 flex-1">@foreach($t['frames'] as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select><input type="color" :value="layout.frame.color" @change="remember(); layout.frame.color = $event.target.value" aria-label="{{ $t['color'] }}" class="h-11 w-12 shrink-0 cursor-pointer !p-1"></div>
                <label class="mt-3 block text-[15px] font-bold">{{ $t['inset'] }}<input type="range" min="0" max="30" step="0.5" :value="layout.frame.inset" @pointerdown="remember()" @input="layout.frame.inset = Number($event.target.value)" class="mt-1 w-full accent-[#0A4527]"></label>
            </section>
            <p class="text-[15px] text-on-surface-variant">{{ $t['note'] }} <button type="button" @click="reset()" class="font-bold text-primary underline underline-offset-4 hover:no-underline">{{ $t['reset'] }}</button></p>
        </aside>
    </div>
</main>
@endsection
