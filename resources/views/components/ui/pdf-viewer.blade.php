{{--
    Jendela pratinjau berkas bersama. Buka lewat window.asicPreview(url, judul, jenis).
    jenis: pdf (bawaan), docx, gambar (jpg/png/webp). Jenis lain hanya bisa diunduh. PDF di HP dibuka di tab baru.
--}}
<div x-data="{
        open: false, url: '', title: '', kind: 'pdf', loading: false, failed: false,
        async show(detail) {
            this.url = detail.url; this.title = detail.title || ''; this.kind = detail.kind || 'pdf'; this.failed = false; this.open = true;
            document.body.style.overflow = 'hidden';
            if (this.kind !== 'docx') return;
            this.loading = true;
            await this.$nextTick();
            try { await window.asicRenderDocx(this.url, this.$refs.docx); } catch { this.failed = true; }
            this.loading = false;
        },
        close() { this.open = false; this.url = ''; if (this.$refs.docx) this.$refs.docx.innerHTML = ''; document.body.style.overflow = ''; },
        withInline(u) { return u + (u.includes('?') ? '&' : '?') + 'inline=1'; },
     }"
     @asic-preview.window="show($event.detail)" @keydown.escape.window="open && close()">
    <div x-show="open" x-cloak class="fixed inset-0 z-[90] flex items-center justify-center bg-black/60 p-3 sm:p-6" role="dialog" aria-modal="true" :aria-label="title" @click.self="close()">
        <div class="flex h-full max-h-[94vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="relative z-10 flex items-center justify-between gap-3 border-b border-surface-container-high px-4 py-3">
                <h2 class="min-w-0 truncate font-bold text-on-surface" x-text="title"></h2>
                <div class="flex shrink-0 items-center gap-2">
                    <a x-show="kind === 'pdf'" :href="withInline(url)" target="_blank" rel="noopener" class="icon-btn tip-below" aria-label="{{ __('asic-common.open_new_tab') }}"><span class="material-symbols-outlined" aria-hidden="true">open_in_new</span></a>
                    <a :href="url" class="inline-flex items-center gap-1.5 rounded-xl bg-primary px-3 py-1.5 text-sm font-bold text-white"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>{{ __('asic-common.download') }}</a>
                    <button type="button" @click="close()" class="icon-btn tip-below tip-end" aria-label="{{ __('asic-common.close') }}"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
                </div>
            </div>
            <template x-if="open && kind === 'pdf'">
                <iframe :src="withInline(url)" class="h-full w-full flex-1 bg-surface-container-low" :title="title"></iframe>
            </template>
            <template x-if="open && ['jpg', 'jpeg', 'png', 'webp'].includes(kind)">
                <div class="grid flex-1 place-items-center overflow-auto bg-surface-container-low p-4"><img :src="url" :alt="title" class="max-h-full max-w-full object-contain"></div>
            </template>
            <div x-show="kind === 'docx'" class="flex-1 overflow-auto bg-surface-container-high">
                <p x-show="loading" role="status" class="p-6 text-center font-bold">{{ __('asic-common.preview_loading') }}</p>
                <p x-show="failed" role="alert" class="p-6 text-center font-bold text-error">{{ __('asic-common.preview_failed') }}</p>
                <div x-ref="docx"></div>
            </div>
            <p x-show="! ['pdf', 'docx', 'jpg', 'jpeg', 'png', 'webp'].includes(kind)" class="grid flex-1 place-items-center p-6 text-center font-bold">{{ __('asic-common.preview_unsupported') }}</p>
        </div>
    </div>
</div>
