<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Registration;
use App\Models\RegistrationFee;
use App\Models\RegistrationPeriod;
use App\Support\Currency;
use App\Support\FeeLabel;
use App\Support\PaymentSettings;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Penerbit invoice otomatis (KF-20). Tarif diambil dari registration_fee lalu di-snapshot
 * ke invoice_detail + total_tagihan + PDF tersimpan, sehingga perubahan tarif tidak
 * memengaruhi invoice yang sudah terbit. Mata uang tarif mengikuti negara peserta
 * (Currency::forRegistration) dan di-snapshot ke invoice.mata_uang; tidak ada fallback ke mata uang lain.
 */
class InvoiceIssuer
{
    public function __construct(private DocumentService $documents, private PaperFamily $papers) {}

    /**
     * @return array{status: 'issued'|'exists'|'skipped', invoice: ?Invoice, reason: ?string}
     */
    public function issueFor(Registration $registration): array
    {
        return DB::transaction(function () use ($registration) {
            // Registrasi utama dikunci dulu: dua abstrak yang diterima bersamaan tidak boleh sama-sama dianggap yang pertama.
            Registration::whereKey($registration->id_parent ?? $registration->getKey())->lockForUpdate()->first();
            $reg = Registration::with(['registrationAddOns.addOn'])
                ->whereKey($registration->getKey())->lockForUpdate()->firstOrFail();

            if ($existing = Invoice::where('id_registration', $reg->id_registration)->first()) {
                return ['status' => 'exists', 'invoice' => $existing, 'reason' => null];
            }
            if ($reg->registration_status !== 'Terdaftar') {
                return $this->skipped('Registrasi tidak berstatus Terdaftar.');
            }
            $currency = Currency::forRegistration($reg);
            $feeFor = fn (?int $idPeriod) => RegistrationFee::match([
                'id_event' => $reg->id_event,
                'id_period' => $idPeriod,
                'registration_type' => $reg->registration_type,
                'attendance_mode' => $reg->attendance_mode,
                'tujuan_publikasi' => $reg->publication_option,
                'mata_uang' => $currency,
            ], $reg->participation_type);
            $fee = $feeFor($reg->id_period);
            // Periode peserta sudah berakhir dan tarifnya tidak ada lagi: pakai tarif periode yang masih buka, supaya invoice tidak macet.
            if (! $fee && $reg->registrationPeriod?->isOver()) {
                $fee = $feeFor(RegistrationPeriod::nextOpen($reg->id_event)?->id_period);
            }
            if (! $fee) {
                return $this->skipped("Tarif {$currency} untuk kombinasi event/periode/kategori/mode/publikasi belum dikonfigurasi.");
            }
            $extra = $this->papers->fullInvoice($reg) !== null;
            if ($extra && $this->papers->discount($fee, $reg->participation_type) === null) {
                return $this->skipped("Tarif {$currency} tanpa publikasi belum diisi, sehingga potongan 50% abstrak tambahan tidak bisa dihitung.");
            }

            if (! $extra && ($missing = $this->unpricedAddOn($reg, $currency)) !== null) {
                return $this->skipped("Tarif {$currency} untuk layanan tambahan \"{$missing}\" belum diisi.");
            }

            $items = $this->lineItems($reg, $fee, $extra);
            $total = max(0.0, round(array_sum(array_column($items, 'subtotal')), 2));

            $template = $this->documents->resolveTemplate($reg->id_event, 'Invoice');
            $nomor = $this->documents->nextNumber($template, 'Invoice', $reg);
            $due = now()->addDays((int) config('asic.invoice_due_days', 7))->toDateString();

            // Tarif Rp0 (mis. non-presenter daring): langsung lunas, tanpa PDF invoice dan tanpa permintaan membayar.
            $free = $total <= 0;

            $invoice = Invoice::create([
                'id_registration' => $reg->id_registration,
                'id_fee' => $fee->id_fee,
                'nomor_invoice' => $nomor,
                'tanggal_invoice' => now(),
                'tanggal_jatuh_tempo' => $free ? now()->toDateString() : $due,
                'total_tagihan' => $total,
                'abstrak_tambahan' => $extra,
                'mata_uang' => $currency,
                'payment_qr_info' => $free ? null : PaymentSettings::current()['qr_info'],
                'status_pembayaran' => $free ? 'Terverifikasi' : 'Menunggu Pembayaran',
            ]);
            foreach ($items as $item) {
                InvoiceDetail::create(['id_invoice' => $invoice->id_invoice] + $item);
            }

            if (! $free) {
                $this->documents->issue($reg, 'Invoice', [
                    'items' => $items, 'total' => $total, 'invoice_due' => $due, 'currency' => $currency,
                    'payment_qr_info' => $invoice->payment_qr_info,
                ], $nomor);
            }

            return ['status' => 'issued', 'invoice' => $invoice, 'reason' => null];
        });
    }

