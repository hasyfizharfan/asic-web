/**
 * Gerak antarmuka ASIC. Gaya "Jelly Radio", "Code Slots", dan "Scroll Expand" mengikuti contoh React Bits
 * (https://reactbits.dev, Copyright (c) 2026 David Haz, lihat REACT-BITS-LICENSE.md), ditulis ulang untuk Blade + Alpine.
 * Semua gerak dimatikan bila pengguna memilih gerak minimal di perangkatnya.
 */
const still = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
const smoothstep = (a, b, x) => { const t = clamp((x - a) / (b - a), 0, 1); return t * t * (3 - 2 * t); };
document.documentElement.classList.add('js');

/* ---------- Tema membesar saat digulir ---------- */
function scrollExpand(root) {
    if (still()) return;
    const stage = root.querySelector('.asic-expand__stage');
    const frame = root.querySelector('.asic-expand__frame');
    const media = root.querySelector('.asic-expand__media');
    const title = root.querySelector('.asic-expand__title');
    const overlay = root.querySelector('.asic-expand__overlay');
    const scrim = root.querySelector('.asic-expand__scrim');
    root.classList.add('is-live');
    let current = 0; let running = false; let last = 0;
    const draw = (p) => {
        const e = smoothstep(0, 1, p);
        const x = (window.innerWidth < 768 ? 14 : 29) * (1 - e);
        const y = (window.innerWidth < 768 ? 27 : 21) * (1 - e);
        frame.style.clipPath = `inset(${y}% ${x}%)`;
        media.style.transform = `scale(${1.35 - 0.35 * e})`;
        scrim.style.opacity = String(0.12 + 0.64 * e);
        const out = smoothstep(0.3, 0.7, p);
        title.style.opacity = String(1 - out);
        title.style.transform = `translateY(${-28 * out}px) scale(${1 + 0.08 * out})`;
        const inn = smoothstep(0.62, 0.95, p);
        overlay.style.opacity = String(inn);
        overlay.style.transform = `translateY(${24 * (1 - inn)}px)`;
    };
    // Selesai membesar di 80% jarak gulir; sisanya untuk membaca tema.
    const target = () => clamp(-root.getBoundingClientRect().top / ((root.offsetHeight - stage.offsetHeight) * 0.8), 0, 1);
    const tick = (now) => {
        const dt = Math.min(0.05, (now - (last || now - 16)) / 1000); last = now;
        const goal = target();
        current += (goal - current) * (1 - Math.exp(-dt / 0.1));
        if (Math.abs(goal - current) < 0.0005) { current = goal; running = false; last = 0; }
        draw(current);
        if (running) requestAnimationFrame(tick);
    };
    const kick = () => { if (!running) { running = true; requestAnimationFrame(tick); } };
    window.addEventListener('scroll', kick, { passive: true });
    window.addEventListener('resize', kick);
    current = target(); draw(current);
}
document.querySelectorAll('[data-scroll-expand]').forEach(scrollExpand);

/* ---------- Linimasa terisi saat terlihat ---------- */
const reveals = document.querySelectorAll('[data-reveal]');
if (reveals.length) {
    const seen = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (entry.isIntersecting) { entry.target.classList.add('is-in'); seen.unobserve(entry.target); }
    }), { rootMargin: '0px 0px -12% 0px' });
    reveals.forEach((node) => seen.observe(node));
}

/* ---------- Serat di hero: kodenya hanya diunduh di halaman yang memakainya ---------- */
document.querySelectorAll('[data-ghost-fibers]').forEach((node) => {
    const start = () => import('./ghost-fibers.js').then(({ mountGhostFibers }) => {
        const small = window.innerWidth < 768;
        if (mountGhostFibers(node, small ? { layers: 1, threads: 54, density: 0.6, dpr: 1, mouseInteraction: false } : {})) node.classList.add('is-ready');
        else node.remove();
    }).catch(() => node.remove());
    if ('requestIdleCallback' in window) requestIdleCallback(start, { timeout: 1200 }); else setTimeout(start, 300);
});

/* ---------- Pindah ke halaman masuk/daftar: panel tumbuh dari tombol sampai memenuhi layar ---------- */
const photoFor = (href) => (href.includes('register') ? '/images/asic/photos/farmers-planting.jpg' : '/images/asic/photos/farmer-field.jpg');
const warmed = new Set();
const warm = (link) => {
    if (warmed.has(link.href)) return;
    warmed.add(link.href);
    new Image().src = photoFor(link.href);
    const hint = document.createElement('link');
    hint.rel = 'prefetch'; hint.href = link.href;
    document.head.append(hint);
};
const expandLink = (event) => event.target instanceof Element && event.target.closest('a[data-expand]');
['pointerover', 'touchstart', 'focusin'].forEach((type) => document.addEventListener(type, (event) => { const link = expandLink(event); if (link) warm(link); }, { passive: true }));
document.addEventListener('click', (event) => {
    const link = expandLink(event);
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || still()) return;
    event.preventDefault();
    if (document.querySelector('.asic-curtain')) return;
    const r = link.getBoundingClientRect();
    const curtain = document.createElement('div');
    curtain.className = 'asic-curtain';
    curtain.innerHTML = '<img class="asic-curtain__photo" alt=""><img class="asic-curtain__logo" src="/images/asic/logo-asic-2027.png" alt="">';
    curtain.firstElementChild.src = photoFor(link.href);
    document.body.append(curtain);
    const timing = { duration: 680, easing: 'cubic-bezier(.7, 0, .15, 1)', fill: 'forwards' };
    const grow = curtain.animate([
        { clipPath: `inset(${r.top}px ${window.innerWidth - r.right}px ${window.innerHeight - r.bottom}px ${r.left}px)` },
        { clipPath: 'inset(0px 0px 0px 0px)' },
    ], timing);
    curtain.firstElementChild.animate([{ transform: 'scale(1.35)' }, { transform: 'scale(1)' }], timing);
    curtain.lastElementChild.animate([{ opacity: 0, transform: 'translate(-50%, -30%)' }, { opacity: 1, transform: 'translate(-50%, -50%)' }], { duration: 380, delay: 300, easing: 'ease-out', fill: 'both' });
    let gone = false;
    const leave = () => {
        if (gone) return;
        gone = true;
        try { sessionStorage.setItem('asic-expand', String(Date.now())); } catch { /* penyimpanan diblokir: halaman tujuan tampil biasa */ }
        window.location.assign(link.href);
    };
    grow.finished.then(leave, leave);
    setTimeout(leave, 1200); // tab di latar belakang menghentikan animasi; tetap pindah halaman
});
// Tombol Kembali memulihkan halaman beserta tirainya; bersihkan.
window.addEventListener('pageshow', (event) => { if (event.persisted) document.querySelectorAll('.asic-curtain:not(#asic-arrive)').forEach((node) => node.remove()); });

