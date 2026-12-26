import './bootstrap';
import Alpine from 'alpinejs';
import QRCode from 'qrcode';
import { registerMotion } from './motion.js';
import { registerRoll } from './roll.js';
import guidedTour from './tour.js';
import checkout from './checkout.js';
import certificateStudio from './studio/certificate.js';
import letterStudio from './studio/letters.js';
import { cropperComponent, registerCropper } from './cropper.js';

if (!window.Alpine) {
    window.Alpine = Alpine;
}

// Global Toast Store for FE
if (window.Alpine && !window.Alpine.store('toast')) {
    window.Alpine.store('toast', {
        items: [],
        show(message, type = 'success', duration = 3500) {
            this.add(message, type, duration);
        },
        add(message, type = 'success', duration = 3500) {
            const id = Date.now() + Math.random().toString(36).substring(2, 7);
            this.items.push({ id, message, type });
            setTimeout(() => {
                this.remove(id);
            }, duration);
        },
        remove(id) {
            this.items = this.items.filter(item => item.id !== id);
        }
    });
}

// Cookie-based SPA API client shared by all real portal pages.
/**
 * Format nominal sesuai mata uang (IDR tanpa desimal, USD dua desimal) dan bahasa halaman.
 * Nominal lintas mata uang tidak pernah dijumlahkan di klien.
 */
window.asicMoney = function (value, currency = 'IDR') {
    const code = currency === 'USD' ? 'USD' : 'IDR';
    const locale = document.documentElement.lang === 'en' ? 'en-US' : 'id-ID';
    return new Intl.NumberFormat(locale, {
        style: 'currency',
        currency: code,
        minimumFractionDigits: code === 'USD' ? 2 : 0,
        maximumFractionDigits: code === 'USD' ? 2 : 0,
    }).format(Number(value || 0));
};

/** Tarif yang berlaku untuk jenis partisipasi: tarif khusus Presenter/Listener didahulukan daripada tarif "Semua". Poster hanya luring. */
window.asicFeesFor = function (fees, participationType) {
    const group = participationType === 'Listener' ? 'Listener' : 'Presenter';
    if (participationType === 'Poster Presenter') fees = fees.filter((f) => f.attendance_mode === 'Luring');
    const key = (f) => [f.registration_type, f.attendance_mode, f.tujuan_publikasi].join('|');
    const own = fees.filter((f) => f.jenis_peserta === group);
    const taken = new Set(own.map(key));
    return own.concat(fees.filter((f) => (f.jenis_peserta || 'Semua') === 'Semua' && !taken.has(key(f))));
};

/**
 * Format tanggal API (ISO UTC, "Y-m-d" atau "Y-m-d H:i:s") ke tampilan WIB sesuai bahasa halaman.
 * asicDate(v) = tanggal saja; asicDateTime(v) = tanggal + jam. Nilai kosong menjadi "—".
 */