    /**
     * Rincian biaya invoice dari satu tarif (dipakai saat terbit dan saat pindah ke tarif reguler).
     * $extra: abstrak tambahan, biaya registrasinya 50% dan tanpa layanan tambahan (sudah ada di invoice penuh).
     *
     * @return list<array{jenis_biaya: string, deskripsi: ?string, jumlah: int, harga_satuan: float, subtotal: float}>
     */
    public function lineItems(Registration $reg, RegistrationFee $fee, bool $extra = false): array
    {
        // Layanan tambahan melekat ke orangnya (registrasi utama), jadi ikut invoice penuh walau abstrak yang diterima bukan yang pertama dikirim.
        $addOns = $extra ? [] : $reg->root()->loadMissing('registrationAddOns.addOn')->registrationAddOns;
        $items = [[
            'jenis_biaya' => FeeLabel::registration($reg->registration_type, $reg->attendance_mode),
            'deskripsi' => FeeLabel::publication($reg->publication_option),
            'jumlah' => 1,
            'harga_satuan' => (float) $fee->amount,
            'subtotal' => (float) $fee->amount,
        ]];
        if ((float) $fee->discount > 0) {
            $items[] = [
                'jenis_biaya' => FeeLabel::DISCOUNT, 'deskripsi' => null,
                'jumlah' => 1, 'harga_satuan' => -(float) $fee->discount, 'subtotal' => -(float) $fee->discount,
            ];
        }
        if ($extra && ($cut = (float) $this->papers->discount($fee, $reg->participation_type)) > 0) {
            $items[] = [
                'jenis_biaya' => FeeLabel::EXTRA_ABSTRACT, 'deskripsi' => null,
                'jumlah' => 1, 'harga_satuan' => -$cut, 'subtotal' => -$cut,
            ];
        }
        foreach ($addOns as $line) {
            $qty = max(1, (int) $line->jumlah);
            // Dihitung ulang dalam mata uang tarifnya. Subtotal saat registrasi tidak dipakai: peserta bisa ganti negara
            // sebelum invoice terbit, dan USD 25 tidak boleh terbaca sebagai Rp 25.
            $price = $line->addOn?->priceFor(Currency::normalize($fee->mata_uang))
                ?? throw new DomainException("Layanan tambahan #{$line->id_add_on} tidak punya tarif {$fee->mata_uang}.");
            $items[] = [
                'jenis_biaya' => FeeLabel::addOn($line->addOn?->nama_add_on),
                'deskripsi' => null, 'jumlah' => $qty,
                'harga_satuan' => $price, 'subtotal' => round($price * $qty, 2),
            ];
        }

        return $items;
    }

    /** Nama layanan tambahan pertama yang tidak punya tarif dalam mata uang ini; null bila semua ada. */
    private function unpricedAddOn(Registration $reg, string $currency): ?string
    {
        $line = $reg->root()->loadMissing('registrationAddOns.addOn')->registrationAddOns
            ->first(fn ($line) => $line->addOn?->priceFor($currency) === null);

        return $line ? ($line->addOn?->nama_add_on ?? '#'.$line->id_add_on) : null;
    }

    private function skipped(string $reason): array
    {
        return ['status' => 'skipped', 'invoice' => null, 'reason' => $reason];
    }
}
