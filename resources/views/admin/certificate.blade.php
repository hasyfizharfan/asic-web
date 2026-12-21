{{-- Papan desain sertifikat layar penuh (resources/js/studio/certificate.js). Susunannya sengaja mirip aplikasi desain yang umum dipakai:
     pilihan di kiri, lembar di tengah, pengaturan bagian terpilih di atas lembar. --}}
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
    x-data="certificateStudio({ layout: @js($layout), original: @js($original), samples: @js($samples), urls: @js($urls), i18n: @js($c + ['save_failed' => $t['save_failed'], 'tokens' => $c['tokens']]) })">
    @include('admin.studio._top', ['doc' => 'certificate'])

    <div class="flex min-h-0 flex-1 flex-col-reverse lg:flex-row">
        {{-- Pilihan --}}
        <nav aria-label="{{ $t['tools'] }}" class="flex shrink-0 justify-between gap-1 overflow-x-auto bg-white p-1.5 lg:w-[88px] lg:flex-col lg:justify-start lg:border-r lg:border-[#d5dfd8]">
            @foreach(['designs' => 'dashboard_customize', 'text' => 'title', 'elements' => 'interests', 'uploads' => 'cloud_upload', 'background' => 'wallpaper', 'layers' => 'layers'] as $key => $icon)
                <button type="button" @click="tab = '{{ $key }}'" :aria-pressed="(tab === '{{ $key }}').toString()" :class="tab === '{{ $key }}' ? 'bg-[#E2ECE5] text-[#0A4527]' : 'text-[#3b4a40] hover:bg-[#F1F6F2]'" class="flex min-w-[58px] flex-1 flex-col items-center gap-0.5 rounded-xl px-1 py-2 text-[13px] font-bold lg:flex-none lg:py-3"><span class="material-symbols-outlined !text-[25px]" aria-hidden="true">{{ $icon }}</span>{{ $c['tabs'][$key] }}</button>
            @endforeach
        </nav>
        <aside class="max-h-[27vh] shrink-0 overflow-y-auto bg-white p-4 lg:max-h-none lg:w-[300px] lg:border-r lg:border-[#d5dfd8]">
            {{-- Desain siap pakai --}}
            <section x-show="tab === 'designs'">
                <h2 class="text-lg font-bold">{{ $c['designs_title'] }}</h2><p class="mt-0.5 text-[15px] text-on-surface-variant">{{ $c['designs_help'] }}</p>
                <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-1">
                    <template x-for="d in designs" :key="d.key">
                        <button type="button" @click="applyDesign(d)" class="group text-left">
                            <span class="relative block w-full max-w-[268px] overflow-hidden rounded-lg bg-white ring-1 ring-[#b9c6bd] transition group-hover:ring-[3px] group-hover:ring-[#0F6238]" :style="`aspect-ratio:297/210;background:${d.layout.paper}`" x-data="{ s: 0.9 }" x-init="new ResizeObserver(() => s = $el.clientWidth / 297).observe($el)" aria-hidden="true">
                                <span class="absolute" :style="frame(0, 0.9, d.layout, s)"></span><span class="absolute" :style="frame(2, 0.35, d.layout, s)"></span>
                                <template x-for="e in d.layout.elements" :key="e.id"><span class="absolute block" :style="box(e, s)"><template x-if="e.type === 'text'"><span class="block whitespace-pre-line" x-text="text(e, presenterValues)"></span></template><template x-if="e.type === 'image'"><img :src="url(e.source)" alt="" class="h-full w-full object-contain" loading="lazy"></template></span></template>
                            </span>
                            <span class="mt-1 block text-[15px] font-bold" x-text="d.name"></span>
                        </button>
                    </template>
                </div>
            </section>
            {{-- Teks --}}
            <section x-show="tab === 'text'" style="display: none">
                <h2 class="text-lg font-bold">{{ $c['text_title'] }}</h2>
                <div class="mt-3 space-y-2">
                    <button type="button" @click="addText('heading')" class="block w-full rounded-xl bg-[#F1F6F2] px-4 py-3 text-left text-2xl font-bold hover:bg-[#E2ECE5]">{{ $c['add_heading'] }}</button>
                    <button type="button" @click="addText('subheading')" class="block w-full rounded-xl bg-[#F1F6F2] px-4 py-3 text-left text-lg font-bold hover:bg-[#E2ECE5]">{{ $c['add_subheading'] }}</button>
                    <button type="button" @click="addText('body')" class="block w-full rounded-xl bg-[#F1F6F2] px-4 py-3 text-left text-[15px] hover:bg-[#E2ECE5]">{{ $c['add_body'] }}</button>
                </div>
                <h3 class="mt-6 font-bold">{{ $c['auto_title'] }}</h3><p class="mt-0.5 text-[15px] text-on-surface-variant">{{ $c['auto_help'] }}</p>
                <div class="mt-3 flex flex-wrap gap-2">@foreach($c['tokens'] as $token => $label)<button type="button" @click="addToken('{{ $token }}')" class="inline-flex items-center gap-1 rounded-full bg-[#FEF6D8] py-1.5 pl-2 pr-3.5 text-[15px] font-bold text-[#5c4700] ring-1 ring-[#E9B41A]/60 hover:bg-[#fbe9a8]"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>{{ $label }}</button>@endforeach</div>
            </section>
            {{-- Elemen --}}
            <section x-show="tab === 'elements'" style="display: none">
                <h2 class="text-lg font-bold">{{ $c['official'] }}</h2>
                <div class="mt-3 grid grid-cols-3 gap-2 lg:grid-cols-2">
                    @foreach($c['sources'] as $source => $label)
                        <button type="button" @click="addBuiltIn('{{ $source }}')" class="rounded-xl bg-[#F1F6F2] p-2.5 text-[15px] font-bold leading-tight hover:bg-[#E2ECE5]"><span class="mb-1.5 block h-[72px] rounded-lg bg-white p-1.5"><img :src="url('{{ $source }}')" alt="" class="h-full w-full object-contain" @@error="$el.replaceWith(Object.assign(document.createElement('span'), { className: 'text-[13px] font-normal text-[#4A584F]', textContent: @js($c['not_uploaded']) }))"></span>{{ $label }}</button>
                    @endforeach
                </div>
                <p class="mt-2 text-[15px] text-on-surface-variant">{{ $c['official_help'] }} <a href="{{ route('portal.admin.signatures') }}" class="font-bold text-primary underline">{{ $c['official_link'] }}</a></p>
                <h3 class="mt-6 font-bold">{{ $c['shapes_title'] }}</h3>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    @foreach(['rect' => 'h-7 w-11', 'circle' => 'h-9 w-9 rounded-full', 'line' => 'h-[3px] w-12'] as $shape => $class)<button type="button" @click="addShape('{{ $shape }}')" class="rounded-xl bg-[#F1F6F2] p-2 text-[14px] font-bold hover:bg-[#E2ECE5]"><span class="grid h-12 place-items-center"><span class="block bg-[#0A4527] {{ $class }}"></span></span>{{ $c['shapes'][$shape] }}</button>@endforeach
                </div>
            </section>
            {{-- Unggahan --}}
            <section x-show="tab === 'uploads'" style="display: none">
                <h2 class="text-lg font-bold">{{ $c['uploads_title'] }}</h2>
                <label class="mt-3 flex cursor-pointer flex-col items-center gap-1.5 rounded-xl border-2 border-dashed border-[#9aaa9e] px-4 py-8 text-center hover:border-primary focus-within:border-primary"><span class="material-symbols-outlined text-[36px] text-primary" aria-hidden="true">add_photo_alternate</span><b x-text="uploading ? @js($c['uploading']) : @js($c['add_image'])">{{ $c['add_image'] }}</b><span class="text-[15px] text-on-surface-variant">{{ $c['upload_help'] }}</span><input type="file" accept="image/png,image/jpeg" class="sr-only" @change="upload($event.target.files[0]); $event.target.value = ''"></label>
            </section>
            {{-- Latar --}}
            <section x-show="tab === 'background'" style="display: none">
                <h2 class="text-lg font-bold">{{ $c['background'] }}</h2>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach(['#FFFFFF', '#FBF6E9', '#F1F6F2', '#E9F6EE', '#FEF6D8', '#EAF1FB'] as $hex)<button type="button" @click="remember(); layout.paper = '{{ $hex }}'" :class="layout.paper === '{{ $hex }}' ? 'ring-[3px] ring-[#0F6238]' : 'ring-1 ring-[#9aaa9e]'" class="h-11 w-11 rounded-full" style="background: {{ $hex }}" aria-label="{{ $c['color'] }} {{ $hex }}"></button>@endforeach
                    <label class="relative grid h-11 w-11 cursor-pointer place-items-center rounded-full bg-[conic-gradient(red,yellow,lime,cyan,blue,magenta,red)]"><span class="sr-only">{{ $c['other_color'] }}</span><input type="color" :value="layout.paper" @change="remember(); layout.paper = $event.target.value.toUpperCase()" class="absolute inset-0 h-full w-full cursor-pointer opacity-0"></label>
                </div>
                <label class="mt-4 flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#F1F6F2] px-4 py-3 font-bold hover:bg-[#E2ECE5] focus-within:ring-2 focus-within:ring-primary"><span class="material-symbols-outlined" aria-hidden="true">image</span>{{ $c['background_image'] }}<input type="file" accept="image/png,image/jpeg" class="sr-only" @change="upload($event.target.files[0], 'background'); $event.target.value = ''"></label>
                <button type="button" x-show="layout.background" @click="remember(); layout.background = null" class="mt-2 w-full py-2 font-bold text-error hover:underline">{{ $c['background_remove'] }}</button>
                <h3 class="mt-6 font-bold">{{ $c['frame'] }}</h3>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    @foreach(['none' => '', 'line' => 'border-2 border-[#0A4527]', 'double' => 'border-[5px] border-double border-[#0A4527]'] as $style => $class)<button type="button" @click="remember(); layout.frame.style = '{{ $style }}'" :class="layout.frame.style === '{{ $style }}' ? 'ring-[3px] ring-[#0F6238]' : ''" class="rounded-xl bg-[#F1F6F2] p-2 text-[14px] font-bold hover:bg-[#E2ECE5]"><span class="mb-1.5 block h-11 bg-white {{ $class }}"></span>{{ $c['frames'][$style] }}</button>@endforeach
                </div>
                <div x-show="layout.frame.style !== 'none'" class="mt-3 space-y-3 text-[15px] font-bold"><label class="flex items-center justify-between">{{ $c['frame_color'] }}<input type="color" :value="layout.frame.color" @change="remember(); layout.frame.color = $event.target.value.toUpperCase()" class="h-10 w-14 cursor-pointer !p-1"></label><label class="block">{{ $c['inset'] }}<input type="range" min="0" max="30" step="0.5" :value="layout.frame.inset" @pointerdown="remember()" @input="layout.frame.inset = Number($event.target.value)" class="mt-1 w-full accent-[#0A4527]"></label></div>
            </section>
            {{-- Susunan --}}
            <section x-show="tab === 'layers'" style="display: none">
                <h2 class="text-lg font-bold">{{ $c['layers_title'] }}</h2><p class="mt-0.5 text-[15px] text-on-surface-variant">{{ $c['layers_help'] }}</p>
                <ul class="mt-3 space-y-0.5">
                    <template x-for="e in [...layout.elements].reverse()" :key="'l' + e.id">
                        <li class="flex items-center rounded-lg" :class="sel === e.id ? 'bg-[#E2ECE5]' : 'hover:bg-[#F1F6F2]'"><button type="button" @click="sel = e.id" class="flex min-w-0 flex-1 items-center gap-2.5 px-2.5 py-2 text-left text-[16px]" :class="e.visible ? '' : 'text-on-surface-variant line-through'"><span class="material-symbols-outlined text-[20px]" aria-hidden="true" x-text="{ text: 'title', image: 'image', shape: 'interests' }[e.type]"></span><span class="truncate" x-text="name(e)"></span></button><button type="button" @click="remember(); e.visible = ! e.visible" class="grid h-10 w-10 shrink-0 place-items-center rounded-lg hover:bg-white" :aria-label="(e.visible ? i18n.hide : i18n.show) + ' ' + name(e)"><span class="material-symbols-outlined text-[21px]" aria-hidden="true" x-text="e.visible ? 'visibility' : 'visibility_off'"></span></button></li>
                    </template>
                </ul>
            </section>
        </aside>

        {{-- Lembar --}}
        <div class="flex min-h-0 min-w-0 flex-1 flex-col">
            <div class="flex min-h-[56px] items-center gap-1 overflow-x-auto border-b border-[#d5dfd8] bg-white px-3 py-1.5" role="toolbar" aria-label="{{ $t['settings'] }}">
                <p x-show="! current" class="whitespace-nowrap text-[15px] text-on-surface-variant sm:text-[16px]">{{ $c['pick_hint'] }}</p>
                <template x-if="current?.type === 'text'"><div class="flex items-center gap-1">
                    <button type="button" @click="edit(current)" class="st-text"><span class="material-symbols-outlined" aria-hidden="true">edit</span>{{ $c['edit_text'] }}</button>
                    <select :value="current.font" @change="set('font', $event.target.value)" aria-label="{{ $c['font'] }}" class="!h-10 !w-32 shrink-0 !py-0 !pl-3"><option value="carlito">Calibri</option><option value="times">Times</option></select>
                    <span class="flex h-10 shrink-0 items-center rounded-lg ring-1 ring-[#b9c6bd]"><button type="button" @click="resize(-1)" class="grid h-10 w-9 place-items-center" aria-label="{{ $c['smaller'] }}"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">remove</span></button><input type="text" inputmode="decimal" :value="current.size" @change="set('size', Math.max(6, Math.min(90, Number($event.target.value.replace(',', '.')) || current.size)))" aria-label="{{ $c['size'] }}" class="!h-9 w-12 !border-0 !p-0 text-center font-bold"><button type="button" @click="resize(1)" class="grid h-10 w-9 place-items-center" aria-label="{{ $c['bigger'] }}"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span></button></span>
                    <button type="button" @click="set('bold', ! current.bold)" :aria-pressed="current.bold.toString()" :class="current.bold ? 'is-on' : ''" class="st-tool" data-tip="{{ $c['bold'] }}" aria-label="{{ $c['bold'] }}"><span class="material-symbols-outlined" aria-hidden="true">format_bold</span></button>
                    <button type="button" @click="set('italic', ! current.italic)" :aria-pressed="current.italic.toString()" :class="current.italic ? 'is-on' : ''" class="st-tool" data-tip="{{ $c['italic'] }}" aria-label="{{ $c['italic'] }}"><span class="material-symbols-outlined" aria-hidden="true">format_italic</span></button>
                    <button type="button" @click="cycleAlign()" class="st-tool" data-tip="{{ $c['align'] }}" aria-label="{{ $c['align'] }}"><span class="material-symbols-outlined" aria-hidden="true" x-text="'format_align_' + current.align"></span></button>
                </div></template>
                <template x-if="current && current.type !== 'image'"><label class="st-tool relative" data-tip="{{ $c['color'] }}"><span class="h-6 w-6 rounded-full ring-2 ring-[#9aaa9e]" :style="`background:${current.color}`"></span><span class="sr-only">{{ $c['color'] }}</span><input type="color" :value="current.color" @change="set('color', $event.target.value.toUpperCase())" class="absolute inset-0 h-full w-full cursor-pointer opacity-0"></label></template>
                <template x-if="current"><div class="flex items-center gap-1">
                    <button type="button" @click="center('x')" class="st-text"><span class="material-symbols-outlined" aria-hidden="true">align_horizontal_center</span>{{ $c['center'] }}</button>
                    <button type="button" @click="order(1)" class="st-tool" data-tip="{{ $c['front'] }}" aria-label="{{ $c['front'] }}"><span class="material-symbols-outlined" aria-hidden="true">flip_to_front</span></button>
                    <button type="button" @click="order(-1)" class="st-tool" data-tip="{{ $c['back'] }}" aria-label="{{ $c['back'] }}"><span class="material-symbols-outlined" aria-hidden="true">flip_to_back</span></button>
                    <label x-show="current.type !== 'text'" class="flex shrink-0 items-center gap-2 px-2 text-[15px] font-bold">{{ $c['opacity'] }}<input type="range" min="0.1" max="1" step="0.05" :value="current.opacity ?? 1" @pointerdown="remember()" @input="current.opacity = Number($event.target.value)" class="w-24 accent-[#0A4527]"></label>
                    <label x-show="current.type === 'text'" class="flex shrink-0 items-center gap-2 px-2 text-[15px] font-bold">{{ $c['spacing'] }}<input type="range" min="0" max="6" step="0.1" :value="current.spacing" @pointerdown="remember()" @input="current.spacing = Number($event.target.value)" class="w-20 accent-[#0A4527]"></label>
                </div></template>
            </div>

            <div class="st-view relative min-h-0 flex-1 overflow-auto p-2 sm:p-8" @pointerdown.self="sel = null; editing && finishEdit()" @dragover.prevent="dropping = true" @dragleave.self="dropping = false" @drop.prevent="drop($event)">
                <div class="mx-auto" :style="`width:calc(var(--st-fit) * ${zoom})`">
                    <div x-ref="paper" tabindex="0" aria-label="{{ $c['paper'] }}" @pointerdown.self="sel = null; editing && finishEdit()" class="st-paper relative aspect-[297/210] w-full touch-none select-none shadow-[0_16px_50px_-14px_rgb(4_23_13/.5)] outline-none" :style="`background:${layout.paper}`">
                        <div class="pointer-events-none absolute inset-0 overflow-hidden">
                            <template x-if="layout.background"><img :src="url(layout.background)" alt="" draggable="false" class="absolute inset-0 h-full w-full"></template>
                            <div class="absolute" :style="frame(0, layout.frame.style === 'double' ? 0.9 : 0.7)"></div>
                            <div class="absolute" :style="frame(2, 0.35)"></div>
                        </div>
                        <template x-for="e in layout.elements" :key="e.id">
                            <div :data-el="e.id" @pointerdown="start($event, e)" @dblclick="edit(e)" :style="box(e)" :class="sel === e.id ? 'outline outline-2 outline-[#7c3aed]' : 'hover:outline hover:outline-2 hover:outline-[#7c3aed]/50'" class="absolute cursor-move">
                                <template x-if="e.type === 'text' && editing !== e.id"><span class="pointer-events-none block whitespace-pre-line break-words" :class="text(e) ? '' : 'opacity-35'" x-text="text(e) || human(e.text)"></span></template>
                                <template x-if="editing === e.id"><textarea x-ref="editor" x-model="draft" @input="grow($el)" @pointerdown.stop @blur="finishEdit()" @keydown.escape.stop="finishEdit()" rows="1" class="st-editor block w-full resize-none overflow-hidden bg-white/90" aria-label="{{ $c['edit_text'] }}"></textarea></template>
                                <template x-if="e.type === 'image'"><img :src="url(e.source)" alt="" draggable="false" class="pointer-events-none h-full w-full object-contain" @@error="$el.replaceWith(Object.assign(document.createElement('span'), { className: 'pointer-events-none grid h-full w-full place-items-center border border-dashed border-[#9aaa9e] text-center text-[13px] text-[#4A584F]', textContent: name(e) + ': ' + i18n.not_uploaded }))"></template>
                                <template x-if="sel === e.id && editing !== e.id"><span>
                                    <template x-if="e.type === 'text'"><span><span @pointerdown.stop="start($event, e, 'left')" class="st-side -left-[6px]"></span><span @pointerdown.stop="start($event, e, 'right')" class="st-side -right-[6px]"></span></span></template>
                                    <span @pointerdown.stop="start($event, e, 'corner')" class="st-corner" title="{{ $c['drag_corner'] }}"></span>
                                </span></template>
                            </div>
                        </template>
                        {{-- Bilah kecil di dekat bagian terpilih --}}
                        <template x-if="current && current.visible && ! editing && ! busyDrag"><div class="absolute z-20 flex -translate-x-1/2 items-center rounded-full bg-white p-1 shadow-[0_6px_24px_-6px_rgb(0_0_0/.45)] ring-1 ring-[#d5dfd8]" :style="bar(current)">
                            <button type="button" x-show="current.type === 'text'" @click="edit(current)" class="st-mini" aria-label="{{ $c['edit_text'] }}" data-tip="{{ $c['edit_text'] }}"><span class="material-symbols-outlined" aria-hidden="true">edit</span></button>
                            <button type="button" @click="duplicate()" class="st-mini" aria-label="{{ $c['duplicate'] }}" data-tip="{{ $c['duplicate'] }}"><span class="material-symbols-outlined" aria-hidden="true">content_copy</span></button>
                            <button type="button" @click="remove()" class="st-mini text-error" aria-label="{{ $c['delete'] }}" data-tip="{{ $c['delete'] }}"><span class="material-symbols-outlined" aria-hidden="true">delete</span></button>
                        </div></template>
                        <span class="pointer-events-none absolute inset-y-0 w-px bg-[#e8368f]" :style="guides.x === null ? 'display:none' : `left:${guides.x * scale}px`"></span>
                        <span class="pointer-events-none absolute inset-x-0 h-px bg-[#e8368f]" :style="guides.y === null ? 'display:none' : `top:${guides.y * scale}px`"></span>
                        <div x-show="dropping" style="display: none" class="pointer-events-none absolute inset-0 z-30 grid place-items-center bg-[#0A4527]/80 text-2xl font-bold text-white">{{ $c['drop'] }}</div>
                    </div>
                </div>
            </div>

            <footer class="flex items-center justify-between gap-1 border-t border-[#d5dfd8] bg-white px-2 py-2 sm:px-4 text-[15px]">
                <div class="flex items-center gap-2"><span class="font-bold max-sm:sr-only">{{ $c['sample'] }}</span><div class="flex rounded-lg bg-[#E7ECE8] p-1 font-bold" role="group" aria-label="{{ $c['sample'] }}">@foreach($c['samples'] as $who => $label)<button type="button" @click="sample = '{{ $who }}'" :aria-pressed="(sample === '{{ $who }}').toString()" :class="sample === '{{ $who }}' ? 'bg-white shadow-sm' : 'text-on-surface-variant'" class="h-8 whitespace-nowrap rounded-md px-2 sm:px-3">{{ $label }}</button>@endforeach</div></div>
                <div class="flex items-center gap-1"><button type="button" @click="zoomBy(-0.25)" class="st-tool" aria-label="{{ $t['zoom_out'] }}"><span class="material-symbols-outlined" aria-hidden="true">zoom_out</span></button><button type="button" @click="zoom = 1" class="h-10 w-11 rounded-lg font-bold tabular-nums sm:w-14 hover:bg-[#F1F6F2]" x-text="zoomLabel" aria-label="{{ $t['zoom_fit'] }}">100%</button><button type="button" @click="zoomBy(0.25)" class="st-tool" aria-label="{{ $t['zoom_in'] }}"><span class="material-symbols-outlined" aria-hidden="true">zoom_in</span></button></div>
            </footer>
        </div>
    </div>
    @include('admin.studio._help', ['steps' => $c['steps']])
</div>
@endsection