function asicParseDate(value) {
    if (!value) return null;
    const raw = String(value);
    // "Y-m-d" murni = tanggal kalender (tanpa zona); jangan digeser ke UTC.
    if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) return new Date(raw + 'T12:00:00+07:00');
    const normalized = /[zZ]|[+-]\d{2}:?\d{2}$/.test(raw) ? raw : raw.replace(' ', 'T') + '+07:00';
    const date = new Date(normalized);
    return Number.isNaN(date.getTime()) ? null : date;
}
function asicDateFormat(value, withTime) {
    const date = asicParseDate(value);
    if (!date) return value ? String(value) : '—';
    const locale = document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID';
    const options = { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Jakarta' };
    if (withTime) Object.assign(options, { hour: '2-digit', minute: '2-digit', hour12: false });
    return new Intl.DateTimeFormat(locale, options).format(date) + (withTime ? ' WIB' : '');
}
window.asicDate = (value) => asicDateFormat(value, false);
window.asicDateTime = (value) => asicDateFormat(value, true);

/** Gambar QR di klien (paket npm qrcode); token tidak dikirim ke layanan luar. */
window.asicQr = {
    render(canvas, text, width = 240) {
        return QRCode.toCanvas(canvas, String(text || ''), { width, margin: 2, errorCorrectionLevel: 'M' });
    },
    download(canvas, filename) {
        const link = document.createElement('a');
        link.href = canvas.toDataURL('image/png');
        link.download = filename;
        link.click();
    },
};

/**
 * Pemindai QR lewat kamera perangkat (paket html5-qrcode, dimuat saat dibutuhkan).
 * Gambar kamera diproses di browser, tidak dikirim ke server. Butuh HTTPS dan izin kamera.
 * continuous=true: tetap menyala untuk banyak peserta (hasil sama diabaikan selama 4 detik).
 */
window.asicScanner = {
    instance: null,
    async start(elementId, onScan, continuous = false) {
        await this.stop();
        const { Html5Qrcode, Html5QrcodeSupportedFormats } = await import('html5-qrcode');
        const scanner = new Html5Qrcode(elementId, {
            verbose: false,
            formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
            experimentalFeatures: { useBarCodeDetectorIfSupported: true },
        });
        this.instance = scanner;
        let last = '';
        let lastAt = 0;
        let busy = false;
        await scanner.start(
            { facingMode: 'environment' },
            { fps: 12, qrbox: (w, h) => { const size = Math.max(180, Math.floor(Math.min(w, h) * 0.86)); return { width: size, height: size }; } },
            async (text) => {
                const now = Date.now();
                if (busy || (text === last && now - lastAt < 4000)) return;
                last = text; lastAt = now; busy = true;
                if (!continuous) await this.stop();
                try { await onScan(text); } finally { busy = false; }
            },
            () => {},
        );
        return scanner;
    },
    async stop() {
        const scanner = this.instance;
        this.instance = null;
        if (!scanner) return;
        try { if (scanner.isScanning) await scanner.stop(); scanner.clear(); } catch (e) { /* kamera sudah tertutup */ }
    },
    /** Token sesi dari hasil pindai: QR sesi berisi tautan ...?sesi=TOKEN, token mentah tetap diterima. */
    sessionToken(text) {
        const raw = String(text || '').trim();
        try { return new URL(raw).searchParams.get('sesi') || raw; } catch (e) { return raw; }
    },
    errorMessage(error) {
        const name = error?.name || String(error || '');
        if (!window.isSecureContext) return 'camera_https';
        if (/NotAllowed|Permission/i.test(name)) return 'camera_denied';
        if (/NotFound|Overconstrained|DevicesNotFound/i.test(name)) return 'camera_missing';
        return 'camera_failed';
    },
};

/** Pratinjau PDF: jendela di dalam halaman; HP tanpa penampil PDF bawaan membuka tab baru. */
window.asicPreview = (url, title = '', kind = 'pdf') => {
    const small = window.matchMedia('(max-width: 640px)').matches;
    if (kind === 'pdf' && (navigator.pdfViewerEnabled === false || small)) {
        window.open(url + (url.includes('?') ? '&' : '?') + 'inline=1', '_blank', 'noopener');
        return;
    }
    window.dispatchEvent(new CustomEvent('asic-preview', { detail: { url, title, kind } }));
};

/** Jenis pratinjau dari nama berkas, mis. "makalah.DOCX" menjadi "docx". */
window.asicFileKind = (name) => (/\.([a-z0-9]+)$/i.exec(String(name || ''))?.[1] || '').toLowerCase();

/** Menampilkan berkas Word di dalam halaman. Pustakanya hanya diunduh saat dipakai. */
window.asicRenderDocx = async (url, target) => {
    const response = await fetch(url, { credentials: 'same-origin' });
    if (!response.ok) throw new Error(String(response.status));
    const { renderAsync } = await import('docx-preview');
    await renderAsync(await response.blob(), target, undefined, { inWrapper: true, ignoreLastRenderedPageBreak: true, renderAltChunks: false });
    // Berkas berasal dari peserta: tautan javascript:/data: di dalam dokumen dimatikan.
    target.querySelectorAll('a[href]').forEach((link) => {
        if (!/^(https?:|mailto:|#)/i.test(link.getAttribute('href').trim())) { link.removeAttribute('href'); return; }
        if (!link.getAttribute('href').startsWith('#')) { link.target = '_blank'; link.rel = 'noopener noreferrer'; }
    });
};

/** Teks UI untuk JavaScript disuntikkan dari layout (window.asicI18n, lang/{id,en}/asic-common.php 'js'). */
const asicT = (key, fallback = '') => (window.asicI18n && window.asicI18n[key]) || fallback || key;

window.asicApi = {
    xsrfCookie() {
        const cookie = document.cookie.split('; ').find((item) => item.startsWith('XSRF-TOKEN='));
        return cookie ? decodeURIComponent(cookie.substring('XSRF-TOKEN='.length)) : '';
    },

    async primeCsrf(force = false) {
        if (!force && this.xsrfCookie()) return;

        await fetch('/sanctum/csrf-cookie', {
            method: 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
    },

    showToast(message, type = 'error') {
        if (window.Alpine?.store('toast')) window.Alpine.store('toast').show(message, type);
    },

    async request(endpoint, options = {}, retried = false) {
        const url = endpoint instanceof URL
            ? endpoint.toString()
            : (endpoint.startsWith('http') ? endpoint : (endpoint.startsWith('/') ? endpoint : `/${endpoint}`));
        const method = (options.method || 'GET').toUpperCase();
        const csrfRequired = !['GET', 'HEAD', 'OPTIONS'].includes(method);

        if (csrfRequired) await this.primeCsrf();

        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(options.headers || {}),
        };
        const xsrf = this.xsrfCookie();
        if (csrfRequired && xsrf) headers['X-XSRF-TOKEN'] = xsrf;

        let body = options.body;
        if (body && !(body instanceof FormData) && typeof body !== 'string' && !(body instanceof Blob)) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(body);
        }

        try {
            const response = await fetch(url, {
                ...options,
                method,
                body,
                credentials: 'same-origin',
                headers,
            });

            const contentType = response.headers.get('content-type') || '';
            const data = contentType.includes('application/json') ? await response.json() : await response.text();

            if (response.status === 419 && csrfRequired && !retried) {
                await this.primeCsrf(true);
                return this.request(endpoint, options, true);
            }

            if (response.status === 401 && !window.location.pathname.endsWith('/login')) {
                window.location.assign(`/login?redirect=${encodeURIComponent(window.location.pathname)}`);
            }

            if (response.status === 403) this.showToast(data?.message || asicT('forbidden'));
            if (response.status === 419) this.showToast(asicT('session_expired'));

            return {
                ok: response.ok,
                status: response.status,
                data,
                errors: response.status === 422 ? (data?.errors || {}) : {},
                error: response.ok ? null : (data?.message || asicT('request_failed').replace(':status', response.status)),
            };
        } catch (error) {
            return { ok: false, status: 0, data: null, errors: {}, error: error.message || asicT('network_error') };
        }
    },

    csrfToken() {
        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        return tokenMeta ? tokenMeta.getAttribute('content') : '';
    },

    get(endpoint, params = {}) {
        const query = new URLSearchParams(params).toString();
        const url = query ? `${endpoint}?${query}` : endpoint;
        return this.request(url, { method: 'GET' });
    },

    post(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'POST',
            body: data
        });
    },

    put(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'PUT',
            body: data
        });
    },

    patch(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'PATCH',
            body: data
        });
    },

    delete(endpoint) {
        return this.request(endpoint, { method: 'DELETE' });
    },

    upload(endpoint, formData) {
        return this.request(endpoint, { method: 'POST', body: formData });
    },

    postForm(endpoint, formData) {
        return this.upload(endpoint, formData);
    },
};

