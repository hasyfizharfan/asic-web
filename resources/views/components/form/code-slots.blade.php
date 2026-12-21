{{-- Isian kode verifikasi 6 angka. $email = nama variabel Alpine induk yang berisi alamat email. Logika: codeSlots di motion.js. --}}
@props(['email' => 'email'])
@php $C = trans('asic-auth.code'); @endphp
<div x-data="codeSlots(() => {{ $email }})">
    <div class="asic-code mx-auto" :class="{ 'is-error': status === 'error', 'is-ok': status === 'ok' }">
        <input x-ref="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]*" maxlength="11" aria-label="{{ $C['label'] }}" :aria-invalid="(status === 'error').toString()"
            :readonly="busy || status !== 'idle'" @input="type($event)" @focus="focused = true" @blur="focused = false" @select="caretToEnd($event)" @click="caretToEnd($event)" data-code-input>
        <div class="asic-code__cells" aria-hidden="true">
            <template x-for="i in 6" :key="i">
                <span class="asic-code__slot" :class="{ 'is-filled': code[i - 1], 'is-active': focused && status === 'idle' && Math.min(code.length, 5) === i - 1 }"><template x-if="code[i - 1]"><span class="asic-code__digit" x-text="code[i - 1]"></span></template></span>
            </template>
        </div>
        <span class="asic-code__ok" aria-hidden="true"><span class="material-symbols-outlined text-[34px]">check</span></span>
    </div>
    <p class="mt-3 min-h-6 text-[15px] font-semibold" :class="status === 'error' || failed ? 'text-error' : 'text-on-surface-variant'" role="status" x-text="busy ? @js($C['checking']) : (status === 'ok' ? @js($C['ok']) : message)"></p>
    <button type="button" @click="resend()" :disabled="busy || status === 'ok'" class="mt-1 text-[15px] font-bold text-primary underline underline-offset-4 hover:no-underline disabled:opacity-60">{{ __('asic-auth.verify.resend') }}</button>
</div>
