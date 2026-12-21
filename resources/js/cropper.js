/**
 * Papan atur gambar sebelum diunggah: geser, perbesar/perkecil, putar, dan paskan dengan bingkai.
 *
 * window.asicCrop(berkas, { aspect, width, free, contain, title }) -> Promise<File|null>
 *   aspect  = lebar/tinggi bingkai (mis. 3/2)
 *   free    = bentuk bingkai dipilih pengguna
 *   contain = boleh lebih kecil dari bingkai (logo); sisi kosong menjadi transparan
 *
 * Otomatis untuk <input type="file" data-crop='{"aspect":1.5}'>: berkas pilihan diganti dengan hasilnya.
 */
const load = (file) => new Promise((resolve, reject) => {
    const image = new Image();
    image.onload = () => resolve(image);
    image.onerror = reject;
    image.src = URL.createObjectURL(file);
});

export function cropperComponent(i18n) {
    return {
        i18n, open: false, title: '', image: null, src: '', options: {}, resolve: null, file: null,
        aspect: 1.5, zoom: 1, min: 1, max: 4, x: 0, y: 0, turn: 0, frame: { w: 0, h: 0 }, pointers: new Map(), pinch: 0, busy: false, touched: false,

        async show({ file, options, resolve }) {
            this.resolve = resolve;
            this.file = file;
            this.options = options;
            try { this.image = await load(file); } catch { this.finish(file); return; } // bukan gambar yang bisa dibuka: biarkan server yang menilai
            this.src = this.image.src;
            this.title = options.title || this.i18n.title;
            this.turn = 0;
            this.touched = false;
            this.aspect = options.aspect || this.image.naturalWidth / this.image.naturalHeight;
            this.open = true;
            document.body.style.overflow = 'hidden';
            await this.$nextTick();
            await new Promise((done) => requestAnimationFrame(() => requestAnimationFrame(done))); // tunggu jendela punya ukuran
            this.fit();
            this.$refs.stage.focus({ preventScroll: true });
        },
        get size() { // ukuran gambar setelah diputar
            const { naturalWidth: w, naturalHeight: h } = this.image || { naturalWidth: 1, naturalHeight: 1 };
            return this.turn % 180 ? { w: h, h: w } : { w, h };
        },
        fit() {
            const stage = this.$refs.stage.getBoundingClientRect();
            const room = { w: stage.width - 40, h: stage.height - 40 };
            const w = Math.min(room.w, room.h * this.aspect);
            this.frame = { w, h: w / this.aspect };
            const cover = Math.max(this.frame.w / this.size.w, this.frame.h / this.size.h);
            const inside = Math.min(this.frame.w / this.size.w, this.frame.h / this.size.h);
            this.min = this.options.contain ? inside * 0.4 : cover;
            this.max = Math.max(cover * 5, this.min * 2);
            this.zoom = this.options.contain ? inside : cover;
            this.x = 0;
            // Foto tegak: mulai dari bagian atas, karena wajah biasanya di sana.
            this.y = this.options.contain ? 0 : Math.max(0, (this.size.h * this.zoom - this.frame.h) / 2) * 0.8;
        },
        shape(aspect) { this.aspect = aspect || this.size.w / this.size.h; this.fit(); },
        rotate() { this.turn = (this.turn + 90) % 360; if (this.options.free && !this.options.locked) this.aspect = 1 / this.aspect; this.fit(); },
        clamp() {
            if (this.options.contain) {
                const lx = (this.frame.w + this.size.w * this.zoom) / 2 - 10;
                const ly = (this.frame.h + this.size.h * this.zoom) / 2 - 10;
                this.x = Math.max(-lx, Math.min(lx, this.x));
                this.y = Math.max(-ly, Math.min(ly, this.y));
                return;
            }
            const lx = Math.max(0, (this.size.w * this.zoom - this.frame.w) / 2);
            const ly = Math.max(0, (this.size.h * this.zoom - this.frame.h) / 2);
            this.x = Math.max(-lx, Math.min(lx, this.x));
            this.y = Math.max(-ly, Math.min(ly, this.y));
        },
        zoomTo(value) {
            this.touched = true;
            const next = Math.max(this.min, Math.min(this.max, value));
            const k = next / this.zoom;
            this.zoom = next;
            this.x *= k;
            this.y *= k;
            this.clamp();
        },
        // Penggeser memakai skala 0-100 agar terasa rata di semua ukuran gambar.
        get slider() { return Math.round(100 * Math.log(this.zoom / this.min) / Math.log(this.max / this.min)); },
        set slider(v) { this.zoomTo(this.min * (this.max / this.min) ** (Number(v) / 100)); },
        down(e) { this.touched = true; this.pointers.set(e.pointerId, e); this.$refs.stage.setPointerCapture(e.pointerId); this.pinch = 0; },
        move(e) {
            const last = this.pointers.get(e.pointerId);
            if (!last) return;
            if (this.pointers.size === 1) { this.x += e.clientX - last.clientX; this.y += e.clientY - last.clientY; this.clamp(); }
            this.pointers.set(e.pointerId, e);
            if (this.pointers.size === 2) {
                const [a, b] = [...this.pointers.values()];
                const d = Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
                if (this.pinch) this.zoomTo(this.zoom * (d / this.pinch));
                this.pinch = d;
            }
        },
        up(e) { this.pointers.delete(e.pointerId); this.pinch = 0; },
        key(e) {
            const move = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[e.key];
            const step = e.shiftKey ? 20 : 4;
            if (move) { e.preventDefault(); this.x += move[0] * step; this.y += move[1] * step; this.clamp(); }
            if (e.key === '+' || e.key === '=') this.zoomTo(this.zoom * 1.08);
            if (e.key === '-') this.zoomTo(this.zoom / 1.08);
        },
        style() {
            const { naturalWidth: w, naturalHeight: h } = this.image || { naturalWidth: 0, naturalHeight: 0 };
            return `width:${w}px;height:${h}px;transform:translate(-50%,-50%) translate(${this.x}px,${this.y}px) rotate(${this.turn}deg) scale(${this.zoom});`;
        },
        async apply() {
            this.busy = true;
            // Tidak memperbesar melebihi resolusi asli.
            const width = Math.round(Math.min(this.options.width || 1200, Math.max(300, this.frame.w / this.zoom)));
            const height = Math.round(width / this.aspect);
            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            const png = this.options.contain || (this.options.free && this.file.type === 'image/png');
            if (!png) { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, width, height); }
            ctx.imageSmoothingQuality = 'high';
            const k = width / this.frame.w;
            ctx.translate(width / 2 + this.x * k, height / 2 + this.y * k);
            ctx.rotate(this.turn * Math.PI / 180);
            ctx.scale(this.zoom * k, this.zoom * k);
            ctx.drawImage(this.image, -this.image.naturalWidth / 2, -this.image.naturalHeight / 2);
            const blob = await new Promise((done) => canvas.toBlob(done, png ? 'image/png' : 'image/jpeg', 0.9));
            this.busy = false;
            const base = this.file.name.replace(/\.[^.]+$/, '');
            this.finish(new File([blob], `${base}.${png ? 'png' : 'jpg'}`, { type: blob.type }));
        },
        cancel() { this.finish(null); },
        finish(result) {
            if (this.src) URL.revokeObjectURL(this.src);
            this.open = false;
            this.src = '';
            this.image = null;
            this.pointers.clear();
            document.body.style.overflow = '';
            this.resolve?.(result);
            this.resolve = null;
        },
    };
}

