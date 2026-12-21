/**
 * Papan sertifikat: panitia mengunggah template yang sudah jadi, lalu menaruh isian peserta,
 * tanda tangan, dan stempel. Data disimpan lewat App\Support\CertificateLayout (posisi dalam mm).
 */
import { PT, extend, round, studio } from './core.js';
import { templateImage } from './pdf.js';

const clone = (v) => JSON.parse(JSON.stringify(v));
const ruler = document.createElement('canvas').getContext('2d');

export default function certificateStudio({ layout, original, samples, signers, urls, i18n }) {
    return extend(studio(), {
        layout, i18n, signers, sample: 'presenter', saved: JSON.stringify(layout), saving: false, previewing: false, uploading: false, dropping: false, fonts: 0,

        init() {
            this.mountStudio('asic-studio-template-sertifikat');
            document.fonts?.load('700 20px CarlitoPDF').then(() => document.fonts.ready).then(() => { this.fonts++; });
            this.$watch('layout', () => this.$nextTick(() => this.measure()));
        },
        sheet() { return { w: this.layout.width, h: this.layout.height }; },
        items() { return this.layout.elements; },
        snapshot() { return JSON.stringify(this.layout); },
        restore(json) { this.layout = JSON.parse(json); },
        get dirty() { return JSON.stringify(this.layout) !== this.saved; },

        // ---------------------------------------------------------- isi dan tampilan
        text(e) {
            let missing = false;
            const values = samples[this.sample];
            const out = e.text.replace(/\{([a-z_]+)\}/g, (all, key) => { if (!values[key]) missing = true; return values[key] || ''; });
            return missing ? '' : out;
        },
        name(id) {
            const [kind, key] = id.split('-');
            const signer = signers.find((s) => String(s.id) === key);
            return signer ? `${i18n[kind]} ${signer.name}` : i18n.fields[id] || '';
        },
        url(source) { return `${urls.asset}/${source}?v=${signers.find((s) => source.endsWith(`-${s.id}`))?.version || 1}`; },
        // Sama dengan CertificateLayout::fit(): nama panjang mengecil agar tetap satu baris.
        fitted(e) {
            void this.fonts;
            if (e.locked || e.id === 'paper_title') return e.size;
            ruler.font = `${e.italic ? 'italic ' : ''}${e.bold ? 700 : 400} 200px CarlitoPDF, Carlito, Calibri, sans-serif`;
            const width = (ruler.measureText(this.text(e)).width / 200) * e.size * PT * (e.font === 'times' ? 1.1 : 1);
            return width > e.w * 0.985 ? Math.max(6, Math.round(((e.size * e.w * 0.985) / width) * 10) / 10) : e.size;
        },
        box(e) {
            const s = this.scale;
            if (!e.visible || (e.type === 'text' && !this.text(e) && e.locked)) return 'display:none';
            const base = `left:${e.x * s}px;width:${e.w * s}px;`;
            if (e.type === 'image') return `${base}top:${e.y * s}px;height:${e.h * s}px;opacity:${e.opacity ?? 1};`;
            const size = this.fitted(e);
            return `${base}top:${(e.y + (e.size - size) * PT * 0.95) * s}px;font-family:${e.font === 'times' ? "'Times New Roman',Tinos,serif" : 'CarlitoPDF,Carlito,Calibri,sans-serif'};font-size:${size * PT * s}px;line-height:1.2;`
                + `font-weight:${e.bold ? 700 : 400};font-style:${e.italic ? 'italic' : 'normal'};text-align:${e.align};letter-spacing:${e.spacing * s}px;color:${e.color};min-height:${size * PT * 1.2 * s}px;`;
        },
        frame(inset, thick) { return this.layout.template ? 'display:none' : `inset:${inset * this.scale}px;border:${Math.max(1, thick * this.scale)}px solid #0A4527;`; },

        // ---------------------------------------------------------- menaruh isian, tanda tangan, stempel
        find(id) { return this.items().find((e) => e.id === id); },
        on(id) { return Boolean(this.find(id)?.visible); },
        toggle(id) {
            const e = this.find(id);
            if (e?.visible) { this.hide(id); return; }
            this.remember();
            if (e) e.visible = true; else this.add(id);
            this.sel = id;
            this.$refs.paper.focus({ preventScroll: true });
        },
        hide(id) {
            if (id === 'name') { this.sel = id; window.asicApi.showToast(i18n.name_required, 'info'); return; }
            this.remember();
            this.find(id).visible = false;
            if (this.sel === id) this.sel = null;
        },
        add(id) {
            const { w: W, h: H } = this.sheet();
            const [kind, key] = id.split('-');
            if (!key) {
                const [y, size, extra] = { name: [0.4, 30, { bold: true }], role: [0.5, 16, {}], paper_title: [0.56, 14, { italic: true }], number: [0.92, 10, {}], issued_date: [0.66, 13, {}] }[id];
                this.layout.elements.push({ id, type: 'text', text: `{${id}}`, x: round(W * 0.12), y: round(H * y), w: round(W * 0.76), size, align: 'center', bold: false, italic: false, spacing: 0, color: '#17261D', font: 'carlito', visible: true, ...extra });
                return;
            }
            const mate = this.find(`signature-${key}`);
            if (kind === 'stamp') {
                const at = mate?.visible ? { x: mate.x - 13, y: mate.y + mate.h / 2 - 14 } : this.spot(28, 28);
                const e = { id, type: 'image', source: id, x: round(Math.max(0, at.x)), y: round(at.y), w: 28, h: 28, opacity: 0.85, visible: true };
                const i = mate ? this.items().indexOf(mate) : this.items().length;
                this.layout.elements.splice(i, 0, e); // stempel di belakang tanda tangannya
                return;
            }
            this.layout.elements.push({ id, type: 'image', source: id, ...this.spot(45, 22), w: 45, h: 22, opacity: 1, visible: true });
        },
        // Tempat kosong di bagian bawah lembar, dari tengah ke samping.
        spot(w, h) {
            const { w: W, h: H } = this.sheet();
            const taken = this.items().filter((e) => e.type === 'image' && e.visible && !e.locked);
            for (const y of [0.72, 0.58, 0.84]) {
                for (const x of [0.5, 0.22, 0.78, 0.36, 0.64]) {
                    const at = { x: round(W * x - w / 2), y: round(Math.min(H - h - 4, H * y)) };
                    if (!taken.some((e) => at.x < e.x + e.w && at.x + w > e.x && at.y < e.y + e.h && at.y + h > e.y)) return at;
                }
            }
            return { x: round(W / 2 - w / 2), y: round(H * 0.72) };
        },
        remove() { if (this.current) this.hide(this.sel); },
        grow(step) {
            const e = this.current;
            if (!e) return;
            if (e.type === 'text') { this.set('size', Math.max(6, Math.min(90, e.size + step))); return; }
            this.remember();
            const k = Math.max(6, e.w * (step > 0 ? 1.1 : 1 / 1.1)) / e.w;
            Object.assign(e, { x: round(e.x - (e.w * k - e.w) / 2), y: round(e.y - (e.h * k - e.h) / 2), w: round(e.w * k), h: round(e.h * k) });
        },
        cycleAlign() { const list = ['left', 'center', 'right']; this.set('align', list[(list.indexOf(this.current.align) + 1) % 3]); },
        front() {
            const list = this.layout.elements;
            const i = list.indexOf(this.current);
            if (i < 0) return;
            this.remember();
            const [e] = list.splice(i, 1);
            if (i === list.length) list.splice(list.filter((x) => x.locked).length, 0, e); else list.push(e);
        },

        // ---------------------------------------------------------- template
        async upload(file) {
            if (!file) return;
            if (!['application/pdf', 'image/png', 'image/jpeg'].includes(file.type)) { window.asicApi.showToast(i18n.wrong_type, 'error'); return; }
            this.uploading = true;
            try {
                const data = new FormData();
                data.append('template', await templateImage(file));
                const r = await window.asicApi.upload(urls.upload, data);
                if (r.ok) this.useTemplate(r.data.data); else window.asicApi.showToast(r.errors?.template?.[0] || r.error || i18n.upload_failed, 'error');
            } catch { window.asicApi.showToast(i18n.upload_failed, 'error'); }
            this.uploading = false;
        },
        // Letak isian ikut menyesuaikan bila ukuran lembar berubah. Dari desain bawaan hanya nama, tanda tangan, dan stempel yang dibawa.
        useTemplate({ template, width, height }) {
            this.remember();
            const fresh = !this.layout.template;
            const [kx, ky] = [width / this.layout.width, height / this.layout.height];
            const elements = clone(this.items()).filter((e) => !e.locked && (!fresh || e.id === 'name' || e.type === 'image')).map((e) => {
                const at = { x: round(e.x * kx), y: round(e.y * ky) };
                return e.type === 'text' ? { ...e, ...at, w: round(e.w * kx), text: `{${e.id}}` } : { ...e, ...at };
            });
            this.layout = { ...this.layout, template, width, height, elements };
            this.sel = 'name';
            window.asicApi.showToast(i18n.template_ready, 'success');
        },
        useBuiltIn() { this.remember(); this.layout = clone(original); this.sel = null; },
        drop(event) { this.dropping = false; this.upload(event.dataTransfer.files[0]); },

        // ---------------------------------------------------------- simpan dan lihat
        async save() {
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
            this.previewing = true;
            const r = await window.asicApi.post(urls.draft, { layout: this.layout, listener: this.sample === 'listener' });
            this.previewing = false;
            if (!r.ok) { window.asicApi.showToast(r.error || i18n.save_failed, 'error'); return; }
            window.asicPreview(r.data.data.url, i18n.preview_title);
        },
    });
}