/* ---------- Pilihan kenyal: yang dipilih membesar dan mendorong tetangganya ---------- */
const springAt = (t, stiffness, mass, bounce) => {
    const w0 = Math.sqrt(stiffness / mass); const zeta = clamp(1 - bounce, 0.15, 0.99); const wd = w0 * Math.sqrt(1 - zeta * zeta);
    return 1 - Math.exp(-zeta * w0 * t) * (Math.cos(wd * t) + ((zeta * w0) / wd) * Math.sin(wd * t));
};
function jelly(group, instant) {
    const swell = Number(group.dataset.swell || 0.1); const barge = Number(group.dataset.barge || 4);
    const items = [...group.querySelectorAll('label')].filter((label) => label.closest('[x-jelly]') === group && label.offsetWidth);
    const at = items.findIndex((label) => label.querySelector('input')?.checked);
    if (at < 0) return;
    const chosen = items[at]; const push = (chosen.offsetWidth * swell) / 2 + barge;
    items.forEach((label, i) => {
        const near = Math.abs(i - at); const sameRow = Math.abs(label.offsetTop - chosen.offsetTop) < 4;
        const x = i === at || !sameRow ? 0 : Math.sign(i - at) * push * (near < 2 ? 1 : 0.72);
        const s = i === at ? 1 + swell : 1 - 0.04 / near;
        const from = new DOMMatrix(getComputedStyle(label).transform);
        const to = `translateX(${x}px) scale(${s})`;
        label.getAnimations().filter((a) => a.id === 'jelly').forEach((a) => a.cancel());
        label.style.transform = to;
        if (instant || still()) return;
        const delay = Math.min(near, 3) * 0.022;
        const frames = Array.from({ length: 46 }, (_, n) => {
            const t = n / 60 - delay;
            const run = (k, m, b, late = 0) => (t - late <= 0 ? 0 : springAt(t - late, k, m, b));
            const mix = (a, b, e) => a + (b - a) * e;
            return { transform: `translateX(${mix(from.e, x, run(580, 0.9, 0.25))}px) scale(${mix(from.a, s, run(720, 0.8, 0.55))}, ${mix(from.d, s, run(500, 0.95, 0.35, 0.032))})` };
        });
        label.animate(frames, { duration: 750, easing: 'linear' }).id = 'jelly';
    });
}

export function registerMotion(Alpine) {
    // <div x-jelly="variabelPilihan">: bergerak setiap variabel berubah, dan dihitung ulang tanpa gerak bila lebarnya berubah.
    Alpine.directive('jelly', (el, { expression }, { evaluateLater, effect, cleanup }) => {
        const read = evaluateLater(expression);
        let before;
        effect(() => read((value) => {
            const first = before === undefined; const same = before === value;
            before = value;
            if (!same || first) Alpine.nextTick(() => requestAnimationFrame(() => jelly(el, first)));
        }));
        let width = 0;
        const resize = new ResizeObserver(() => { if (el.offsetWidth !== width) { width = el.offsetWidth; jelly(el, true); } });
        resize.observe(el);
        cleanup(() => resize.disconnect());
    });

    Alpine.data('codeSlots', (email) => ({
        code: '', focused: false, busy: false, failed: false, status: 'idle', message: '',
        caretToEnd(event) { const n = event.target.value.length; if (event.target.selectionStart !== n || event.target.selectionEnd !== n) event.target.setSelectionRange(n, n); },
        type(event) {
            this.code = event.target.value.replace(/\D/g, '').slice(0, 6);
            event.target.value = this.code;
            this.message = ''; this.failed = false;
            if (this.code.length === 6) this.verify();
        },
        async verify() {
            this.busy = true;
            const result = await window.asicApi.post('/api/email/verify-code', { email: email(), code: this.code });
            this.busy = false;
            if (result.ok) {
                this.status = 'ok';
                setTimeout(() => window.location.assign(result.data?.data?.redirect_url || '/login'), still() ? 200 : 950);
                return;
            }
            this.status = 'error'; this.failed = true; this.message = result.error || result.data?.message || '';
            setTimeout(() => { this.code = ''; this.$refs.code.value = ''; this.status = 'idle'; this.$refs.code.focus(); }, 700);
        },
        async resend() {
            this.busy = true;
            const result = await window.asicApi.post('/api/email/verification-notification', { email: email() });
            this.busy = false; this.failed = !result.ok;
            this.message = result.data?.message || result.error || '';
            this.$refs.code.focus();
        },
    }));
}
