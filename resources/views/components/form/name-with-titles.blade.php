{{-- Peserta mengetik nama lengkap beserta gelar di satu kolom, sistem memisahkan gelar depan / nama / gelar belakang,
     lalu peserta mengonfirmasi. Kotak pemeriksaan terbuka halus setelah nama diketik. Aturan pemisah = App\Support\PersonName.
     Dipakai di dalam registerWizard (memakai `errors` milik formulirnya). --}}
@php $R = trans('asic-auth.split'); @endphp
<div x-data="nameSplitter(@js(\App\Support\PersonName::rules()))">
    <label class="block text-sm font-semibold">{{ $R['full_name'] }}
        <input name="full_name" required maxlength="150" autocomplete="name" placeholder="{{ $R['full_name_ph'] }}" class="mt-1 w-full"
               x-model="full" @input.debounce.350ms="resplit()" @change="resplit()">
        <span x-show="errors.full_name" x-text="errors.full_name" role="alert" class="mt-1 block text-[13px] font-medium text-error" style="display:none"></span>
    </label>
    <div class="asic-reveal" :class="shown ? 'is-open' : ''" :inert="!shown">
        <div>
            <div class="mt-3 rounded-xl border border-primary/25 bg-primary/5 p-3.5">
                <p class="text-sm font-bold text-on-surface">{{ $R['name_check_title'] }}</p>
                <div class="mt-2 grid grid-cols-2 gap-2">
                    <label class="col-span-2 block text-xs font-semibold">{{ $R['name_given'] }}
                        <input name="name_given" maxlength="150" x-model="given" :required="shown" class="mt-1 w-full text-sm">
                    </label>
                    <label class="block text-xs font-semibold">{{ $R['name_prefix'] }}
                        <input name="prefix" maxlength="50" x-model="prefix" placeholder="–" class="mt-1 w-full text-sm">
                    </label>
                    <label class="block text-xs font-semibold">{{ $R['name_suffix'] }}
                        <input name="suffix" maxlength="100" x-model="suffix" placeholder="–" class="mt-1 w-full text-sm">
                    </label>
                </div>
                <label class="mt-3 flex items-start gap-2.5 text-sm">
                    <input name="name_confirmed" type="checkbox" value="1" :required="shown" x-model="confirmed" class="mt-0.5">
                    <span><strong x-text="preview()" data-name-preview></strong><span class="block text-xs text-on-surface-variant">{{ $R['name_confirm'] }}</span></span>
                </label>
                <span x-show="errors.name_confirmed && !confirmed" x-text="errors.name_confirmed" role="alert" class="mt-1 block text-[13px] font-medium text-error" style="display:none"></span>
            </div>
        </div>
    </div>
</div>
