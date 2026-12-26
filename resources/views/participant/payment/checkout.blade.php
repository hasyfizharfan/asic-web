@php
    $t = trans('asic-participant.portal.checkout');
    $info = \App\Support\PaymentSettings::current();
    $event = $registration?->event;
    $receipt = $registration ? $documents->where('id_registration', $registration->id_registration)->firstWhere('jenis_dokumen', 'Receipt') : null;
    $invoiceDoc = $registration ? $documents->where('id_registration', $registration->id_registration)->where('jenis_dokumen', 'Invoice')->sortByDesc('id_document')->first() : null;
    $preview = fn ($doc) => 'window.asicPreview('.\Illuminate\Support\Js::from('/api/documents/'.$doc->id_document.'/download').', '.\Illuminate\Support\Js::from($doc->jenis_dokumen.' '.$doc->nomor_dokumen).')';
    $askJs = '{ id: registration?.id_registration, invoice: invoice?.nomor_invoice }';
    $gold = 'inline-flex h-14 items-center justify-center gap-3 rounded-full bg-[#E9B41A] px-8 text-[18px] font-bold text-[#06291A] hover:bg-[#f5c63a] disabled:opacity-70';
    $ghost = 'inline-flex h-14 items-center justify-center gap-2.5 rounded-full border border-white/45 px-7 text-[17px] font-bold text-white hover:bg-white/10';
@endphp
@extends('layouts.portal', [
    'role' => 'participant',
    'roleName' => __('asic-participant.portal.checkout.title'),
    'nav' => $participantNav,
])