function clearFormErrors(form) {
    form.querySelectorAll('[data-asic-field-error]').forEach((node) => node.remove());
    form.querySelectorAll('[name]').forEach((input) => input.classList.remove('border-error'));
    const summary = form.querySelector('[data-form-error]');
    if (summary) {
        summary.textContent = '';
        summary.classList.add('hidden');
    }
}

function showFormErrors(form, result) {
    const errors = result.errors || {};
    Object.entries(errors).forEach(([field, messages]) => {
        const input = form.querySelector(`[name="${CSS.escape(field)}"]`);
        const wrapper = input?.closest('.space-y-1\\.5') || input?.parentElement?.parentElement;
        if (!wrapper) return;

        input.classList.add('border-error');
        const message = document.createElement('p');
        message.dataset.asicFieldError = 'true';
        message.className = 'text-[11px] text-error font-medium';
        message.textContent = Array.isArray(messages) ? messages[0] : String(messages);
        wrapper.append(message);
    });

    const summary = form.querySelector('[data-form-error]');
    if (summary && result.error) {
        summary.textContent = result.error;
        summary.classList.remove('hidden');
    } else if (result.error) {
        window.asicApi.showToast(result.error);
    }
}

document.querySelectorAll('form[data-asic-login], form[data-asic-api-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFormErrors(form);

        const submit = form.querySelector('[type="submit"]');
        if (submit) submit.disabled = true;

        const payload = Object.fromEntries(new FormData(form).entries());
        const result = await window.asicApi.post(form.action, payload);

        if (submit) submit.disabled = false;
        if (!result.ok) {
            showFormErrors(form, result);
            // Sandi benar tetapi email belum diverifikasi: lanjut ke isian kode.
            if (result.data?.needs_verification && result.data?.redirect_url) window.location.assign(result.data.redirect_url);
            return;
        }

        window.asicApi.showToast(result.data?.message || asicT('success'), 'success');
        const redirect = result.data?.data?.redirect_url || form.dataset.successRedirect || '/login';
        window.location.assign(redirect);
    });
});

