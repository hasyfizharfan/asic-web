/**
 * Papan desain sertifikat: geser, ubah ukuran, dan atur teks/gambar di atas lembar A4 mendatar (297 x 210 mm).
 * Posisi disimpan dalam milimeter, sama dengan yang dipakai PDF (App\Support\CertificateLayout).
 */
const W = 297;
const H = 210;
const SNAP = 1.4; // mm
const PT = 0.352778; // 1 pt dalam mm
const round = (v) => Math.round(v * 10) / 10;
const clone = (v) => JSON.parse(JSON.stringify(v));

export default function certificateDesigner({ layout, samples, urls, i18n }) {
    return {
        layout, i18n, sel: null, scale: 3, guides: { x: null, y: null }, sample: 'presenter',
        past: [], future: [], saved: JSON.stringify(layout), saving: false, previewing: false, uploading: false, ratios: {}, version: Date.now(),

        init() {
            const fit = () => { this.scale = this.$refs.paper.clientWidth / W; };
            fit();
            new ResizeObserver(fit).observe(this.$refs.paper);
            window.addEventListener('beforeunload', (e) => { if (this.dirty) e.preventDefault(); });
        },
        get dirty() { return JSON.stringify(this.layout) !== this.saved; },
        get current() { return this.layout.elements.find((e) => e.id === this.sel) || null; },
        get values() { return samples[this.sample]; },

        // ---------------------------------------------------------- tampilan
        text(e) {
            let missing = false;
            const out = e.text.replace(/\{([a-z_]+)\}/g, (all, key) => {
                if (!(key in this.values)) return all;
                if (!this.values[key]) missing = true;
                return this.values[key];
            });
            return missing ? '' : out;
        },
        name(e) { return e.label || (e.type === 'text' ? e.text.slice(0, 28) : this.i18n.image); },
        url(source) { return `${urls.asset}/${source}?v=${this.version}`; },
        box(e) {
            const s = this.scale;
            const base = `left:${e.x * s}px;top:${e.y * s}px;width:${e.w * s}px;`;
            if (e.type === 'image') return `${base}height:${e.h * s}px;opacity:${e.opacity ?? 1};`;
            return `${base}font-family:${e.font === 'times' ? "'Times New Roman',Tinos,serif" : 'CarlitoPDF,Carlito,Calibri,sans-serif'};font-size:${e.size * PT * s}px;line-height:1.2;`
                + `font-weight:${e.bold ? 700 : 400};font-style:${e.italic ? 'italic' : 'normal'};text-align:${e.align};letter-spacing:${e.spacing * s}px;color:${e.color};min-height:${e.size * PT * 1.2 * s}px;`;
        },
        frame(gap, thick) {
            const inset = (this.layout.frame.inset + gap) * this.scale;
            return `inset:${inset}px;border:${Math.max(1, thick * this.scale)}px solid ${this.layout.frame.color};`;
        },

        // ---------------------------------------------------------- riwayat
        remember() {
            this.past.push(JSON.stringify(this.layout));
            if (this.past.length > 80) this.past.shift();
            this.future = [];
        },
        undo() { this.travel(this.past, this.future); },
        redo() { this.travel(this.future, this.past); },
        travel(from, to) {
            if (!from.length) return;
            to.push(JSON.stringify(this.layout));
            this.layout = JSON.parse(from.pop());
            if (!this.current) this.sel = null;
        },

        // ---------------------------------------------------------- geser dan ubah ukuran
        height(e) {
            if (e.type === 'image') return e.h;
            const node = this.$refs.paper.querySelector(`[data-el="${e.id}"]`);
            return node ? node.offsetHeight / this.scale : e.size * PT * 1.2;
        },
        start(event, e, mode = 'move') {
            if (event.button) return;
            event.preventDefault();
            this.sel = e.id;
            this.$refs.paper.focus({ preventScroll: true });
            const before = JSON.stringify(this.layout);
            const from = { px: event.clientX, py: event.clientY, x: e.x, y: e.y, w: e.w, h: e.h ?? this.height(e) };
            const ratio = e.type === 'image' ? from.w / from.h : null;
            let moved = false;
            const move = (ev) => {
                const dx = (ev.clientX - from.px) / this.scale;
                const dy = (ev.clientY - from.py) / this.scale;
                if (!moved && Math.hypot(dx, dy) < 0.4) return;
                moved = true;
                const item = this.current;
                if (!item) return;
                if (mode === 'move') {
                    let x = from.x + dx;
                    let y = from.y + dy;
                    if (!ev.altKey) ({ x, y } = this.snap(item, x, y, from.w, from.h));
                    item.x = round(x);
                    item.y = round(y);
                    return;
                }
                // Sudut kanan bawah untuk gambar (perbandingan tetap); sisi kanan/kiri untuk lebar teks.
                if (mode === 'left') {
                    const w = Math.max(8, from.w - dx);
                    item.x = round(from.x + from.w - w);
                    item.w = round(w);
                } else {
                    item.w = round(Math.max(6, from.w + dx));
                    if (ratio) item.h = round(ev.shiftKey ? Math.max(6, from.h + dy) : item.w / ratio);
                }
            };
            const stop = () => {
                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', stop);
                window.removeEventListener('pointercancel', stop);
                this.guides = { x: null, y: null };
                if (moved) { this.past.push(before); this.future = []; }
            };
            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', stop);
            window.addEventListener('pointercancel', stop);
        },
        // Menempel ke garis tengah lembar dan ke tepi/tengah elemen lain (tahan Alt untuk bebas).
        snap(item, x, y, w, h) {
            const others = this.layout.elements.filter((o) => o.id !== item.id && o.visible);
            const lines = (size, pos, len) => [size / 2, ...others.flatMap((o) => { const l = len(o); return [pos(o), pos(o) + l / 2, pos(o) + l]; })];
            const best = (value, len, targets) => {
                let hit = null;
                targets.forEach((t) => [0, len / 2, len].forEach((off) => {
                    const d = t - (value + off);
                    if (Math.abs(d) < SNAP && (!hit || Math.abs(d) < Math.abs(hit.d))) hit = { d, line: t };
                }));
                return hit;
            };
            const hx = best(x, w, lines(W, (o) => o.x, (o) => o.w));
            const hy = best(y, h, lines(H, (o) => o.y, (o) => this.height(o)));
            this.guides = { x: hx ? hx.line : null, y: hy ? hy.line : null };
            return { x: x + (hx?.d || 0), y: y + (hy?.d || 0) };
        },
        key(event) {
            const mod = event.ctrlKey || event.metaKey;
            if (mod && event.key.toLowerCase() === 'z') { event.preventDefault(); event.shiftKey ? this.redo() : this.undo(); return; }
            if (mod && event.key.toLowerCase() === 'y') { event.preventDefault(); this.redo(); return; }
            const e = this.current;
            if (!e) return;
            const step = event.shiftKey ? 5 : 0.5;
            const move = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] }[event.key];
            if (move) { event.preventDefault(); this.remember(); e.x = round(e.x + move[0]); e.y = round(e.y + move[1]); }
            if (event.key === 'Delete' || event.key === 'Backspace') { event.preventDefault(); this.remove(); }
            if (event.key === 'Escape') this.sel = null;
        },

        // ---------------------------------------------------------- perintah
        set(key, value) { if (!this.current || this.current[key] === value) return; this.remember(); this.current[key] = value; },
        center(axis) {
            const e = this.current;
            if (!e) return;
            this.remember();
            if (axis === 'x') e.x = round((W - e.w) / 2); else e.y = round((H - this.height(e)) / 2);
        },
        order(delta) {
            const list = this.layout.elements;
            const i = list.findIndex((e) => e.id === this.sel);
            const j = i + delta;
            if (i < 0 || j < 0 || j >= list.length) return;
            this.remember();
            [list[i], list[j]] = [list[j], list[i]];
        },
        newId() { return Math.random().toString(36).slice(2, 10); },
        addText() {
            this.remember();
            const e = { id: this.newId(), type: 'text', label: '', text: this.i18n.new_text, x: 98.5, y: 95, w: 100, size: 16, align: 'center', bold: false, italic: false, spacing: 0, color: '#17261D', font: 'carlito', visible: true };
            this.layout.elements.push(e);
            this.sel = e.id;
        },
        addBuiltIn(source) {
            this.remember();
            const e = { id: this.newId(), type: 'image', label: this.i18n.sources[source], source, x: 128.5, y: 90, w: 40, h: 30, opacity: 1, visible: true };
            this.layout.elements.push(e);
            this.sel = e.id;
        },
        insert(token) {
            const area = this.$refs.textarea;
            const e = this.current;
            if (!e) return;
            this.remember();
            const at = area?.selectionStart ?? e.text.length;
            e.text = `${e.text.slice(0, at)}{${token}}${e.text.slice(area?.selectionEnd ?? at)}`;
            this.$nextTick(() => { area?.focus(); area?.setSelectionRange(at + token.length + 2, at + token.length + 2); });
        },
        duplicate() {
            if (!this.current) return;
            this.remember();
            const e = { ...clone(this.current), id: this.newId(), x: round(this.current.x + 4), y: round(this.current.y + 4) };
            this.layout.elements.push(e);
            this.sel = e.id;
        },
        remove() {
            if (!this.current) return;
            this.remember();
            this.layout.elements = this.layout.elements.filter((e) => e.id !== this.sel);
            this.sel = null;
        },
        async upload(event, target) {
            const file = event.target.files[0];
            event.target.value = '';
            if (!file) return;
            const cropped = target === 'background'
                ? await window.asicCrop(file, { aspect: W / H, width: 2400, title: this.i18n.background })
                : await window.asicCrop(file, { free: true, width: 1600, title: this.i18n.add_image });
            if (!cropped) return;
            this.uploading = true;
            const data = new FormData();
            data.append('image', cropped);
            const r = await window.asicApi.upload(urls.upload, data);
            this.uploading = false;
            if (!r.ok) { window.asicApi.showToast(r.errors?.image?.[0] || r.error || this.i18n.upload_failed); return; }
            this.remember();
            const { source, ratio } = r.data.data;
            if (target === 'background') { this.layout.background = source; return; }
            const w = Math.min(60, 40 * ratio);
            const e = { id: this.newId(), type: 'image', label: file.name.slice(0, 40), source, x: round((W - w) / 2), y: 85, w: round(w), h: round(w / ratio), opacity: 1, visible: true };
            this.layout.elements.push(e);
            this.sel = e.id;
        },
        async save() {
            this.saving = true;
            const r = await window.asicApi.put(urls.save, { layout: this.layout });
            this.saving = false;
            if (!r.ok) { window.asicApi.showToast(r.error || this.i18n.save_failed); return; }
            this.layout = r.data.data;
            this.saved = JSON.stringify(this.layout);
            window.asicApi.showToast(r.data.message, 'success');
        },
        async preview() {
            this.previewing = true;
            const r = await window.asicApi.post(urls.draft, { layout: this.layout, listener: this.sample === 'listener' });
            this.previewing = false;
            if (!r.ok) { window.asicApi.showToast(r.error || this.i18n.save_failed); return; }
            window.asicPreview(r.data.data.url, this.i18n.preview_title);
        },
        async reset() {
            if (!window.confirm(this.i18n.reset_confirm)) return;
            const r = await window.asicApi.delete(urls.save);
            if (!r.ok) return;
            this.remember();
            this.layout = r.data.data;
            this.saved = JSON.stringify(this.layout);
            this.sel = null;
        },
    };
}
