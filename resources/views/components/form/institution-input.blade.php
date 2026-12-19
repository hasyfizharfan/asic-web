{{--
    Isian institusi dengan saran dari daftar universitas sedunia (public/data/universities.json,
    sumber: Hipo university-domains-list, lisensi MIT). Tetap boleh diketik bebas bila institusi tidak ada di daftar.
    Saran dari negara yang dipilih di field `countryField` pada form yang sama ditampilkan lebih dulu.
--}}
@props(['name' => 'institution', 'value' => null, 'countryField' => 'country', 'placeholder' => null, 'hintOnFocus' => false, 'allowNone' => false])
<div x-data="institutionPicker(@js($countryField), @js($value ?? old($name) ?? ''))" class="relative" @click.outside="open = false">
    <input name="{{ $name }}" x-model="q" @if($allowNone) :disabled="none" :required="!none" @endif maxlength="150" autocomplete="off" role="combobox" aria-autocomplete="list"
        :aria-expanded="open && results.length > 0" placeholder="{{ $placeholder }}"
        @focus="load(); open = true" @input="open = true; active = -1"
        @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
        @keydown.enter="if (open && active >= 0) { $event.preventDefault(); pick(results[active]) }"
        @keydown.escape="open = false"
        {{ $attributes->merge(['class' => 'mt-1 w-full']) }}>
    <ul x-show="open && results.length > 0" x-cloak role="listbox"
        class="absolute z-30 mt-1 max-h-64 w-full overflow-auto rounded-xl border border-surface-container-highest bg-white py-1 text-left shadow-lg">
        <template x-for="(u, i) in results" :key="u[0] + u[1]">
            <li role="option" :aria-selected="i === active">
                <button type="button" @mousedown.prevent="pick(u)" @mouseenter="active = i"
                    :class="i === active ? 'bg-surface-container' : ''"
                    class="flex w-full items-baseline justify-between gap-3 px-3 py-2 text-left text-sm font-normal">
                    <span x-text="u[0]"></span>
                    <span class="shrink-0 text-xs text-on-surface-variant" x-text="countryName(u[1])"></span>
                </button>
            </li>
        </template>
    </ul>
    <p @if($hintOnFocus) x-show="open && !results.length" style="display:none" @endif class="mt-1 text-xs font-normal text-on-surface-variant">{{ __('asic-common.institution_hint') }}</p>
    @if($allowNone)
        <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-sm"><input type="checkbox" data-clears="{{ $name }}" x-model="none" @change="if (none) { q = ''; open = false }"> {{ __('asic-auth.split.affiliation_none') }}</label>
    @endif
</div>