// Tombol mata di semua kolom kata sandi. Kolom dengan [data-no-eye] sudah punya tombol sendiri.
document.querySelectorAll('input[type="password"]:not([data-no-eye])').forEach((input) => {
    const wrap = document.createElement('span');
    const button = document.createElement('button');
    const icon = document.createElement('span');
    wrap.className = 'asic-eye';
    button.type = 'button';
    icon.className = 'material-symbols-outlined text-[22px]';
    icon.setAttribute('aria-hidden', 'true');
    button.append(icon);
    const sync = () => {
        const shown = input.type === 'text';
        icon.textContent = shown ? 'visibility_off' : 'visibility';
        button.setAttribute('aria-label', asicT(shown ? 'hide_password' : 'show_password'));
        button.setAttribute('aria-pressed', String(shown));
    };
    button.addEventListener('click', () => { input.type = input.type === 'text' ? 'password' : 'text'; sync(); input.focus(); });
    input.replaceWith(wrap);
    wrap.append(input, button);
    sync();
});

document.querySelectorAll('form[data-asic-logout]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const result = await window.asicApi.post(form.action, {});
        if (result.ok) window.location.assign('/login');
    });
});

// Daftar universitas sedunia (public/data/universities.json, [nama, kode negara]); dimuat sekali saat isian institusi difokus.
let universitiesPromise = null;
window.asicLoadUniversities = () => {
    universitiesPromise ??= fetch('/data/universities.json')
        .then((response) => (response.ok ? response.json() : []))
        .catch(() => []);
    return universitiesPromise;
};
const regionNames = typeof Intl.DisplayNames === 'function' ? new Intl.DisplayNames(['en'], { type: 'region' }) : null;

