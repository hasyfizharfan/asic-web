@php($t = trans('asic-participant.portal.checkout'))
@extends('layouts.portal', [
    'role' => 'participant',
    'roleName' => __('asic-participant.portal.checkout.title'),
    'nav' => $participantNav,
])

@section('content')
<main class="mx-auto max-w-3xl space-y-6" x-data="{
    i18n: @js($t), loading: true, submitting: false, loadError: '', notice: '', fieldErrors: {},
    registration: null, invoice: null, payFirst: @js($payFirst !== null),
    online: @js($online), opening: false, onlineState: '',
    async init() {
        const requestedId = @js((string) ($registration?->id_registration ?? ''));
        const response = await window.asicApi.get('/api/registrations');
        if (!response.ok) { this.loadError = response.error || this.i18n.load_failed; this.loading = false; return; }
        const registrations = response.data?.data?.data || [];
        this.registration = registrations.find(row => String(row.id_registration) === String(requestedId)) || registrations[0] || null;
        if (!this.registration) { this.loadError = this.i18n.no_registration; this.loading = false; return; }
        if (!this.registration.invoice?.id_invoice) {
            const presenter = ['Oral Presenter', 'Poster Presenter'].includes(this.registration.participation_type);
            this.notice = this.registration.abstract_submission?.status_abstrak === 'Diterima' ? @js(__('asic-participant.portal.dashboard.actions.loa_invoice.title')) : presenter ? @js(__('asic-participant.flow.invoice_after_acceptance')) : @js(__('asic-participant.flow.invoice_unavailable'));
            this.loading = false; return;
        }
        const invoiceResponse = await window.asicApi.get('/api/invoices/' + this.registration.invoice.id_invoice);
        this.loading = false;
        if (!invoiceResponse.ok) { this.loadError = invoiceResponse.error || this.i18n.invoice_failed; return; }
        this.invoice = invoiceResponse.data?.data;
        if (new URLSearchParams(location.search).has('online')) this.checkOnline();
    },
    async payOnline() {
        this.opening = true;
        const response = await window.asicApi.post('/api/invoices/' + this.invoice.id_invoice + '/online-payment', {});
        if (response.ok && response.data?.data?.url) { window.location.assign(response.data.data.url); return; }
        this.opening = false;
        window.asicApi.showToast(response.error || this.i18n.online_failed);
    },
    async checkOnline() {
        const url = new URL(location.href); url.searchParams.delete('online'); history.replaceState(null, '', url);
        if (!['Menunggu Pembayaran', 'Ditolak'].includes(this.invoice.status_pembayaran)) return;
        this.onlineState = 'checking';
        for (let attempt = 0; attempt < 10; attempt++) {
            if (attempt) await new Promise(done => setTimeout(done, 6000));
            const response = await window.asicApi.post('/api/invoices/' + this.invoice.id_invoice + '/online-payment/check', {});
            if (response.data?.data?.status_pembayaran === 'Terverifikasi') { window.location.reload(); return; }
            if (response.data?.data?.online_status === 'Perlu Ditinjau') { this.onlineState = 'review'; return; }
            // Dicek dua kali: DOKU bisa sesaat masih melaporkan percobaan sebelumnya.
            if (attempt && response.data?.data?.last_attempt_failed) { this.onlineState = 'declined'; return; }
        }
        this.onlineState = 'pending';
    },
    async uploadProof(event) {
        this.fieldErrors = {};
        this.submitting = true;
        const response = await window.asicApi.upload('/api/invoices/' + this.invoice.id_invoice + '/payment-proofs', new FormData(event.target));
        this.submitting = false;
        if (!response.ok) {
            this.fieldErrors = response.errors || {};
            window.asicApi.showToast(response.error || this.i18n.upload_failed);
            return;
        }
        this.invoice = { ...this.invoice, status_pembayaran: response.data?.data?.status_pembayaran || 'Menunggu Verifikasi' };
        event.target.reset();
        window.asicApi.showToast(response.data?.message || this.i18n.uploaded, 'success');
    },
    paymentInfo: @js(\App\Support\PaymentSettings::current()),
    internationalNote: @js(\App\Support\PaymentSettings::current()['international_note']),
    get isFree() { return Number(this.invoice?.total_tagihan) <= 0; },
    get hasBank() { return Boolean(this.paymentInfo.account_no); },
    get isUsd() { return this.invoice?.mata_uang === 'USD'; },
    get rate() { return Number(this.paymentInfo.usd_idr_rate) || 0; },
    get paypalFee() { return Number(this.paymentInfo.paypal_fee_percent) || 0; },
    get idrEquivalent() { return this.isUsd && this.rate ? Math.ceil(Number(this.invoice.total_tagihan) * this.rate) : 0; },
    get paypalAmount() { const t = Number(this.invoice?.total_tagihan || 0); return this.paypalFee > 0 && this.paypalFee < 50 ? Math.ceil(t / (1 - this.paypalFee / 100) * 100) / 100 : t; },
    get methodOptions() { return Object.fromEntries(Object.entries(this.methods).filter(([key]) => key !== 'paypal' || this.isUsd)); },
    get rejection() { const proofs = [...(this.invoice?.payment_proofs || [])].sort((a, b) => b.id_payment_proof - a.id_payment_proof); return this.invoice?.status_pembayaran === 'Ditolak' ? (proofs[0]?.verification?.alasan_penolakan || '') : ''; },
    get cancelled() { return this.registration?.registration_status === 'Dibatalkan'; },
    methods: @js(collect(\App\Models\PaymentProof::METHODS)->reject(fn ($m) => $m === 'paypal' && blank(\App\Support\PaymentSettings::current()['paypal_account']))->mapWithKeys(fn ($m) => [$m => __('asic-common.payment_methods.'.$m)])),
    formatAmount(value) { return window.asicMoney(value, this.invoice?.mata_uang); }
}">
    <header class="space-y-1">
        <h1 class="text-2xl font-bold text-on-surface">{{ $t['heading'] }}</h1>
    </header>
    @include('participant._papers', ['route' => 'portal.participant.payment.checkout'])
    @if($payFirst)
        <section data-tour="pay-first" class="rounded-2xl border border-[#E9B41A] bg-[#FEF6D8] p-6 text-[#4d3b00]">
            <h2 class="text-xl font-bold">{{ __('asic-papers.pay_first_title') }}</h2>
            <p class="mt-1 text-[16px]">{{ __('asic-papers.pay_first_body', ['id' => $payFirst->id_registration]) }}</p>
            <a href="{{ route('portal.participant.payment.checkout', ['id_registration' => $payFirst->id_registration]) }}" class="mt-4 inline-flex h-12 items-center gap-2 rounded-xl bg-[#06291A] px-6 font-bold text-white hover:bg-primary">{{ __('asic-papers.pay_first_cta') }}<span class="material-symbols-outlined asic-arrow text-[20px]" aria-hidden="true">arrow_forward</span></a>
        </section>
    @endif

    <div x-show="loading" role="status" class="rounded-xl bg-surface-container-low p-5 text-sm">{{ $t['loading'] }}</div>
    <div x-show="loadError" x-text="loadError" role="alert" class="rounded-xl bg-error-container p-5 text-sm text-on-error-container"></div>
    <div x-show="notice" class="flex items-center gap-4 rounded-2xl bg-[#FEF6D8] p-6 text-[18px] font-bold text-[#5c4600]" style="display: none;"><span class="material-symbols-outlined text-[30px]" aria-hidden="true">hourglass_top</span><span x-text="notice"></span></div>

    <template x-if="invoice">
        <section class="space-y-5 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6">
            <div data-tour="pay-total" class="flex flex-wrap items-start justify-between gap-4">
                <div><p class="text-[16px] text-on-surface-variant" x-text="['Menunggu Pembayaran', 'Ditolak'].includes(invoice.status_pembayaran) ? i18n.amount : 'Total'"></p><p class="text-[40px] font-bold leading-none tabular-nums text-primary" x-text="isFree ? i18n.free : formatAmount(invoice.total_tagihan)"></p></div>
                <span class="rounded-2xl px-4 py-1.5 text-[16px] font-bold" :class="{ 'Terverifikasi': 'bg-[#15803D] text-white', 'Menunggu Verifikasi': 'bg-[#E8F0FE] text-[#1a4fa0]', 'Menunggu Pembayaran': 'bg-[#FEF6D8] text-[#7a5d00]' }[invoice.status_pembayaran] || 'bg-error-container text-on-error-container'" x-text="asicStatus(invoice.status_pembayaran)"></span>
            </div>
            <dl x-show="!isFree" class="flex flex-wrap gap-x-10 gap-y-3 border-t border-surface-container-highest pt-4">
                <div><dt class="text-[15px] text-on-surface-variant">{{ $t['due'] }}</dt><dd class="text-[19px] font-bold" x-text="asicDate(invoice.tanggal_jatuh_tempo_baru || invoice.tanggal_jatuh_tempo)"></dd></div>
                <div><dt class="text-[15px] text-on-surface-variant">{{ $t['invoice_no'] }}</dt><dd class="text-[19px] font-bold" x-text="invoice.nomor_invoice"></dd></div>
            </dl>
            <p x-show="invoice.abstrak_tambahan" class="flex items-center gap-2 rounded-xl bg-[#E9F6EE] px-4 py-3 text-[16px] font-bold text-primary"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">sell</span>{{ __('asic-papers.discounted') }}</p>
            <div x-show="!cancelled && invoice.status_pembayaran === 'Ditolak'" role="alert" class="rounded-xl bg-error-container p-5 text-on-error-container">
                <p class="text-xl font-bold">{{ __('asic-participant.portal.dashboard.actions.payment_rejected.title') }}</p>
                <p x-show="rejection" class="mt-1 text-[17px]"><b>{{ __('asic-participant.portal.ask.reason') }}:</b> <span x-text="rejection"></span></p>
                <x-ui.ask topic="payment_rejected" :js="'{ id: registration?.id_registration, invoice: invoice?.nomor_invoice }'" class="mt-4" />
            </div>
            <p x-show="onlineState" x-text="i18n['online_' + onlineState]" role="status" class="rounded-xl p-5 text-[17px] font-bold" :class="onlineState === 'declined' ? 'bg-error-container text-on-error-container' : 'bg-[#E8F0FE] text-[#1a4fa0]'" style="display: none;"></p>
            @if($online)
                <div x-show="!payFirst && !cancelled && !isFree && !['checking', 'review'].includes(onlineState) && ['Menunggu Pembayaran', 'Ditolak'].includes(invoice.status_pembayaran)" class="space-y-4">
                    <article class="rounded-2xl border-2 border-primary bg-[#E9F6EE] p-5">
                        <h2 class="flex items-center gap-2.5 text-xl font-bold text-primary"><span class="material-symbols-outlined text-[26px]" aria-hidden="true">bolt</span>{{ $t['online_title'] }}</h2>
                        <p class="mt-1 text-[16px]">{{ $t['online_desc'] }}</p>
                        @if($online['rate'])<p class="mt-2 text-[16px] font-bold">{{ strtr($t['online_rate'], [':idr' => \App\Support\Currency::format($online['amount'], 'IDR'), ':rate' => \App\Support\Currency::format($online['rate'], 'IDR')]) }}</p>@endif
                        <button type="button" @click="payOnline()" :disabled="opening" :aria-busy="opening" class="mt-4 inline-flex h-12 items-center gap-2 rounded-xl bg-primary px-6 text-[17px] font-bold text-white hover:bg-[#06291A] disabled:opacity-60"><span x-text="opening ? i18n.online_opening : i18n.online_btn">{{ $t['online_btn'] }}</span><span class="material-symbols-outlined asic-arrow text-[20px]" aria-hidden="true">arrow_forward</span></button>
                        @if($onlineTest)<p class="mt-3 text-[15px] font-bold text-[#7a5d00]">{{ $t['online_test'] }}</p>@endif
                    </article>
                    <p class="flex items-center gap-3 text-[15px] font-bold text-on-surface-variant"><span class="h-px flex-1 bg-surface-container-highest"></span>{{ $t['online_or'] }}<span class="h-px flex-1 bg-surface-container-highest"></span></p>
                </div>
            @endif
            <div data-tour="pay-method" x-show="!payFirst && !isFree && ['Menunggu Pembayaran', 'Ditolak'].includes(invoice.status_pembayaran)" class="space-y-3 rounded-xl bg-surface-container-low p-4 text-sm">
                <h2 class="flex items-center gap-2.5 text-xl font-bold"><span class="flex h-8 w-8 items-center justify-center rounded-2xl bg-primary text-[17px] text-white">1</span>{{ $t['methods_title'] }}</h2>
                <p x-show="invoice.payment_qr_info" class="whitespace-pre-line" x-text="invoice.payment_qr_info"></p>
                <p x-show="!hasBank && !paymentInfo.paypal_account && !invoice.payment_qr_info" x-text="i18n.contact_treasurer"></p>
                <div x-show="invoice.status_pembayaran === 'Menunggu Pembayaran'"><x-ui.ask topic="payment_info" :js="'{ id: registration?.id_registration, invoice: invoice?.nomor_invoice }'" /></div>
                <article x-show="hasBank" class="rounded-lg border border-surface-container-highest bg-surface-container-lowest p-3">
                    <h3 class="flex items-center gap-2 font-semibold"><span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">account_balance</span>{{ __('asic-common.payment_methods.bank') }}<span x-show="paymentInfo.bank_name" x-text="'· ' + paymentInfo.bank_name"></span></h3>
                    <p class="mt-0.5 text-xs text-on-surface-variant">{{ $t['method_bank_desc'] }}</p>
                    <p x-show="idrEquivalent" class="mt-2 rounded-lg bg-[#E2ECE5] px-3 py-2 text-xs font-semibold text-primary" x-text="i18n.idr_equivalent.replace(':idr', window.asicMoney(idrEquivalent, 'IDR')).replace(':rate', window.asicMoney(rate, 'IDR'))"></p>
                    <dl class="mt-3 grid gap-x-6 gap-y-2 sm:grid-cols-2">
                        <template x-for="[key, label] in [['account_name', @js(__('asic-participant.pay_info.account_name'))], ['account_no', @js(__('asic-participant.pay_info.account_no'))], ['swift_code', 'SWIFT'], ['branch', @js(__('asic-participant.pay_info.branch'))]]" :key="key">
                            <div x-show="paymentInfo[key]"><dt class="text-on-surface-variant" x-text="label"></dt><dd class="flex items-center gap-1.5 text-[19px] font-bold tabular-nums"><span class="break-words" x-text="paymentInfo[key]"></span><template x-if="['account_no', 'swift_code'].includes(key)"><button type="button" class="asic-copy" @click="window.asicCopy(paymentInfo[key], $el)" aria-label="{{ __('asic-participant.portal.ask.copy') }}"><span class="material-symbols-outlined" aria-hidden="true">content_copy</span></button></template></dd></div>
                        </template>
                    </dl>
                </article>
                <article x-show="paymentInfo.paypal_account && isUsd" class="rounded-lg border border-surface-container-highest bg-surface-container-lowest p-3">
                    <h3 class="flex items-center gap-2 font-semibold"><span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">payments</span>PayPal</h3>
                    <p class="mt-0.5 text-xs text-on-surface-variant">{{ $t['method_paypal_desc'] }}</p>
                    <p class="mt-2 flex items-center gap-1.5 text-[19px] font-bold"><span class="break-all" x-text="paymentInfo.paypal_account"></span><button type="button" class="asic-copy" @click="window.asicCopy(paymentInfo.paypal_account, $el)" aria-label="{{ __('asic-participant.portal.ask.copy') }}"><span class="material-symbols-outlined" aria-hidden="true">content_copy</span></button></p>
                    <p x-show="paypalFee" class="mt-2 rounded-lg bg-[#E2ECE5] px-3 py-2 text-xs font-semibold text-primary" x-text="i18n.paypal_amount.replace(':amount', formatAmount(paypalAmount)).replace(':fee', paypalFee)"></p>
                </article>
                <article x-show="hasBank" class="rounded-lg border border-surface-container-highest bg-surface-container-lowest p-3">
                    <h3 class="flex items-center gap-2 font-semibold"><span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">public</span>{{ $t['method_wiseflip'] }}</h3>
                    <p class="mt-0.5 text-xs text-on-surface-variant">{{ $t['method_wiseflip_desc'] }}</p>
                    <p x-show="idrEquivalent" class="mt-2 text-xs font-semibold" x-text="i18n.wise_exact.replace(':idr', window.asicMoney(idrEquivalent, 'IDR'))"></p>
                </article>
                <p class="text-xs text-on-surface-variant" x-text="isUsd ? i18n.fee_note_intl : i18n.fee_note_domestic"></p>
                <p x-show="internationalNote" class="whitespace-pre-line font-semibold" x-text="internationalNote"></p>
            </div>
            <p x-show="cancelled" role="alert" class="rounded-xl bg-error-container p-4 text-sm text-on-error-container">{{ $t['cancelled'] }}</p>
            <div x-show="cancelled"><x-ui.ask topic="cancelled" :js="'{ id: registration?.id_registration, invoice: invoice?.nomor_invoice }'" /></div>
            <p x-show="!cancelled && ['Kedaluwarsa', 'Kadaluwarsa'].includes(invoice.status_pembayaran)" role="alert" class="rounded-xl bg-error-container p-4 text-sm text-on-error-container">{{ $t['expired'] }}</p>
            <div x-show="!cancelled && ['Kedaluwarsa', 'Kadaluwarsa'].includes(invoice.status_pembayaran)"><x-ui.ask topic="payment_expired" :js="'{ id: registration?.id_registration, invoice: invoice?.nomor_invoice }'" /></div>
            <template x-if="!payFirst && !cancelled && (invoice.status_pembayaran === 'Menunggu Pembayaran' || invoice.status_pembayaran === 'Ditolak')">
                <form data-tour="pay-proof" class="space-y-4 border-t border-surface-container-highest pt-5" @submit.prevent="uploadProof($event)">
                    <h2 class="flex items-center gap-2.5 text-xl font-bold"><span class="flex h-8 w-8 items-center justify-center rounded-2xl bg-primary text-[17px] text-white">2</span>{{ $t['upload_title'] }}</h2>
                    <p class="font-bold">{{ $t['amount_note'] }}</p>
                    <x-ui.spam-note />
                    <label class="block text-sm font-semibold">{{ $t['method'] }}
                        <select name="metode_pembayaran" required class="mt-1 block w-full rounded-xl border-surface-container-highest text-sm">
                            <option value="">{{ $t['method_choose'] }}</option>
                            <template x-for="(label, key) in methodOptions" :key="key"><option :value="key" x-text="label"></option></template>
                        </select>
                    </label>
                    <p x-show="fieldErrors.metode_pembayaran" x-text="fieldErrors.metode_pembayaran?.[0]" class="text-sm text-error"></p>
                    <label class="block text-sm font-semibold">{{ $t['proof'] }}
                        <input type="file" name="file_bukti" accept=".jpg,.jpeg,.png,.pdf" required class="mt-1 block w-full rounded-xl border-surface-container-highest text-sm">
                    </label>
                    <p x-show="fieldErrors.file_bukti" x-text="fieldErrors.file_bukti?.[0]" class="text-sm text-error"></p>
                    <label class="block text-sm font-semibold">{{ $t['note'] }}
                        <textarea name="catatan_peserta" rows="2" class="mt-1 block w-full rounded-xl border-surface-container-highest"></textarea>
                    </label>
                    <p x-show="fieldErrors.catatan_peserta" x-text="fieldErrors.catatan_peserta?.[0]" class="text-sm text-error"></p>
                    <button type="submit" :disabled="submitting" :aria-busy="submitting" class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50" x-text="submitting ? i18n.sending : i18n.send"></button>
                </form>
            </template>
            <p x-show="invoice.status_pembayaran === 'Menunggu Verifikasi'" class="rounded-xl bg-[#E8F0FE] p-5 text-[17px] font-bold text-[#1a4fa0]">{{ $t['waiting'] }}</p>
            <p x-show="invoice.status_pembayaran === 'Terverifikasi'" class="rounded-xl bg-[#E2ECE5] p-5 text-[17px] font-bold text-primary" x-text="isFree ? i18n.free_note : i18n.verified"></p>
        </section>
    </template>
    @include('participant._group', ['group' => $group])
</main>
@endsection
