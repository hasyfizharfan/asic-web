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
use Illuminate\Support\Facades\DB;

/**
 * Penerbit invoice otomatis (KF-20). Tarif diambil dari registration_fee lalu di-snapshot
 * ke invoice_detail + total_tagihan + PDF tersimpan, sehingga perubahan tarif tidak
 * memengaruhi invoice yang sudah terbit. Mata uang tarif mengikuti negara peserta
 * (Currency::forRegistration) dan di-snapshot ke invoice.mata_uang; tidak ada fallback ke mata uang lain.
 */
class InvoiceIssuer
{
    public function __construct(private DocumentService $documents) {}

    /**
     * @return array{status: 'issued'|'exists'|'skipped', invoice: ?Invoice, reason: ?string}
     */
    public function issueFor(Registration $registration): array
    {
        return DB::transaction(function () use ($registration) {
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
            // Add-on (mis. Field Trip) kini punya tarif IDR dan USD; subtotal sudah dihitung dalam mata uang peserta saat registrasi.

            $items = $this->lineItems($reg, $fee);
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
     *
     * @return list<array{jenis_biaya: string, deskripsi: ?string, jumlah: int, harga_satuan: float, subtotal: float}>
     */
    public function lineItems(Registration $reg, RegistrationFee $fee): array
    {
        $reg->loadMissing('registrationAddOns.addOn');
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
        foreach ($reg->registrationAddOns as $line) {
            $qty = max(1, (int) $line->jumlah);
            $items[] = [
                'jenis_biaya' => FeeLabel::addOn($line->addOn?->nama_add_on),
                'deskripsi' => null, 'jumlah' => $qty,
                'harga_satuan' => round((float) $line->subtotal / $qty, 2), 'subtotal' => (float) $line->subtotal,
            ];
        }

        return $items;
    }

    private function skipped(string $reason): array
    {
        return ['status' => 'skipped', 'invoice' => null, 'reason' => $reason];
    }
}