export function registerCropper() {
    window.asicCrop = (file, options = {}) => new Promise((resolve) => {
        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { resolve(file); return; }
        window.dispatchEvent(new CustomEvent('asic-crop', { detail: { file, options, resolve } }));
    });

    // Ditangkap di document supaya juga berlaku untuk formulir yang dibuat Alpine belakangan.
    document.addEventListener('change', async (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.dataset.crop || input.dataset.cropped === '1') return;
        const file = input.files[0];
        if (!file) return;
        event.stopImmediatePropagation();
        const result = await window.asicCrop(file, JSON.parse(input.dataset.crop));
        const data = new DataTransfer();
        if (result) data.items.add(result);
        input.files = data.files;
        input.dataset.cropped = '1';
        input.dispatchEvent(new Event('change', { bubbles: true }));
        delete input.dataset.cropped;
        // Contoh kecil hasil potongan tepat di bawah tombol pilih berkas.
        input.parentElement.querySelector('[data-crop-preview]')?.remove();
        if (!result) return;
        const preview = new Image();
        preview.src = URL.createObjectURL(result);
        preview.alt = '';
        preview.dataset.cropPreview = '';
        preview.className = 'mt-2 max-h-32 max-w-full rounded-[10px] bg-surface-container-high';
        input.insertAdjacentElement('afterend', preview);
    }, true);
}