if (window.Alpine) {
    // Permintaan panitia (Des 2026): pisahkan gelar depan / nama / gelar belakang dari satu kolom.
    // Aturan sama dengan App\Support\PersonName (daftar gelar dikirim dari server lewat rules).
    window.asicSplitName = (full, rules) => {
        const key = (w) => w.replace(/[.,]/g, '').toLowerCase();
        const upper = (w) => (w.match(/\p{Lu}/gu) || []).length;
        const isPrefix = (w) => rules.prefixes.includes(key(w));
        const isSuffix = (w) => {
            const k = key(w);
            if (rules.suffixes.includes(k)) return w.includes('.') || upper(w) >= 2 || ['jr', 'sr'].includes(k);
            return /^(?:[A-Z][a-z]{0,3}\.){1,3}(?:[A-Z][a-z]{0,4}\.?)?$/u.test(w) && w.includes('.') && k.length <= 6 && w.length > 2;
        };
        let text = String(full || '').replace(/\s+/g, ' ').trim();
        const suffixParts = [];
        const comma = text.indexOf(',');
        if (comma >= 0) { suffixParts.push(text.slice(comma + 1).trim()); text = text.slice(0, comma).trim(); }
        const words = text === '' ? [] : text.split(' ');
        const prefix = [];
        while (words.length > 1 && isPrefix(words[0])) prefix.push(words.shift());
        const tail = [];
        while (words.length > 1 && isSuffix(words[words.length - 1])) tail.unshift(words.pop());
        if (tail.length) suffixParts.unshift(tail.join(' '));
        const strip = (v) => v.replace(/^[\s,]+|[\s,]+$/g, '');
        const suffix = strip(suffixParts.filter((p) => strip(p) !== '').join(', '));
        return { prefix: prefix.join(' '), given: words.join(' '), suffix };
    };

    window.Alpine.data('nameSplitter', (rules) => ({
        full: '', prefix: '', given: '', suffix: '', confirmed: false, shown: false, last: '',
        resplit() {
            this.shown = this.full.trim() !== '';
            if (this.full === this.last) return; // nama tidak berubah: jangan timpa perbaikan peserta
            this.last = this.full;
            const parts = window.asicSplitName(this.full, rules);
            this.prefix = parts.prefix; this.given = parts.given; this.suffix = parts.suffix; this.confirmed = false;
        },
        preview() {
            const name = [this.prefix, this.given].map((v) => (v || '').trim()).filter(Boolean).join(' ');
            const suffix = (this.suffix || '').replace(/^[\s,]+|[\s,]+$/g, '');
            return suffix ? `${name}, ${suffix}` : name;
        },
    }));

    // Formulir daftar bertahap: nama, kontak, Registrasi Seminar, kata sandi, lalu layar selesai.
    window.Alpine.data('registerWizard', ({ i18n }) => ({
        i18n, step: 1, total: 4, busy: false, moving: false, errors: {}, formError: '',
        email: '', country: 'Indonesia', password: '', showPassword: false, needsVerification: true,
        loading: true, allEvents: [], allFees: [], allAddOns: [], withSeminar: false,
        idEvent: '', idPeriod: '', type: 'Oral Presenter', category: 'Regular', mode: 'Luring', publication: 'Tidak', chosen: [], fieldTrip: false,
        async init() {
            const list = (r) => { const d = r.ok ? r.data?.data : null; return Array.isArray(d) ? d : (d?.data || []); };
            const urls = ['/api/public/events', '/api/public/registration-fees', '/api/public/add-ons'];
            const [events, fees, addOns] = await Promise.all(urls.map((url) => window.asicApi.get(url)));
            this.allEvents = list(events); this.allFees = list(fees); this.allAddOns = list(addOns);
            this.loading = false;
            this.syncSeminar();
        },
        get currency() { return this.country === 'Indonesia' || !this.country ? 'IDR' : 'USD'; },
        get fees() { return this.allFees.filter((f) => (f.mata_uang || 'IDR') === this.currency); },
        get events() { return this.allEvents.filter((e) => this.fees.some((f) => f.id_event === e.id_event)); },
        get periods() { return [...new Map(this.fees.filter((f) => String(f.id_event) === this.idEvent && f.period).map((f) => [f.id_period, f.period])).values()]; },
        get periodFees() { return window.asicFeesFor(this.fees.filter((f) => String(f.id_event) === this.idEvent && String(f.id_period) === this.idPeriod), this.type); },
        get seminarReady() { return !this.loading && this.periodFees.length > 0; },
        get fee() { return this.periodFees.find((f) => f.registration_type === this.category && f.attendance_mode === this.mode && f.tujuan_publikasi === this.publication); },
        get isFree() { return Boolean(this.fee) && this.totalFee <= 0; },
        get addOns() { return this.allAddOns.filter((a) => String(a.id_event) === this.idEvent && this.price(a) > 0 && (!a.is_field_trip || this.mode === 'Luring')); },
        get trips() { return this.allAddOns.filter((a) => a.is_field_trip && String(a.id_event) === this.idEvent && this.price(a) > 0); },
        get extras() { return this.addOns.filter((a) => !a.is_field_trip); },
        hasAddOn(id) { return this.chosen.includes(String(id)); },
        setAddOn(id, on) { this.chosen = this.chosen.filter((c) => c !== String(id)).concat(on ? [String(id)] : []); },
        setTrip(on) { this.fieldTrip = on; this.trips.forEach((a, i) => this.setAddOn(a.id_add_on, on && i === 0)); },
        addOnLabel(addOn) { return this.money(this.price(addOn)); },
        get totalFee() { return Number(this.fee?.final_amount || 0) + this.addOns.filter((a) => this.chosen.includes(String(a.id_add_on))).reduce((sum, a) => sum + this.price(a), 0); },
        // Sama dengan aturan Password di RegisterRequest.
        get rules() { const p = this.password; return { length: p.length >= 8, cases: /\p{Ll}/u.test(p) && /\p{Lu}/u.test(p), number: /\p{N}/u.test(p), symbol: /[\p{Z}\p{S}\p{P}]/u.test(p) }; },
        price(addOn) { return Number(this.currency === 'USD' ? addOn.harga_usd : addOn.harga) || 0; },
        money(value) { return window.asicMoney(value, this.currency); },
        // Hanya pilihan yang punya tarif bersama pilihan di baris atasnya.
        options(field) {
            const order = { registration_type: ['Student', 'Regular', 'Committee'], attendance_mode: ['Luring', 'Daring'], tujuan_publikasi: ['Jurnal', 'Prosiding', 'Tidak'] }[field];
            let rows = this.periodFees;
            if (field !== 'registration_type') rows = rows.filter((f) => f.registration_type === this.category);
            if (field === 'tujuan_publikasi') rows = rows.filter((f) => f.attendance_mode === this.mode);
            const have = new Set(rows.map((f) => f[field]));
            return order.filter((v) => have.has(v));
        },
        syncSeminar() {
            const keep = (list, current, fallback) => (list.includes(current) ? current : (list.includes(fallback) ? fallback : (list[0] || '')));
            this.idEvent = keep(this.events.map((e) => String(e.id_event)), this.idEvent);
            this.idPeriod = keep(this.periods.map((p) => String(p.id_period)), this.idPeriod);
            this.category = keep(this.options('registration_type'), this.category || 'Regular');
            this.mode = keep(this.options('attendance_mode'), this.mode);
            this.publication = keep(this.options('tujuan_publikasi'), this.publication, 'Tidak');
            this.chosen = this.chosen.filter((id) => this.addOns.some((a) => String(a.id_add_on) === id));
        },
        panel(step) { return this.$root.querySelector(`[data-step="${step}"]`); },
        // Pindah langkah: isi lama memudar, lalu tinggi kotak berubah pelan sambil isi baru muncul.
        // Tombol berada di bawah kotak, jadi ikut bergeser bersamaan (tidak melompat).
        async go(step) {
            if (this.moving || step === this.step) return;
            const stage = this.$refs.stage;
            const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const direction = step > this.step ? 1 : -1;
            this.moving = true;
            const leaving = still ? null : this.panel(this.step).animate([{ opacity: 1 }, { opacity: 0 }], { duration: 130, easing: 'ease-out', fill: 'forwards' });
            await leaving?.finished;
            const from = stage.offsetHeight;
            this.step = step;
            await this.$nextTick();
            leaving?.cancel();
            const panel = this.panel(step);
            if (!still) {
                stage.classList.add('is-moving');
                stage.animate([{ height: `${from}px` }, { height: `${stage.offsetHeight}px` }], { duration: 520, easing: 'cubic-bezier(.6, 0, .25, 1)' })
                    .finished.finally(() => stage.classList.remove('is-moving'));
                panel.animate([{ opacity: 0, transform: `translateX(${direction * 18}px)` }, { opacity: 1, transform: 'none' }], { duration: 420, delay: 90, easing: 'ease-out', fill: 'backwards' });
            }
            this.moving = false;
            // Laptop: langsung ke isian pertama. HP: ke judul, supaya papan ketik tidak menutup layar.
            let target = window.matchMedia('(pointer: fine)').matches ? panel.querySelector('input:not([type="radio"]):not([type="checkbox"])') : null;
            if (!target) {
                target = panel.querySelector('h1');
                target.tabIndex = -1;
                target.style.outline = 'none';
            }
            target.focus({ preventScroll: true });
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        validate(step) {
            const errors = {};
            const text = this.i18n.errors;
            this.panel(step).querySelectorAll('input[name], select[name]').forEach((input) => {
                if (input.validity.valid) return;
                if (input.type === 'checkbox') errors[input.name] = text[input.name] || text.required;
                else errors[input.name] = input.validity.typeMismatch ? text.email : text.required;
            });
            if (step === 4 && !errors.password) {
                const data = new FormData(this.$refs.form);
                if (Object.values(this.rules).includes(false)) errors.password = text.password;
                else if (data.get('password') !== data.get('password_confirmation')) errors.password_confirmation = text.password_confirmation;
            }
            this.errors = errors;
            const first = Object.keys(errors)[0];
            if (first) this.panel(step).querySelector(`[name="${first}"]`)?.focus();
            return !first;
        },
        // Pesan merah hilang begitu isiannya diubah (isian tanpa nama = pilihan seminar).
        clearError(input) { delete this.errors[input.dataset.clears || input.name || 'seminar']; },
        async next() {
            this.formError = '';
            await this.$nextTick(); // kotak gelar terbuka dulu bila tombol ditekan tepat setelah mengetik
            if (!this.validate(this.step)) return;
            if (this.step === 3) {
                if (this.seminarReady && !this.fee) { this.errors = { seminar: this.i18n.no_fee }; return; }
                this.withSeminar = this.seminarReady;
            }
            this.go(this.step + 1);
        },
        skipSeminar() { this.withSeminar = false; this.errors = {}; this.go(4); },
        back() { this.errors = {}; this.formError = ''; this.go(this.step - 1); },
        async submit() {
            if (this.busy || !this.validate(4)) return;
            this.busy = true; this.formError = '';
            const payload = Object.fromEntries(new FormData(this.$refs.form).entries());
            if (this.withSeminar) {
                payload.seminar = {
                    id_event: Number(this.idEvent), id_period: Number(this.idPeriod), registration_type: this.category, attendance_mode: this.mode,
                    participation_type: this.type, publication_option: this.publication, field_trip: this.mode === 'Luring' ? this.fieldTrip : null, add_ons: this.chosen.map((id) => ({ id_add_on: Number(id), jumlah: 1 })),
                };
            }
            const result = await window.asicApi.post(this.$refs.form.action, payload);
            this.busy = false;
            if (result.ok) {
                this.needsVerification = Boolean(result.data?.activation_link_required);
                this.password = '';
                this.go(5);
                return;
            }
            // Pesan dari server ditaruh di langkah yang isiannya bermasalah.
            const errors = {};
            Object.entries(result.errors || {}).forEach(([field, messages]) => { errors[field.startsWith('seminar') ? 'seminar' : field] ??= [].concat(messages)[0]; });
            const step = [1, 2, 3, 4].find((n) => Object.keys(errors).some((f) => (f === 'seminar' ? n === 3 : this.panel(n).querySelector(`[name="${f}"]`))));
            if (!step) this.formError = result.error || this.i18n.errors.failed;
            else if (step !== 4) await this.go(step);
            this.errors = errors;
        },
    }));

    window.Alpine.data('institutionPicker', (countryField, initial) => ({
        q: initial || '',
        list: [],
        open: false,
        none: false,
        active: -1,
        async load() {
            if (!this.list.length) this.list = await window.asicLoadUniversities();
        },
        countryCode() {
            const select = this.$root.closest('form')?.querySelector(`[name="${countryField}"]`);
            return select?.selectedOptions?.[0]?.dataset?.code || null;
        },
        countryName(code) {
            try { return regionNames ? regionNames.of(code) : code; } catch { return code; }
        },
        get results() {
            const words = this.q.trim().toLowerCase().split(/\s+/).filter(Boolean);
            if (!this.list.length || words.join('').length < 2) return [];
            const code = this.countryCode();
            const hits = this.list.filter(([name]) => {
                const lower = name.toLowerCase();
                return words.every((word) => lower.includes(word));
            });
            hits.sort((a, b) => Number(b[1] === code) - Number(a[1] === code));
            return hits.slice(0, 8);
        },
        move(step) {
            const count = this.results.length;
            if (!count) return;
            this.open = true;
            this.active = (this.active + step + count) % count;
        },
        pick(university) {
            if (!university) return;
            this.q = university[0];
            this.open = false;
            this.active = -1;
        },
    }));
}

/** Tautan tanya cepat: isi :id dan :invoice yang baru diketahui di browser. Harus ada sebelum Alpine.start(). */
window.asicAsk = (url, message, params = {}) => url + (url.startsWith('mailto:') ? '?subject=ASIC%202027&body=' : '?text=')
    + encodeURIComponent(Object.entries(params).reduce((text, [key, value]) => text.replaceAll(':' + key, value ?? '-'), message));

if (window.Alpine) {
    registerMotion(window.Alpine);
    registerRoll(window.Alpine);
}

// Start Alpine safely only if not already started
if (!window._alpineStarted && window.Alpine) {
    window._alpineStarted = true;
    window.Alpine.data('certificateStudio', certificateStudio);
    window.Alpine.data('letterStudio', letterStudio);
    window.Alpine.data('cropper', cropperComponent);
    window.Alpine.data('guidedTour', guidedTour);
    window.Alpine.data('asicCheckout', checkout);
    window.Alpine.start();
}

registerCropper();

/** Salin teks; ikon berubah menjadi centang sebentar. */
window.asicCopy = async (text, button) => {
    try { await navigator.clipboard.writeText(String(text)); } catch { return; }
    const icon = button.querySelector('.material-symbols-outlined');
    icon.textContent = 'check'; button.classList.add('is-done');
    clearTimeout(button.copyTimer);
    button.copyTimer = setTimeout(() => { icon.textContent = 'content_copy'; button.classList.remove('is-done'); }, 1600);
};

