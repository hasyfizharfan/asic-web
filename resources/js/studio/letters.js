/**
 * Papan letak tanda tangan dan stempel untuk LoA, surat penolakan, invoice, dan receipt (A4 tegak).
 * Alasnya adalah PDF asli dari server (tanpa tanda tangan). Letak dihitung dari ruang antara tanggal dan nama,
 * yang ditemukan lewat penanda tersembunyi [[sign]] di PDF itu.
 */
import { extend, round, studio } from './core.js';

const W = 210;
const H = 297;
let pdfjs = null;

/** Pustaka PDF hanya diunduh saat papan ini dibuka. */
async function loadPdf(url) {
    if (!pdfjs) {
        const [lib, { default: PdfWorker }] = await Promise.all([import('pdfjs-dist/build/pdf.min.mjs'), import('pdfjs-dist/build/pdf.worker.min.mjs?worker')]);
        lib.GlobalWorkerOptions.workerPort = new PdfWorker();
        pdfjs = lib;
    }
    const response = await fetch(url, { credentials: 'same-origin' });
    if (!response.ok) throw new Error(String(response.status));
    return pdfjs.getDocument({ data: await response.arrayBuffer(), isEvalSupported: false }).promise;
}

export default function letterStudio({ layouts, urls, i18n, start }) {
    return extend(studio({ width: W, height: H }), {
        layouts, i18n, doc: start, anchor: { x: 110, y: 200 }, loading: true, failed: false, saved: JSON.stringify(layouts), saving: false, previewing: false, timer: null, run: 0, missing: {},

        async init() {
            this.mountStudio('asic-studio-surat');
            await this.draw(true);
        },
        get layout() { return this.layouts[this.doc]; },
        items() {
            // Objek aslinya yang dipakai, sehingga geseran langsung tersimpan; id dan type hanya pelengkap.
            const list = [['stamp', this.layout.stamp], ['signature', this.layout.signature]].map(([id, e]) => { e.id = id; e.type = 'image'; return e; });
            return this.layout.stamp_on_top ? list.reverse() : list;
        },
        origin() { return this.anchor; },
        plain() { return JSON.parse(JSON.stringify(this.layouts, (key, value) => (key === 'id' || key === 'type' ? undefined : value))); },
        snapshot() { return JSON.stringify({ doc: this.doc, layouts: this.plain() }); },
        restore(json) { const s = JSON.parse(json); const redraw = s.doc !== this.doc || s.layouts[s.doc].gap !== this.layout.gap || s.layouts[s.doc].align !== this.layout.align; this.layouts = s.layouts; this.doc = s.doc; if (redraw) this.draw(); },
        get dirty() { return JSON.stringify(this.plain()) !== this.saved; },

        async open(doc) {
            if (doc === this.doc) return;
            this.doc = doc;
            this.sel = null;
            await this.draw(true);
        },
        // Gambar ulang alas PDF; dipakai saat ganti dokumen atau saat ruang/letak blok berubah.
        async draw(scroll = false) {
            const run = ++this.run;
            this.loading = true;
            this.failed = false;
            try {
                const r = await window.asicApi.post(urls.draft, { jenis: this.doc, layout: this.plain()[this.doc], plain: true });
                if (!r.ok) throw new Error(r.error);
                const pdf = await loadPdf(r.data.data.url);
                const page = await pdf.getPage(1);
                if (run !== this.run) return;
                const mark = (await page.getTextContent()).items.find((t) => t.str.includes('[[sign]]'));
                if (mark) this.anchor = { x: round(mark.transform[4] * 25.4 / 72), y: round(H - mark.transform[5] * 25.4 / 72 - 0.3) };
                const viewport = page.getViewport({ scale: 1500 / page.getViewport({ scale: 1 }).width });
                const canvas = this.$refs.sheet;
                canvas.width = viewport.width;
                canvas.height = viewport.height;
                await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
                pdf.destroy();
            } catch { this.failed = true; }
            if (run !== this.run) return;
            this.loading = false;
            if (scroll) this.$nextTick(() => this.showSign());
        },
        redrawSoon() { clearTimeout(this.timer); this.timer = setTimeout(() => this.draw(), 350); },
        showSign() { const view = this.$refs.view; view.scrollTo({ top: Math.max(0, (this.anchor.y - 40) * this.scale), behavior: 'smooth' }); },

        url(id) { return `${urls.asset}/${this.doc}/${id}`; },
        box(e) { const s = this.scale; if (!e.visible || this.failed || this.loading) return 'display:none'; return `left:${(e.x + this.anchor.x) * s}px;top:${(e.y + this.anchor.y) * s}px;width:${e.w * s}px;height:${e.h * s}px;opacity:${e.opacity};`; },
        toggle(id) { this.remember(); this.layout[id].visible = !this.layout[id].visible; this.sel = this.layout[id].visible ? id : null; },
        grow(id, factor) {
            const e = this.layout[id];
            this.remember();
            const w = Math.max(8, Math.min(110, e.w * factor));
            const k = w / e.w;
            Object.assign(e, { x: round(e.x - (w - e.w) / 2), y: round(e.y - (e.h * k - e.h) / 2), w: round(w), h: round(e.h * k) });
            this.sel = id;
        },
        align(value) { if (this.layout.align === value) return; this.remember(); this.layout.align = value; this.draw(true); },
        flip() { this.remember(); this.layout.stamp_on_top = !this.layout.stamp_on_top; },
        copyToAll() {
            this.remember();
            const from = this.plain()[this.doc];
            Object.keys(this.layouts).forEach((key) => { this.layouts[key] = JSON.parse(JSON.stringify(from)); });
            window.asicApi.showToast(i18n.copied, 'success');
        },
        resetDoc() { this.remember(); this.layouts[this.doc] = JSON.parse(JSON.stringify(i18n.defaults)); this.sel = null; this.draw(true); },
        async save() {
            if (this.saving || !this.dirty) return;
            this.saving = true;
            const r = await window.asicApi.put(urls.save, { layouts: this.plain() });
            this.saving = false;
            if (!r.ok) { window.asicApi.showToast(r.error || i18n.save_failed, 'error'); return; }
            this.layouts = r.data.data;
            this.saved = JSON.stringify(this.plain());
            window.asicApi.showToast(r.data.message, 'success');
        },
        async preview() {
            this.previewing = true;
            const r = await window.asicApi.post(urls.draft, { jenis: this.doc, layout: this.plain()[this.doc] });
            this.previewing = false;
            if (!r.ok) { window.asicApi.showToast(r.error || i18n.save_failed, 'error'); return; }
            window.asicPreview(r.data.data.url, i18n.docs[this.doc]);
        },
    });
}
