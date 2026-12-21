/** Papan desain sertifikat A4 mendatar (297 x 210 mm). Data disimpan lewat App\Support\CertificateLayout. */
import { PT, extend, round, studio } from './core.js';
import { designs } from './designs.js';

const W = 297;
const H = 210;
const clone = (v) => JSON.parse(JSON.stringify(v));

export default function certificateStudio({ layout, original, samples, urls, i18n }) {
    return extend(studio({ width: W, height: H }), {
        layout, i18n, tab: 'designs', sample: 'presenter', draft: '', saved: JSON.stringify(layout), saving: false, previewing: false, uploading: false, dropping: false,
        designs: designs(original, i18n.designs), version: Date.now(),

        init() { this.mountStudio('asic-studio-sertifikat'); },
        items() { return this.layout.elements; },
        snapshot() { return JSON.stringify(this.layout); },
        restore(json) { this.layout = JSON.parse(json); },
        get dirty() { return JSON.stringify(this.layout) !== this.saved; },
        get values() { return samples[this.sample]; },
        presenterValues: samples.presenter,

        // ---------------------------------------------------------- isi teks
        text(e, values = this.values) {
            let missing = false;
            const out = e.text.replace(/\{([a-z_]+)\}/g, (all, key) => {
                if (!(key in values)) return all;
                if (!values[key]) missing = true;
                return values[key];
            });
            return missing ? '' : out;
        },
        // Penanda {name} tampil sebagai [Nama peserta] saat disunting, lalu dikembalikan saat disimpan.
        human(text) { return text.replace(/\{([a-z_]+)\}/g, (all, key) => (i18n.tokens[key] ? `[${i18n.tokens[key]}]` : all)); },
        raw(text) { return Object.entries(i18n.tokens).reduce((out, [key, label]) => out.replaceAll(`[${label}]`, `{${key}}`), text); },
        automatic(e) { return e.type === 'text' && /\{[a-z_]+\}/.test(e.text); },
        edit(e) {
            if (e.type !== 'text') return;
            this.sel = e.id;
            this.remember();
            this.draft = this.human(e.text);
            this.editing = e.id;
            this.$nextTick(() => { const box = this.$refs.editor; if (!box) return; box.focus(); box.select(); this.grow(box); });
        },
        grow(box) { box.style.height = 'auto'; box.style.height = `${box.scrollHeight}px`; },
        finishEdit() {
            const e = this.items().find((i) => i.id === this.editing);
            if (e) {
                const text = this.raw(this.draft).trim();
                if (text) e.text = text; else this.layout.elements = this.items().filter((i) => i !== e);
                if (this.past.length && this.past.at(-1) === this.snapshot()) this.past.pop();
            }
            this.editing = null;
        },
        name(e) { return e.label || (e.type === 'text' ? this.human(e.text).slice(0, 34) : i18n.kinds[e.type]); },

        // ---------------------------------------------------------- tampilan
        url(source) { return `${urls.asset}/${source}?v=${this.version}`; },
        box(e, s = this.scale) {
            if (!e.visible) return 'display:none';
            const base = `left:${e.x * s}px;top:${e.y * s}px;width:${e.w * s}px;`;
            if (e.type === 'shape') return `${base}height:${e.h * s}px;opacity:${e.opacity ?? 1};background:${e.color};border-radius:${e.shape === 'circle' ? '50%' : 0};`;
            if (e.type === 'image') return `${base}height:${e.h * s}px;opacity:${e.opacity ?? 1};`;
            return `${base}font-family:${e.font === 'times' ? "'Times New Roman',Tinos,serif" : 'CarlitoPDF,Carlito,Calibri,sans-serif'};font-size:${e.size * PT * s}px;line-height:1.2;`
                + `font-weight:${e.bold ? 700 : 400};font-style:${e.italic ? 'italic' : 'normal'};text-align:${e.align};letter-spacing:${e.spacing * s}px;color:${e.color};min-height:${e.size * PT * 1.2 * s}px;`;
        },
        frame(gap, thick, layout = this.layout, s = this.scale) {
            if (layout.frame.style === 'none' || (gap && layout.frame.style !== 'double')) return 'display:none';
            return `inset:${(layout.frame.inset + gap) * s}px;border:${Math.max(s < 1 ? 0.6 : 1, thick * s)}px solid ${layout.frame.color};`;
        },

        // ---------------------------------------------------------- menambah
        newId() { return Math.random().toString(36).slice(2, 10); },
        push(e) { this.remember(); this.layout.elements.push(e); this.sel = e.id; this.$refs.paper.focus({ preventScroll: true }); return e; },
        // Letakkan di tempat yang masih kosong supaya tidak menutupi tulisan lain.
        spot(w, h) {
            const taken = this.items().filter((e) => e.visible && !(e.type === 'shape' && e.w * e.h > W * H * 0.6)).map((e) => ({ x: e.x, y: e.y, r: e.x + e.w, b: e.y + this.heightOf(e) }));
            for (let y = 18; y < H - h - 12; y += 4) {
                for (const x of [(W - w) / 2, 18, W - w - 18]) {
                    if (!taken.some((t) => x < t.r && x + w > t.x && y < t.b && y + h > t.y)) return { x: round(x), y: round(y) };
                }
            }
            return { x: round((W - w) / 2), y: 95 };
        },
        addText(kind = 'body', text = null) {
            const style = { heading: { size: 30, bold: true }, subheading: { size: 18, bold: true }, body: { size: 13, bold: false } }[kind];
            const w = kind === 'heading' ? 180 : 120;
            const e = this.push({ id: this.newId(), type: 'text', label: '', text: text || i18n.sample_text[kind], ...this.spot(w, style.size * 0.45), w, align: 'center', italic: false, spacing: 0, color: '#17261D', font: 'carlito', visible: true, ...style });
            if (!text) this.$nextTick(() => this.edit(e));
        },
        addToken(token) { this.addText('body', `{${token}}`); },
        addBuiltIn(source) {
            const hidden = this.items().find((e) => e.source === source);
            if (hidden) { this.remember(); hidden.visible = true; this.sel = hidden.id; return; }
            this.push({ id: this.newId(), type: 'image', label: i18n.sources[source], source, ...this.spot(40, 28), w: 40, h: 28, opacity: 1, visible: true });
        },
        addShape(shape) {
            const size = { rect: [70, 24], line: [90, 0.8], circle: [30, 30] }[shape];
            this.push({ id: this.newId(), type: 'shape', shape: shape === 'circle' ? 'circle' : 'rect', label: i18n.shapes[shape], ...this.spot(size[0], size[1]), w: size[0], h: size[1], color: '#0A4527', opacity: 1, visible: true });
            this.order(-99); // bentuk di belakang tulisan
        },
        async upload(file, target = 'image') {
            if (!file) return;
            const cropped = target === 'background'
                ? await window.asicCrop(file, { aspect: W / H, width: 2400, title: i18n.background })
                : await window.asicCrop(file, { free: true, width: 1600, title: i18n.add_image });
            if (!cropped) return;
            this.uploading = true;
            const data = new FormData();
            data.append('image', cropped);
            const r = await window.asicApi.upload(urls.upload, data);
            this.uploading = false;
            if (!r.ok) { window.asicApi.showToast(r.errors?.image?.[0] || r.error || i18n.upload_failed, 'error'); return; }
            const { source, ratio } = r.data.data;
            if (target === 'background') { this.remember(); this.layout.background = source; return; }
            const w = Math.min(70, 42 * ratio);
            this.push({ id: this.newId(), type: 'image', label: file.name.replace(/\.[^.]+$/, '').slice(0, 40), source, ...this.spot(w, w / ratio), w: round(w), h: round(w / ratio), opacity: 1, visible: true });
        },
        drop(event) { this.dropping = false; const file = [...event.dataTransfer.files].find((f) => /^image\//.test(f.type)); if (file) this.upload(file); },

        // ---------------------------------------------------------- mengubah
        order(delta) {
            const list = this.layout.elements;
            const i = list.findIndex((e) => e.id === this.sel);
            const j = Math.max(0, Math.min(list.length - 1, i + delta));
            if (i < 0 || i === j) return;
            if (Math.abs(delta) < 90) this.remember();
            list.splice(j, 0, ...list.splice(i, 1));
        },
        resize(step) { const e = this.current; if (e) this.set('size', Math.max(6, Math.min(90, e.size + step))); },
        cycleAlign() { const list = ['left', 'center', 'right']; this.set('align', list[(list.indexOf(this.current.align) + 1) % 3]); },
        duplicate() {
            if (!this.current) return;
            this.push({ ...clone(this.current), id: this.newId(), x: round(this.current.x + 5), y: round(this.current.y + 5) });
        },
        remove() {
            if (!this.current) return;
            this.remember();
            this.layout.elements = this.items().filter((e) => e.id !== this.sel);
            this.sel = null;
        },
        applyDesign(design) { this.remember(); this.layout = clone(design.layout); this.sel = null; this.editing = null; },

        // ---------------------------------------------------------- simpan dan lihat
        async save() {
            if (this.editing) this.finishEdit();
            if (this.saving || !this.dirty) return;
            this.saving = true;
            const r = await window.asicApi.put(urls.save, { layout: this.layout });
            this.saving = false;
            if (!r.ok) { window.asicApi.showToast(r.error || i18n.save_failed, 'error'); return; }
            this.layout = r.data.data;
            this.saved = JSON.stringify(this.layout);
            window.asicApi.showToast(r.data.message, 'success');
        },
        async preview() {
            if (this.editing) this.finishEdit();
            this.previewing = true;
            const r = await window.asicApi.post(urls.draft, { layout: this.layout, listener: this.sample === 'listener' });
            this.previewing = false;
            if (!r.ok) { window.asicApi.showToast(r.error || i18n.save_failed, 'error'); return; }
            window.asicPreview(r.data.data.url, i18n.preview_title);
        },
    });
}
