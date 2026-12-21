{{-- Tanda tangan dan stempel: Ketua dan Bendahara (surat resmi) ditambah penanda tangan lain untuk sertifikat. --}}
@php($t = trans('asic-admin.signatures_page'))
@extends('layouts.portal', ['role' => 'admin', 'roleName' => $t['title'], 'nav' => $adminNav, 'title' => $t['title']])

@section('content')
<main class="mx-auto max-w-5xl space-y-6" x-data="{
    i18n: @js($t), cards: @js($signers), form: null, saving: false, errors: {},
    open(card) { this.errors = {}; this.form = card ? { ...card } : { name: '', title: '' }; this.$nextTick(() => this.$refs.form?.querySelector('input:not([type=hidden])')?.focus()); },
    async save(event) {
        this.errors = {}; this.saving = true;
        const data = new FormData(event.target);
        const first = this.form.id_role && ! this.form.id;
        const response = await window.asicApi.upload(first ? '/api/digital-signatures' : '/api/digital-signatures/signers' + (this.form.id ? '/' + this.form.id : ''), data);
        this.saving = false;
        if (! response.ok) { this.errors = response.errors || {}; if (! response.errors) window.asicApi.showToast(response.error || this.i18n.save_failed); return; }
        this.cards = response.data?.cards || (await window.asicApi.get('/api/digital-signatures')).data?.cards || this.cards;
        this.form = null;
        window.asicApi.showToast(this.i18n.saved, 'success');
    },
    async remove(card) {
        if (! confirm(this.i18n.confirm_delete.replace(':name', card.name))) return;
        const response = await window.asicApi.delete('/api/digital-signatures/' + card.id);
        if (! response.ok) { window.asicApi.showToast(response.error || this.i18n.save_failed); return; }
        this.cards = response.data.cards;
        window.asicApi.showToast(response.data.message, 'success');
    }
}">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="max-w-2xl"><h1 class="text-2xl font-bold">{{ $t['heading'] }}</h1><p class="mt-1 text-on-surface-variant">{{ $t['subtitle'] }}</p></div>
        @if($canManageSignatures)<button type="button" @click="open(null)" class="inline-flex h-12 items-center gap-2 rounded-xl bg-primary px-5 font-bold text-white hover:bg-primary-container"><span class="material-symbols-outlined" aria-hidden="true">person_add</span>{{ $t['add'] }}</button>@endif
    </header>
    @unless($canManageSignatures)<p class="rounded-xl border border-surface-container-highest p-4">{{ $t['view_only'] }}</p>@endunless

    <div class="grid gap-4 md:grid-cols-2">
        <template x-for="card in cards" :key="card.key"><article class="flex flex-col rounded-2xl border border-[#d5dfd8] bg-white p-5">
            <h2 class="text-lg font-bold leading-snug" x-text="card.name"></h2>
            <p class="text-on-surface-variant" x-text="card.title"></p>
            <div class="mt-4 grid grid-cols-2 gap-3">
                <template x-for="[kind, url] in [['signature', card.signature], ['stamp', card.stamp]]" :key="kind"><figure>
                    <div class="grid h-28 place-items-center rounded-xl bg-[#F6F9F7] p-3 ring-1 ring-[#dde6df]"><template x-if="url"><img :src="url" :alt="i18n[kind]" class="h-full max-h-[88px] w-full object-contain"></template><template x-if="! url"><span class="text-[15px] text-on-surface-variant" x-text="i18n.none"></span></template></div>
                    <figcaption class="mt-1.5 text-center text-[15px] font-bold" x-text="i18n[kind]"></figcaption>
                </figure></template>
            </div>
            <p class="mt-3 flex items-start gap-2 text-[15px] text-on-surface-variant"><span class="material-symbols-outlined !text-[20px]" aria-hidden="true">description</span><span x-text="i18n.used[card.letters || 'other']"></span></p>
            @if($canManageSignatures)<div class="mt-auto flex gap-2 pt-4">
                <button type="button" @click="open(card)" class="act-btn"><span class="material-symbols-outlined" aria-hidden="true">edit</span><span x-text="card.id ? i18n.edit : i18n.upload"></span></button>
                <button type="button" x-show="card.id && ! card.letters" @click="remove(card)" class="act-btn !text-error"><span class="material-symbols-outlined" aria-hidden="true">delete</span>{{ $t['delete'] }}</button>
            </div>@endif
        </article></template>
    </div>

    @if($canManageSignatures)
    <template x-if="form"><div class="fixed inset-0 z-[70] grid place-items-center overflow-y-auto bg-black/55 p-4" @click.self="form = null">
        <form x-ref="form" @submit.prevent="save($event)" role="dialog" aria-modal="true" aria-label="{{ $t['add'] }}" class="w-full max-w-xl space-y-5 rounded-2xl bg-white p-6 sm:p-7">
            <h2 class="text-xl font-bold" x-text="form.id || form.id_role ? form.name : i18n.add"></h2>
            <template x-if="! form.id_role"><div class="grid gap-4">
                <label class="block font-bold">{{ $t['name'] }}<input type="text" name="nama" :value="form.name" required maxlength="150" placeholder="{{ $t['name_example'] }}" class="mt-1.5 w-full"><span class="text-[15px] font-normal text-error" x-text="errors.nama?.[0]"></span></label>
                <label class="block font-bold">{{ $t['position'] }}<input type="text" name="jabatan" :value="form.title" maxlength="150" placeholder="{{ $t['position_example'] }}" class="mt-1.5 w-full"><span class="text-[15px] font-normal text-error" x-text="errors.jabatan?.[0]"></span></label>
            </div></template>
            <template x-if="form.id_role"><input type="hidden" name="id_role" :value="form.id_role"></template>
            <label class="block font-bold">{{ $t['signature_file'] }}<input type="file" name="file_ttd" :required="! form.id" accept=".png,.jpg,.jpeg" data-crop='{"free":true,"width":1200}' class="mt-1.5 w-full"><span class="text-[15px] font-normal text-on-surface-variant" x-text="form.id ? i18n.keep : i18n.file_help"></span><span class="block text-[15px] font-normal text-error" x-text="errors.file_ttd?.[0]"></span></label>
            <label class="block font-bold">{{ $t['stamp_file'] }}<input type="file" name="file_stempel" accept=".png,.jpg,.jpeg" data-crop='{"free":true,"width":1000}' class="mt-1.5 w-full"><span class="block text-[15px] font-normal text-error" x-text="errors.file_stempel?.[0]"></span></label>
            <div class="flex justify-end gap-3"><button type="button" @click="form = null" class="h-12 rounded-xl px-5 font-bold hover:bg-[#E7ECE8]">{{ $t['cancel'] }}</button><button type="submit" :disabled="saving" class="h-12 rounded-xl bg-primary px-6 font-bold text-white disabled:opacity-60" x-text="saving ? i18n.uploading : i18n.save"></button></div>
        </form>
    </div></template>
    @endif
</main>
@endsection
