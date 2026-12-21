/**
 * Dasar bersama papan desain (sertifikat dan surat): geser, ubah ukuran, garis bantu, zum, urungkan.
 * Semua posisi dalam milimeter. Komponen pemakai menyediakan items(), snapshot(), dan restore().
 */
export const PT = 0.352778; // 1 pt dalam mm
const SNAP = 1.4; // mm
export const round = (v) => Math.round(v * 10) / 10;

/** Gabungkan objek tanpa menjalankan getter-nya. */
export const extend = (base, extra) => Object.defineProperties(base, Object.getOwnPropertyDescriptors(extra));

export function studio({ width, height }) {
    return {
        sel: null, editing: null, scale: 3, zoom: 1, guides: { x: null, y: null }, past: [], future: [], busyDrag: false, help: false,

        mountStudio(helpKey) {
            const fit = () => { if (this.$refs.paper) this.scale = this.$refs.paper.clientWidth / width; };
            new ResizeObserver(fit).observe(this.$refs.paper);
            fit();
            window.addEventListener('beforeunload', (e) => { if (this.dirty) e.preventDefault(); });
            // Pertama kali dibuka: tampilkan cara pakainya.
            try { this.help = localStorage.getItem(helpKey) !== '1'; } catch { /* penyimpanan browser dimatikan */ }
            this.$watch('help', (open) => { if (!open) { try { localStorage.setItem(helpKey, '1'); } catch { /* abaikan */ } } });
        },
        origin() { return { x: 0, y: 0 }; },
        get current() { return this.items().find((e) => e.id === this.sel) || null; },
        get zoomLabel() { return `${Math.round(this.zoom * 100)}%`; },
        zoomBy(step) { this.zoom = Math.max(0.5, Math.min(3, Math.round((this.zoom + step) * 100) / 100)); },

        // ---------------------------------------------------------- riwayat
        remember() {
            this.past.push(this.snapshot());
            if (this.past.length > 80) this.past.shift();
            this.future = [];
        },
        undo() { this.travel(this.past, this.future); },
        redo() { this.travel(this.future, this.past); },
        travel(from, to) {
            if (!from.length) return;
            to.push(this.snapshot());
            this.restore(from.pop());
            this.editing = null;
            if (!this.current) this.sel = null;
        },
        set(key, value) { if (!this.current || this.current[key] === value) return; this.remember(); this.current[key] = value; },

        // ---------------------------------------------------------- geser dan ubah ukuran
        heightOf(e) {
            if (e.h) return e.h;
            const node = this.$refs.paper.querySelector(`[data-el="${e.id}"]`);
            return node ? node.offsetHeight / this.scale : (e.size || 12) * PT * 1.2;
        },
        start(event, e, mode = 'move') {
            if (event.button || this.editing === e.id) return;
            event.preventDefault();
            if (this.editing) this.finishEdit?.();
            this.sel = e.id;
            this.$refs.paper.focus({ preventScroll: true });
            const before = this.snapshot();
            const from = { px: event.clientX, py: event.clientY, x: e.x, y: e.y, w: e.w, h: this.heightOf(e), size: e.size };
            const ratio = from.w / from.h;
            let moved = false;
            const move = (ev) => {
                const dx = (ev.clientX - from.px) / this.scale;
                const dy = (ev.clientY - from.py) / this.scale;
                if (!moved && Math.hypot(dx, dy) < 0.4) return;
                moved = true;
                this.busyDrag = true;
                const item = this.current;
                if (!item) return;
                if (mode === 'move') {
                    let x = from.x + dx;
                    let y = from.y + dy;
                    if (!ev.altKey) ({ x, y } = this.snap(item, x, y, from.w, from.h));
                    item.x = round(x);
                    item.y = round(y);
                } else if (mode === 'left') {
                    const w = Math.max(8, from.w - dx);
                    item.x = round(from.x + from.w - w);
                    item.w = round(w);
                } else if (mode === 'right') {
                    item.w = round(Math.max(6, from.w + dx));
                } else { // sudut: gambar dan bentuk berubah ukuran, teks membesar atau mengecil
                    const w = Math.max(5, from.w + (Math.abs(dx) > Math.abs(dy) * ratio ? dx : dy * ratio));
                    if (item.type === 'text') item.size = Math.max(6, Math.min(90, Math.round(from.size * (w / from.w) * 2) / 2));
                    if (item.type === 'shape') { item.w = round(Math.max(1, from.w + dx)); item.h = round(Math.max(0.3, from.h + dy)); return; }
                    item.w = round(w);
                    if (item.type !== 'text') item.h = round(w / ratio);
                }
            };
            const stop = () => {
                ['pointermove', 'pointerup', 'pointercancel'].forEach((name) => window.removeEventListener(name, name === 'pointermove' ? move : stop));
                this.guides = { x: null, y: null };
                this.busyDrag = false;
                if (moved) { this.past.push(before); this.future = []; }
            };
            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', stop);
            window.addEventListener('pointercancel', stop);
        },
        // Menempel ke tengah lembar dan ke tepi/tengah bagian lain (tahan Alt untuk bebas).
        snap(item, x, y, w, h) {
            const o = this.origin();
            const others = this.items().filter((i) => i.id !== item.id && i.visible);
            const lines = (size, pos, len, base) => [size / 2 - base, ...others.flatMap((i) => { const l = len(i); return [pos(i), pos(i) + l / 2, pos(i) + l]; })];
            const best = (value, len, targets) => {
                let hit = null;
                targets.forEach((t) => [0, len / 2, len].forEach((off) => {
                    const d = t - (value + off);
                    if (Math.abs(d) < SNAP && (!hit || Math.abs(d) < Math.abs(hit.d))) hit = { d, line: t };
                }));
                return hit;
            };
            const hx = best(x, w, lines(width, (i) => i.x, (i) => i.w, o.x));
            const hy = best(y, h, lines(height, (i) => i.y, (i) => this.heightOf(i), o.y));
            this.guides = { x: hx ? hx.line + o.x : null, y: hy ? hy.line + o.y : null };
            return { x: x + (hx?.d || 0), y: y + (hy?.d || 0) };
        },
        center(axis) {
            const e = this.current;
            if (!e) return;
            this.remember();
            const o = this.origin();
            if (axis === 'x') e.x = round((width - e.w) / 2 - o.x); else e.y = round((height - this.heightOf(e)) / 2 - o.y);
        },
        studioKey(event) {
            if (this.editing) return;
            const mod = event.ctrlKey || event.metaKey;
            const key = event.key.toLowerCase();
            if (mod && key === 'z') { event.preventDefault(); event.shiftKey ? this.redo() : this.undo(); return; }
            if (mod && key === 'y') { event.preventDefault(); this.redo(); return; }
            if (mod && key === 's') { event.preventDefault(); this.save(); return; }
            if (mod && key === 'd' && this.duplicate) { event.preventDefault(); this.duplicate(); return; }
            const e = this.current;
            if (!e) return;
            const step = event.shiftKey ? 5 : 0.5;
            const move = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] }[event.key];
            if (move) { event.preventDefault(); this.remember(); e.x = round(e.x + move[0]); e.y = round(e.y + move[1]); }
            if ((event.key === 'Delete' || event.key === 'Backspace') && this.remove) { event.preventDefault(); this.remove(); }
            if (event.key === 'Enter' && e.type === 'text') { event.preventDefault(); this.edit(e); }
            if (event.key === 'Escape') this.sel = null;
        },
        // Bilah kecil di atas bagian terpilih; pindah ke bawah bila terlalu dekat tepi atas.
        bar(e) {
            const o = this.origin();
            const top = (e.y + o.y) * this.scale;
            const y = top > 54 ? top - 50 : top + this.heightOf(e) * this.scale + 14;
            const x = Math.max(80, Math.min(width * this.scale - 80, (e.x + o.x + e.w / 2) * this.scale));
            return `left:${x}px;top:${y}px;`;
        },
    };
}
