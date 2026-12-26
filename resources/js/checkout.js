/**
 * Halaman pembayaran peserta (resources/views/participant/payment/checkout.blade.php).
 * Satu pertanyaan per keadaan: `view` menentukan judul, pesan, dan tombol yang tampil di panel utama.
 */
const OPEN = ['Menunggu Pembayaran', 'Ditolak'];
const EXPIRED = ['Kedaluwarsa', 'Kadaluwarsa'];
const PAID_FLAG = 'asic-baru-lunas';
const wait = (ms) => new Promise((done) => { setTimeout(done, ms); });

export default (config) => ({
    ...config,
    loading: true, submitting: false, opening: false, loadError: '', notice: '', fieldErrors: {},
    registration: null, invoice: null, onlineState: '',
    method: 'bank', manualOpen: ! config.online, file: null, preview: '', justPaid: false,

    async init() {
        const response = await window.asicApi.get('/api/registrations');
        if (! response.ok) return this.stop(response.error || this.i18n.load_failed);
        const rows = response.data?.data?.data || [];
        this.registration = rows.find((row) => String(row.id_registration) === this.requestedId) || rows[0] || null;
        if (! this.registration) return this.stop(this.i18n.no_registration);
        if (! this.registration.invoice?.id_invoice) {
            const presenter = ['Oral Presenter', 'Poster Presenter'].includes(this.registration.participation_type);
            this.notice = this.registration.abstract_submission?.status_abstrak === 'Diterima' ? this.notices.accepted : presenter ? this.notices.presenter : this.notices.other;
            this.loading = false;
            return undefined;
        }
        const invoice = await window.asicApi.get('/api/invoices/' + this.registration.invoice.id_invoice);
        if (! invoice.ok) return this.stop(invoice.error || this.i18n.invoice_failed);
        this.invoice = invoice.data?.data;
        this.loading = false;
        if (this.invoice.status_pembayaran === 'Ditolak') this.manualOpen = true;
        this.justPaid = this.view === 'paid' && this.takePaidFlag();
        if (new URLSearchParams(window.location.search).has('online')) this.checkOnline();
        return undefined;
    },
    stop(message) { this.loadError = message; this.loading = false; },
    /** Lampu aula menyala hanya sekali, tepat setelah pembayaran online berhasil. */
    takePaidFlag() {
        try { const paid = sessionStorage.getItem(PAID_FLAG) === String(this.invoice.id_invoice); sessionStorage.removeItem(PAID_FLAG); return paid; } catch { return false; }
    },

    get view() {
        const status = this.invoice?.status_pembayaran;
        if (! this.invoice) return '';
        if (this.registration?.registration_status === 'Dibatalkan') return 'cancelled';
        if (this.isFree) return 'free';
        if (status === 'Terverifikasi') return 'paid';
        if (status === 'Menunggu Verifikasi') return 'waiting';
        if (EXPIRED.includes(status)) return 'expired';
        if (this.payFirst) return 'blocked';
        if (['checking', 'review'].includes(this.onlineState)) return this.onlineState;
        return 'due';
    },
    get canPay() { return this.view === 'due'; },
    get lit() { return ['paid', 'free'].includes(this.view); },
    get due() { return this.invoice?.tanggal_jatuh_tempo_baru || this.invoice?.tanggal_jatuh_tempo; },
    get daysLeft() {
        const day = (value) => Date.parse(new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(value));
        return this.due ? Math.round((day(new Date(this.due)) - day(new Date())) / 864e5) : null;
    },
    get dueText() {
        const n = this.daysLeft;
        if (n === null || n < 0) return '';
        return n === 0 ? this.i18n.due_today : n === 1 ? this.i18n.due_tomorrow : this.i18n.due_days.replace(':n', n);
    },
    get lines() { return (this.invoice?.invoice_details || []).map((row) => ({ ...this.describe(row), amount: this.formatAmount(row.subtotal) })); },
    /** Rincian tersimpan dalam bahasa Inggris (App\Support\FeeLabel) karena dipakai di dokumen; di layar mengikuti bahasa peserta. */
    describe(row) {
        const fee = /^Registration Fee – (\S+) \((Online|Onsite)\)$/.exec(row.jenis_biaya || '');
        const pub = /^Publication: (Proceedings|Journal)$/.exec(row.deskripsi || '');
        const label = fee ? this.bill.registration.replace(':type', this.bill.types[fee[1]] || fee[1]).replace(':mode', this.bill.modes[fee[2]])
            : row.jenis_biaya === 'Discount' ? this.bill.discount
                : /^Additional abstract/.test(row.jenis_biaya) ? this.bill.extra : String(row.jenis_biaya || '').replace(/^Add-on: /, '');
        return { label: row.jumlah > 1 ? `${label} × ${row.jumlah}` : label, note: pub ? this.bill.publication.replace(':name', this.bill.publications[pub[1]]) : '' };
    },

    async payOnline() {
        this.opening = true;
        const response = await window.asicApi.post(`/api/invoices/${this.invoice.id_invoice}/online-payment`, {});
        if (response.ok && response.data?.data?.url) { window.location.assign(response.data.data.url); return; }
        this.opening = false;
        window.asicApi.showToast(response.error || this.i18n.online_failed);
    },
    async checkOnline() {
        const url = new URL(window.location.href); url.searchParams.delete('online'); window.history.replaceState(null, '', url);
        if (! OPEN.includes(this.invoice.status_pembayaran)) return;
        this.onlineState = 'checking';
        for (let attempt = 0; attempt < 10; attempt++) {
            if (attempt) await wait(6000);
            const answer = (await window.asicApi.post(`/api/invoices/${this.invoice.id_invoice}/online-payment/check`, {})).data?.data;
            if (answer?.status_pembayaran === 'Terverifikasi') {
                try { sessionStorage.setItem(PAID_FLAG, String(this.invoice.id_invoice)); } catch { /* tanpa animasi */ }
                window.location.reload();
                return;
            }
            if (answer?.online_status === 'Perlu Ditinjau') { this.onlineState = 'review'; return; }
            // Dicek dua kali: DOKU bisa sesaat masih melaporkan percobaan sebelumnya.
            if (attempt && answer?.last_attempt_failed) { this.onlineState = 'declined'; return; }
        }
        this.onlineState = 'pending';
    },

    pick(files) {
        if (this.preview) URL.revokeObjectURL(this.preview);
        this.file = files?.[0] || null;
        this.preview = this.file?.type.startsWith('image/') ? URL.createObjectURL(this.file) : '';
        this.fieldErrors = { ...this.fieldErrors, file_bukti: undefined };
    },
    drop(event) { this.$refs.proof.files = event.dataTransfer.files; this.pick(this.$refs.proof.files); },
    get fileSize() { const kb = (this.file?.size || 0) / 1024; return kb < 1024 ? `${Math.max(1, Math.round(kb))} KB` : `${(kb / 1024).toFixed(1)} MB`; },
    async uploadProof(event) {
        this.fieldErrors = {};
        this.submitting = true;
        const { hero } = this.$refs; // formulirnya hilang setelah terkirim, jadi panel utama dicatat dulu
        const response = await window.asicApi.upload(`/api/invoices/${this.invoice.id_invoice}/payment-proofs`, new FormData(event.target));
        this.submitting = false;
        if (! response.ok) {
            this.fieldErrors = response.errors || {};
            window.asicApi.showToast(response.error || this.i18n.upload_failed);
            return;
        }
        this.invoice = { ...this.invoice, status_pembayaran: response.data?.data?.status_pembayaran || 'Menunggu Verifikasi' };
        this.pick(null);
        window.asicApi.showToast(response.data?.message || this.i18n.uploaded, 'success');
        requestAnimationFrame(() => hero.scrollIntoView({ block: 'center' }));
    },
    openManual() {
        this.manualOpen = true;
        this.$nextTick(() => this.$refs.manual.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }));
    },

    get isFree() { return Number(this.invoice?.total_tagihan) <= 0; },
    get hasBank() { return Boolean(this.paymentInfo.account_no); },
    get isUsd() { return this.invoice?.mata_uang === 'USD'; },
    get rate() { return Number(this.paymentInfo.usd_idr_rate) || 0; },
    get paypalFee() { return Number(this.paymentInfo.paypal_fee_percent) || 0; },
    get idrEquivalent() { return this.isUsd && this.rate ? Math.ceil(Number(this.invoice.total_tagihan) * this.rate) : 0; },
    get paypalAmount() { const total = Number(this.invoice?.total_tagihan || 0); return this.paypalFee > 0 && this.paypalFee < 50 ? Math.ceil(total / (1 - this.paypalFee / 100) * 100) / 100 : total; },
    get sendAmount() { return this.method === 'paypal' ? this.paypalAmount : Number(this.invoice?.total_tagihan || 0); },
    get methodOptions() { return Object.entries(this.methods).filter(([key]) => key !== 'paypal' || this.isUsd).map(([key, label]) => ({ key, label })); },
    get rejection() {
        const proofs = [...(this.invoice?.payment_proofs || [])].sort((a, b) => b.id_payment_proof - a.id_payment_proof);
        return this.invoice?.status_pembayaran === 'Ditolak' ? (proofs[0]?.verification?.alasan_penolakan || '') : '';
    },
    formatAmount(value) { return window.asicMoney(value, this.invoice?.mata_uang); },
});
