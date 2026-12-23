<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Registration;
use App\Models\RegistrationFee;
use App\Models\RegistrationPeriod;
use App\Services\DocumentRenderer as Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Aturan jatuh tempo invoice (kesepakatan mitra Meeting 2, 10 Nov 2026; rincian = keputusan
 * sementara K-05/K-06 di docs/KEPUTUSAN.md):
 * - Invoice bertarif periode awal (early bird) yang lewat jatuh tempo: diskon hangus, invoice
 *   diterbitkan ulang dengan tarif periode berikutnya (reguler) dan jatuh tempo baru 7 hari.
 * - Invoice bertarif reguler yang lewat jatuh tempo: Kedaluwarsa. Bendahara boleh memperpanjang
 *   maksimal config('asic.max_invoice_extensions') kali; lewat lagi setelah batas itu = registrasi dibatalkan.
 */
class OverdueInvoiceProcessor
{
    public const OPEN_STATUSES = ['Menunggu Pembayaran', 'Ditolak'];

    public function __construct(private DocumentService $documents, private InvoiceIssuer $issuer, private PaperFamily $papers) {}

    public static function maxExtensions(): int
    {
        return (int) config('asic.max_invoice_extensions', 2);
    }

    public static function dueDate(Invoice $invoice): ?Carbon
    {
        $due = $invoice->tanggal_jatuh_tempo_baru ?? $invoice->tanggal_jatuh_tempo;

        return $due ? Carbon::parse($due)->endOfDay() : null;
    }

    public function isOverdue(Invoice $invoice): bool
    {
        $due = self::dueDate($invoice);

        return $due !== null && $due->isPast() && in_array($invoice->status_pembayaran, self::OPEN_STATUSES, true);
    }

    /** Tarif periode berikutnya untuk kombinasi yang sama; null bila invoice sudah bertarif periode terakhir (reguler). */
    public function laterFee(Invoice $invoice): ?RegistrationFee
    {
        $fee = RegistrationFee::find($invoice->id_fee);
        $period = $fee ? RegistrationPeriod::find($fee->id_period) : null;
        if (! $fee || ! $period) {
            return null;
        }
        $laterPeriods = RegistrationPeriod::where('id_event', $fee->id_event)
            ->where('tanggal_mulai', '>', $period->tanggal_mulai)
            ->orderBy('tanggal_mulai')->pluck('id_period');
        foreach ($laterPeriods as $idPeriod) {
            $later = RegistrationFee::match([
                'id_event' => $fee->id_event, 'id_period' => $idPeriod,
                'registration_type' => $fee->registration_type, 'attendance_mode' => $fee->attendance_mode,
                'tujuan_publikasi' => $fee->tujuan_publikasi, 'mata_uang' => $invoice->mata_uang,
            ], $invoice->registration?->participation_type);
            if ($later) {
                return $later;
            }
        }

        return null;
    }

    public function isEarlyBird(Invoice $invoice): bool
    {
        return $this->laterFee($invoice) !== null;
    }

    /** @return 'repriced'|'expired'|'cancelled'|null */
    public function process(Invoice $invoice): ?string
    {
        return DB::transaction(function () use ($invoice): ?string {
            $inv = Invoice::with('registration')->lockForUpdate()->find($invoice->id_invoice);
            if (! $inv || ! $this->isOverdue($inv) || $inv->registration?->registration_status === 'Dibatalkan') {
                return null;
            }
            if ($fee = $this->laterFee($inv)) {
                $this->reprice($inv, $fee);

                return 'repriced';
            }
            $inv->update(['status_pembayaran' => 'Kedaluwarsa']);
            if ((int) $inv->jumlah_perpanjangan >= self::maxExtensions()) {
                $inv->registration->update(['registration_status' => 'Dibatalkan']);
                app(StatusNotifier::class)->notify($inv->registration, 'registration_cancelled', 'registration_cancelled:'.$inv->id_registration);
                $this->afterCancelled($inv);

                return 'cancelled';
            }
            app(StatusNotifier::class)->notify($inv->registration, 'invoice_expired', 'invoice_expired:'.$inv->id_invoice.':'.(int) $inv->jumlah_perpanjangan);

            return 'expired';
        });
    }

