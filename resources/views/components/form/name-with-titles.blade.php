{{-- Permintaan panitia (Des 2026): peserta mengetik nama lengkap beserta gelar di satu kolom,
     sistem memisahkan gelar depan / nama / gelar belakang, lalu peserta mengonfirmasi. Aturan pemisah = App\Support\PersonName. --}}
@php $R = trans('asic-auth.split'); @endphp
<div class="sm:col-span-2" x-data="nameSplitter(@js(\App\Support\PersonName::rules()))">
    <label class="block text-sm font-semibold">{{ $R['full_name'] }}
        <input name="full_name" required maxlength="150" autocomplete="name" placeholder="{{ $R['full_name_ph'] }}" class="mt-1 w-full"
               x-model="full" @input.debounce.250ms="resplit()">
    </label>
    <div x-show="full.trim() !== ''" x-cloak class="mt-2 rounded-xl border border-primary/30 bg-primary/5 p-3">
        <p class="text-sm font-bold text-on-surface">{{ $R['name_check_title'] }}</p>
        <p class="text-xs text-on-surface-variant">{{ $R['name_check_hint'] }}</p>
        <div class="mt-2 grid gap-2 sm:grid-cols-[1fr_1.6fr_1.3fr]">
            <label class="block text-xs font-semibold">{{ $R['name_prefix'] }}
                <input name="prefix" maxlength="50" x-model="prefix" placeholder="{{ $R['name_none'] }}" class="mt-1 w-full text-sm">
            </label>
            <label class="block text-xs font-semibold">{{ $R['name_given'] }}
                <input name="name_given" maxlength="150" x-model="given" :required="full.trim() !== ''" class="mt-1 w-full text-sm">
            </label>
            <label class="block text-xs font-semibold">{{ $R['name_suffix'] }}
                <input name="suffix" maxlength="100" x-model="suffix" placeholder="{{ $R['name_none'] }}" class="mt-1 w-full text-sm">
            </label>
        </div>
        <p class="mt-2 text-xs text-on-surface-variant">{{ $R['name_preview'] }}</p>
        <p class="font-bold text-on-surface" x-text="preview()" data-name-preview></p>
        <label class="mt-2 flex items-start gap-2 text-sm">
            <input name="name_confirmed" type="checkbox" value="1" :required="full.trim() !== ''" x-model="confirmed" class="mt-0.5">
            <span>{{ $R['name_confirm'] }}</span>
        </label>
    </div>
</div>