@section('content')
<div class="space-y-8" x-data="asicCheckout({
    i18n: @js($t), bill: @js($t['bill']), requestedId: @js((string) ($registration?->id_registration ?? '')),
    notices: @js(['accepted' => __('asic-participant.portal.dashboard.actions.loa_invoice.title'), 'presenter' => __('asic-participant.flow.invoice_after_acceptance'), 'other' => __('asic-participant.flow.invoice_unavailable')]),
    payFirst: @js($payFirst !== null), online: @js($online), paymentInfo: @js($info),
    methods: @js(collect(\App\Models\PaymentProof::METHODS)->reject(fn ($m) => $m === 'paypal' && blank($info['paypal_account']))->mapWithKeys(fn ($m) => [$m => __('asic-common.payment_methods.'.$m)]))
})">
    @include('participant._papers', ['route' => 'portal.participant.payment.checkout'])

    {{-- Panel utama: aula ASIC yang redup selama belum lunas, menyala setelah lunas. --}}
    <section x-ref="hero" class="asic-hall" :class="{ 'is-lit': lit, 'is-new': justPaid }" :aria-busy="loading">
        <img src="{{ asset('images/asic/editions/hero-2024.jpg') }}" alt="" class="asic-hall__photo">
        <div class="asic-hall__main">
            <template x-if="! invoice">
                <div>
                    <h1 class="asic-hall__title" x-text="loading ? i18n.loading : loadError || notice" :role="loadError ? 'alert' : 'status'">{{ $t['loading'] }}</h1>
                </div>
            </template>
            <template x-if="invoice">
                <div>
                    <h1 class="asic-hall__title flex items-center gap-3" aria-live="polite">
                        <svg x-show="lit" class="asic-check is-drawn asic-hall__check" viewBox="0 0 72 72" aria-hidden="true"><circle cx="36" cy="36" r="33"/><path d="M22 37l10 10 19-21"/></svg>
                        <span x-show="view === 'checking'" class="asic-hall__spin" aria-hidden="true"></span>
                        <span x-text="i18n.state[view]"></span>
                    </h1>
                    <p data-tour="pay-total" class="asic-hall__amount" x-text="isFree ? i18n.free : formatAmount(invoice.total_tagihan)"></p>

                    <p x-show="['due', 'blocked'].includes(view)" class="mt-4 text-[19px] text-white/90">{{ $t['due_before'] }} <b class="text-white" x-text="asicDate(due)"></b><span x-show="dueText" :class="daysLeft <= 2 ? 'font-bold text-[#E9B41A]' : ''" x-text="', ' + dueText"></span></p>
                    <p x-show="i18n.detail[view]" class="mt-4 max-w-[46ch] text-[19px] leading-snug text-white/90" x-text="i18n.detail[view]"></p>

                    <div x-show="view === 'due' && invoice.status_pembayaran === 'Ditolak'" role="alert" class="asic-hall__alert">
                        <b>{{ __('asic-participant.portal.dashboard.actions.payment_rejected.title') }}</b>
                        <span x-show="rejection"><span class="sr-only">{{ __('asic-participant.portal.ask.reason') }}:</span> <span x-text="rejection"></span></span>
                    </div>
                    <p x-show="view === 'due' && onlineState === 'declined'" role="alert" class="asic-hall__alert">{{ $t['online_declined'] }}</p>
                    <p x-show="view === 'due' && onlineState === 'pending'" role="status" class="asic-hall__alert is-calm">{{ $t['online_pending'] }}</p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        @if($payFirst)
                            <a data-tour="pay-first" x-show="view === 'blocked'" href="{{ route('portal.participant.payment.checkout', ['id_registration' => $payFirst->id_registration]) }}" class="{{ $gold }}">{{ __('asic-papers.pay_first_cta') }}<span class="material-symbols-outlined asic-arrow text-[22px]" aria-hidden="true">arrow_forward</span></a>
                        @endif
                        @if($online)
                            <button data-tour="pay-online" x-show="canPay" type="button" @click="payOnline()" :disabled="opening" :aria-busy="opening" class="{{ $gold }}"><span x-text="opening ? i18n.online_opening : i18n.online_btn">{{ $t['online_btn'] }}</span><span x-show="! opening" class="material-symbols-outlined asic-arrow text-[22px]" aria-hidden="true">arrow_forward</span></button>
                        @else
                            <button x-show="canPay" type="button" @click="openManual()" class="{{ $gold }}">{{ $t['manual_jump'] }}<span class="material-symbols-outlined text-[22px]" aria-hidden="true">arrow_downward</span></button>
                        @endif
                        @if($receipt)
                            <button x-show="view === 'paid'" type="button" @click="{{ $preview($receipt) }}" class="{{ $gold }}"><span class="material-symbols-outlined text-[22px]" aria-hidden="true">receipt_long</span>{{ $t['see_receipt'] }}</button>
                        @endif
                        @if($registration?->attendance_mode === 'Luring')
                            <a x-show="lit" href="{{ route('portal.participant.attendance') }}" class="{{ $ghost }}"><span class="material-symbols-outlined text-[22px]" aria-hidden="true">qr_code_2</span>{{ $t['see_qr'] }}</a>
                        @endif
                        @foreach(['payment_rejected' => "view === 'due' && invoice.status_pembayaran === 'Ditolak'", 'payment_expired' => "view === 'expired'", 'cancelled' => "view === 'cancelled'", 'payment_info' => "['waiting', 'review'].includes(view)"] as $topic => $when)
                            <div x-show="{{ $when }}"><x-ui.ask :topic="$topic" dark :js="$askJs" class="h-14! rounded-full! px-7!" /></div>
                        @endforeach
                    </div>
                    @if($online)
                        <div x-show="canPay" class="mt-4 space-y-1 text-[16px] text-white/85">
                            <p>{{ $t['online_desc'] }}</p>
                            @if($online['rate'])<p>{{ strtr($t['online_rate'], [':idr' => \App\Support\Currency::format($online['amount'], 'IDR'), ':rate' => \App\Support\Currency::format($online['rate'], 'IDR')]) }}</p>@endif
                            @if($onlineTest)<p class="font-bold text-[#E9B41A]">{{ $t['online_test'] }}</p>@endif
                        </div>
                    @endif
                </div>
            </template>
        </div>

        {{-- Rincian tagihan --}}
        <template x-if="invoice">
            <div class="asic-hall__bill">
                @if($registration)
                    <p class="text-[22px] font-bold leading-tight">{{ $participant?->full_name }}</p>
                    <p class="mt-1 text-[16px] text-white/80">{{ __('asic-directory.types')[$registration->participation_type] ?? $registration->participation_type }}, {{ mb_strtolower(\App\Support\StatusLabel::of($registration->attendance_mode)) }}</p>
                @endif
                <ul class="mt-6 space-y-3 text-[17px]">
                    <template x-for="(line, i) in lines" :key="i">
                        <li class="flex items-baseline justify-between gap-4"><span><span x-text="line.label"></span><span x-show="line.note" class="block text-[15px] text-white/75" x-text="line.note"></span></span><b class="shrink-0 tabular-nums" x-text="line.amount"></b></li>
                    </template>
                </ul>
                <p x-show="lines.length > 1" class="mt-4 flex items-baseline justify-between gap-4 border-t border-white/25 pt-4 text-[17px]"><b>{{ $t['bill']['total'] }}</b><b class="text-[22px] tabular-nums text-[#E9B41A]" x-text="isFree ? i18n.free : formatAmount(invoice.total_tagihan)"></b></p>
                <div class="mt-auto pt-8 text-[16px]">
                    @if($event)<p class="text-white/80">{{ \App\Support\DateRange::format($event->tanggal_mulai, $event->tanggal_selesai) }}<br>{{ $event->lokasi }}</p>@endif
                    <p x-show="! isFree" class="mt-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-1"><span class="tabular-nums" x-text="invoice.nomor_invoice"></span>@if($invoiceDoc)<button type="button" @click="{{ $preview($invoiceDoc) }}" class="font-bold underline underline-offset-4 hover:text-[#E9B41A]">{{ $t['see_invoice'] }}</button>@endif</p>
                </div>
            </div>
        </template>
    </section>

    {{-- Transfer sendiri: pilihan kedua bila pembayaran online tersedia. --}}
    <template x-if="canPay">
        <section x-ref="manual" class="scroll-mt-24" aria-labelledby="manual-title">
            @if($online)
                <button type="button" data-tour="pay-manual" @click="manualOpen = ! manualOpen" :aria-expanded="manualOpen.toString()" aria-controls="manual-body" class="asic-manual-toggle">
                    <span><span id="manual-title" class="block text-[24px] font-bold leading-tight">{{ $t['manual_title'] }}</span><span class="mt-1 block text-[17px] text-on-surface-variant">{{ $t['manual_lead'] }}</span></span>
                    <span class="material-symbols-outlined asic-manual-toggle__icon" aria-hidden="true">keyboard_arrow_down</span>
                </button>
            @else
                <h2 id="manual-title" class="text-[28px] font-bold leading-tight">{{ $t['manual_title'] }}</h2>
                <p class="mt-1 text-[17px] text-on-surface-variant">{{ $t['manual_lead'] }}</p>
            @endif

            <div id="manual-body" class="asic-reveal" :class="{ 'is-open': manualOpen }">
                <div>
                    <form class="grid gap-x-12 gap-y-10 pb-1 pt-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]" @submit.prevent="uploadProof($event)">
                        <div data-tour="pay-method">
                            <fieldset>
                                <legend class="text-[17px] font-bold">{{ $t['method_ask'] }}</legend>
                                <div class="asic-seg mt-3">
                                    <template x-for="option in methodOptions" :key="option.key">
                                        <label><input type="radio" name="metode_pembayaran" :value="option.key" x-model="method" class="sr-only"><span x-text="option.label"></span></label>
                                    </template>
                                </div>
                            </fieldset>
                            <p x-show="fieldErrors.metode_pembayaran" x-text="fieldErrors.metode_pembayaran?.[0]" role="alert" class="mt-2 font-bold text-error"></p>

                            <div x-show="method === 'paypal' || hasBank" class="mt-7">
                                <p x-show="['wise', 'flip'].includes(method)" class="mb-4 text-[17px]">{{ $t['method_wiseflip_desc'] }}</p>
                                <div x-show="method !== 'paypal'">
                                    <p class="text-[17px] text-on-surface-variant"><span x-text="paymentInfo.bank_name"></span><span x-show="paymentInfo.branch" x-text="', ' + paymentInfo.branch"></span></p>
                                    <p class="asic-account"><span x-text="paymentInfo.account_no"></span><button type="button" class="asic-copy" @click="window.asicCopy(paymentInfo.account_no, $el)" aria-label="{{ $t['copy_account'] }}"><span class="material-symbols-outlined" aria-hidden="true">content_copy</span></button></p>
                                    <p x-show="paymentInfo.account_name" class="text-[18px]">{{ __('asic-participant.pay_info.account_name') }} <b x-text="paymentInfo.account_name"></b></p>
                                    <p x-show="paymentInfo.swift_code && (isUsd || method !== 'bank')" class="mt-1 flex items-center gap-1 text-[18px]">SWIFT <b class="ml-1 tabular-nums" x-text="paymentInfo.swift_code"></b><button type="button" class="asic-copy" @click="window.asicCopy(paymentInfo.swift_code, $el)" aria-label="{{ $t['copy_swift'] }}"><span class="material-symbols-outlined" aria-hidden="true">content_copy</span></button></p>
                                </div>
                                <div x-show="method === 'paypal'">
                                    <p class="text-[17px] text-on-surface-variant">{{ $t['paypal_account'] }}</p>
                                    <p class="asic-account is-text"><span x-text="paymentInfo.paypal_account"></span><button type="button" class="asic-copy" @click="window.asicCopy(paymentInfo.paypal_account, $el)" aria-label="{{ $t['copy_paypal'] }}"><span class="material-symbols-outlined" aria-hidden="true">content_copy</span></button></p>
                                </div>

                                <div class="mt-6">
                                    <p class="flex flex-wrap items-center gap-x-1 text-[18px]">{{ $t['send_exactly'] }} <b class="ml-1 text-[22px] tabular-nums" x-text="formatAmount(sendAmount)"></b><button type="button" class="asic-copy" @click="window.asicCopy(sendAmount, $el)" aria-label="{{ $t['copy_amount'] }}"><span class="material-symbols-outlined" aria-hidden="true">content_copy</span></button></p>
                                    <p class="text-[16px] text-on-surface-variant">{{ $t['amount_note'] }} <span x-text="isUsd ? i18n.fee_note_intl : i18n.fee_note_domestic"></span></p>
                                    <p x-show="method === 'paypal' && paypalFee" class="mt-2 text-[16px]" x-text="i18n.paypal_amount.replace(':amount', formatAmount(paypalAmount)).replace(':fee', paypalFee)"></p>
                                    <p x-show="method !== 'paypal' && idrEquivalent" class="mt-2 text-[16px]" x-text="i18n.idr_equivalent.replace(':idr', window.asicMoney(idrEquivalent, 'IDR')).replace(':rate', window.asicMoney(rate, 'IDR'))"></p>
                                    <p x-show="['wise', 'flip'].includes(method) && idrEquivalent" class="mt-2 text-[16px] font-bold" x-text="i18n.wise_exact.replace(':idr', window.asicMoney(idrEquivalent, 'IDR'))"></p>
                                </div>
                            </div>
                            <p x-show="method !== 'paypal' && ! hasBank && ! invoice.payment_qr_info" class="mt-7 text-[18px]">{{ $t['contact_treasurer'] }}</p>
                            <div x-show="invoice.payment_qr_info || (isUsd && paymentInfo.international_note)" class="mt-6 space-y-3 text-[17px]">
                                <p x-show="invoice.payment_qr_info" class="whitespace-pre-line" x-text="invoice.payment_qr_info"></p>
                                <p x-show="isUsd && paymentInfo.international_note" class="whitespace-pre-line" x-text="paymentInfo.international_note"></p>
                            </div>
                            <div x-show="invoice.status_pembayaran === 'Menunggu Pembayaran'"><x-ui.ask topic="payment_info" :js="$askJs" class="mt-7 rounded-full!" /></div>
                        </div>

                        <div data-tour="pay-proof">
                            <h3 class="text-[17px] font-bold">{{ $t['upload_title'] }}</h3>
                            <label class="asic-drop mt-3" :class="{ 'has-file': file }" @dragover.prevent="$el.classList.add('is-over')" @dragleave="$el.classList.remove('is-over')" @drop.prevent="$el.classList.remove('is-over'); drop($event)">
                                <input x-ref="proof" type="file" name="file_bukti" accept=".jpg,.jpeg,.png,.pdf" required class="sr-only" @change="pick($event.target.files)" aria-label="{{ $t['proof'] }}">
                                <template x-if="! file"><span class="flex flex-col items-center gap-1 text-center"><span class="material-symbols-outlined text-[38px] text-primary" aria-hidden="true">add_photo_alternate</span><b class="text-[18px]">{{ $t['drop_title'] }}</b><span class="text-[16px] text-on-surface-variant">{{ $t['drop_hint'] }}</span></span></template>
                                <template x-if="file"><span class="flex w-full items-center gap-4"><img x-show="preview" :src="preview" alt="" class="h-24 w-20 shrink-0 rounded-lg object-cover"><template x-if="! preview"><span class="material-symbols-outlined grid! h-24 w-20 shrink-0 place-items-center rounded-lg bg-white text-[36px] text-primary" aria-hidden="true">picture_as_pdf</span></template><span class="min-w-0"><b class="block break-all text-[17px]" x-text="file.name"></b><span class="text-[16px] text-on-surface-variant" x-text="fileSize"></span><span class="mt-1 block text-[16px] font-bold text-primary underline underline-offset-4">{{ $t['drop_replace'] }}</span></span></span></template>
                            </label>
                            <p x-show="fieldErrors.file_bukti" x-text="fieldErrors.file_bukti?.[0]" role="alert" class="mt-2 font-bold text-error"></p>
                            <label class="mt-5 block text-[17px] font-bold">{{ $t['note'] }}
                                <textarea name="catatan_peserta" rows="2" class="mt-2 block w-full rounded-xl font-normal"></textarea>
                            </label>
                            <p x-show="fieldErrors.catatan_peserta" x-text="fieldErrors.catatan_peserta?.[0]" role="alert" class="mt-2 font-bold text-error"></p>
                            <button type="submit" :disabled="submitting" :aria-busy="submitting" class="mt-5 inline-flex h-14 w-full items-center justify-center gap-3 rounded-full bg-primary px-8 text-[18px] font-bold text-white hover:bg-[#06291A] disabled:opacity-60"><span x-text="submitting ? i18n.sending : i18n.send">{{ $t['send'] }}</span></button>
                            <x-ui.spam-note compact class="mt-4 flex items-center gap-2 text-[15px]!" />
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </template>
    @include('participant._group', ['group' => $group])
</div>
@endsection