    /** @return array{repriced: int, expired: int, cancelled: int} */
    public function processAll(): array
    {
        $counts = ['repriced' => 0, 'expired' => 0, 'cancelled' => 0];
        Invoice::whereIn('status_pembayaran', self::OPEN_STATUSES)
            ->whereRaw('COALESCE(tanggal_jatuh_tempo_baru, tanggal_jatuh_tempo) < ?', [now()->toDateString()])
            ->orderBy('id_invoice')
            ->each(function (Invoice $invoice) use (&$counts): void {
                try {
                    if ($result = $this->process($invoice)) {
                        $counts[$result]++;
                    }
                } catch (Throwable $e) {
                    // Satu invoice bermasalah (mis. tarif layanan tambahannya dihapus) tidak boleh menahan yang lain.
                    Log::error('invoice.overdue_failed', ['id_invoice' => $invoice->id_invoice, 'error' => $e->getMessage()]);
                }
            });

        return $counts;
    }

    /**
     * Invoice penuh batal: orangnya tetap terdaftar lewat abstrak lain yang masih aktif, dan invoice potongan
     * tertua menjadi invoice penuh. Potongan 50% hanya berlaku bila ada satu abstrak yang dibayar penuh.
     */
    private function afterCancelled(Invoice $cancelled): void
    {
        $registration = $cancelled->registration;
        $family = $registration->family()->pluck('id_registration');
        $this->papers->promoteIfCancelled($registration);
        if ($cancelled->abstrak_tambahan) {
            return;
        }
        $next = Invoice::with('registration')->whereIn('id_registration', $family)->where('abstrak_tambahan', true)
            ->where('status_pembayaran', '!=', 'Terverifikasi')
            ->whereHas('registration', fn ($q) => $q->where('registration_status', 'Terdaftar'))
            ->orderBy('id_invoice')->lockForUpdate()->first();
        if ($next && ($fee = RegistrationFee::find($next->id_fee)) && $this->papers->fullInvoice($next->registration) === null) {
            $next->abstrak_tambahan = false;
            $this->reprice($next, $fee, 'invoice_full_price');
        }
    }

    private function reprice(Invoice $inv, RegistrationFee $fee, string $kind = 'invoice_repriced'): void
    {
        /** @var Registration $reg */
        $reg = Registration::with(['registrationAddOns.addOn', 'registrationPeriod'])->findOrFail($inv->id_registration);
        $oldPeriod = $reg->registrationPeriod?->nama_periode;
        $reg->update(['id_period' => $fee->id_period]);
        $reg->load('registrationPeriod');

        $items = $this->issuer->lineItems($reg, $fee, (bool) $inv->abstrak_tambahan);
        $total = max(0.0, round(array_sum(array_column($items, 'subtotal')), 2));
        $due = now()->addDays((int) config('asic.invoice_due_days', 7))->toDateString();

        $note = $kind === 'invoice_full_price'
            ? 'Revised invoice: the full-price registration was cancelled, so the 50% discount for an additional abstract no longer applies.'
            : DocumentService::revisionNote($oldPeriod ?: 'early bird', $reg->registrationPeriod?->nama_periode);

        $inv->invoiceDetails()->delete();
        foreach ($items as $item) {
            InvoiceDetail::create(['id_invoice' => $inv->id_invoice] + $item);
        }
        $inv->update([
            'id_fee' => $fee->id_fee, 'total_tagihan' => $total, 'tanggal_invoice' => now(),
            'tanggal_jatuh_tempo' => $due, 'tanggal_jatuh_tempo_baru' => null, 'jumlah_perpanjangan' => 0,
            'status_pembayaran' => 'Menunggu Pembayaran', 'catatan_revisi' => $note,
        ]);

        $document = $this->documents->reissue($reg, 'Invoice', [
            'items' => $items, 'total' => $total, 'invoice_due' => $due, 'currency' => $inv->mata_uang,
            'payment_qr_info' => $inv->payment_qr_info, 'revision_note' => $note,
        ], $inv->nomor_invoice);

        app(StatusNotifier::class)->notify($reg, $kind, 'document:'.$document->id_document.':'.($kind === 'invoice_repriced' ? 'repriced' : 'full').':'.$inv->id_invoice.':'.$fee->id_fee, [
            'due' => $due, 'total' => Money::money($total, $inv->mata_uang).' '.$inv->mata_uang,
        ]);
    }
}
