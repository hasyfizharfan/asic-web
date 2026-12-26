/**
 * Panduan interaktif portal (App\Support\GuidedTour, components/ui/tour.blade.php).
 * Menyorot elemen [data-tour], menggulirnya ke layar, dan menaruh kartu penjelasan di dekatnya.
 */
const PAD = 8;
const GAP = 14;
const EDGE = 12;
const wait = (ms) => new Promise((done) => { setTimeout(done, ms); });
const find = (target) => [...document.querySelectorAll('[data-tour]')].find((el) => el.dataset.tour === target && el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden');

export default function guidedTour({ page, overview, auto, key: storageKey, i18n }) {
    return {
        i18n, list: [], i: 0, on: false, ready: false, ticket: 0, back: null, spot: '', place: '',

        get step() { return this.list[this.i] || { title: '', body: '' }; },

        init() {
            this.onMove = () => { if (this.on) this.measure(); };
            window.addEventListener('resize', this.onMove);
            window.addEventListener('scroll', this.onMove, true);
            if (auto && !this.seen()) setTimeout(() => { if (!this.on) this.start(); }, 900);
        },
        destroy() {
            window.removeEventListener('resize', this.onMove);
            window.removeEventListener('scroll', this.onMove, true);
        },
        // Tanpa localStorage (mode privat tertentu) panduan tidak dibuka otomatis, agar tidak muncul terus.
        seen() { try { return localStorage.getItem(storageKey) === '1'; } catch { return true; } },
        remember() { try { localStorage.setItem(storageKey, '1'); } catch { /* diabaikan */ } },

        async start() {
            if (this.on) return;
            const ready = (steps) => steps.filter((s) => find(s.target));
            const own = ready(page);
            this.list = own.length ? own : ready(overview);
            if (!this.list.length) return;
            this.back = document.activeElement;
            this.remember();
            await this.go(0);
        },
        async go(index) {
            const ticket = ++this.ticket;
            this.i = index;
            const inMenu = this.step.target.startsWith('menu:');
            const drawer = window.innerWidth < 1024;
            if (drawer && this.sidebarOpen !== inMenu) {
                this.sidebarOpen = inMenu;
                await wait(230);
                if (ticket !== this.ticket) return;
            }
            const el = find(this.step.target);
            if (!el) { this.stop(); return; }
            const tall = el.offsetHeight > window.innerHeight * 0.55;
            el.scrollIntoView({ block: tall ? 'start' : 'center', behavior: 'instant' });
            // Bagian tinggi: sisakan ruang untuk bilah atas yang menempel.
            if (tall && !inMenu) window.scrollBy({ top: -84, behavior: 'instant' });
            this.on = true;
            await this.$nextTick(); // teks langkah baru harus masuk dulu karena menentukan tinggi kartu
            // x-show menampilkan kartu lewat setTimeout; tanpa jeda ini ukurannya masih 0.
            if (!this.ready) await wait(30);
            if (ticket !== this.ticket) return;
            this.measure();
            this.$refs.next.focus({ preventScroll: true });
            if (!this.ready) requestAnimationFrame(() => { this.ready = this.on; });
        },
        measure() {
            const el = find(this.step.target);
            if (!el) return;
            const r = el.getBoundingClientRect();
            const W = document.documentElement.clientWidth;
            const H = window.innerHeight;
            const left = Math.max(r.left - PAD, 4);
            const top = Math.max(r.top - PAD, 4);
            const right = Math.min(r.right + PAD, W - 4);
            const card = this.$refs.card;
            const w = card.offsetWidth;
            const h = card.offsetHeight;
            let bottom = Math.min(r.bottom + PAD, H - 4);
            const clamp = (v, max) => Math.min(Math.max(v, EDGE), Math.max(max, EDGE));
            const midX = clamp((left + right) / 2 - w / 2, W - w - EDGE);
            const midY = clamp(top, H - h - EDGE);
            let x = midX;
            let y;
            if (this.step.target.startsWith('menu:') && right + GAP + w + EDGE <= W) { x = right + GAP; y = midY; }
            else if (bottom + GAP + h + EDGE <= H) y = bottom + GAP;
            else if (top - GAP - h >= EDGE) y = top - GAP - h;
            else if (right + GAP + w + EDGE <= W) { x = right + GAP; y = midY; }
            else if (left - GAP - w >= EDGE) { x = left - GAP - w; y = midY; }
            else { y = H - h - EDGE; bottom = Math.max(top + 60, Math.min(bottom, y - GAP)); } // sasaran memenuhi layar: sorotan dipendekkan
            this.spot = `transform:translate(${left}px,${top}px);width:${right - left}px;height:${bottom - top}px`;
            this.place = `transform:translate(${Math.round(x)}px,${Math.round(y)}px)`;
        },
        stop() {
            if (!this.on) return;
            const finished = this.i + 1 >= this.list.length;
            this.ticket++;
            this.on = false;
            this.ready = false;
            if (window.innerWidth < 1024) this.sidebarOpen = false;
            (this.back?.isConnected && this.back !== document.body ? this.back : find('tour'))?.focus({ preventScroll: true });
            if (!finished) window.Alpine.store('toast').show(this.i18n.again, 'success', 5000);
        },
        key(event) {
            if (!this.on) return;
            if (event.key === 'Escape') { event.stopPropagation(); this.stop(); return; }
            if (event.key === 'ArrowRight' && this.i + 1 < this.list.length) this.go(this.i + 1);
            if (event.key === 'ArrowLeft' && this.i > 0) this.go(this.i - 1);
            if (event.key !== 'Tab') return;
            const items = [...this.$refs.card.querySelectorAll('button')].filter((b) => b.offsetParent);
            const at = items.indexOf(document.activeElement);
            event.preventDefault();
            items[(at + (event.shiftKey ? -1 : 1) + items.length) % items.length].focus();
        },
    };
}
