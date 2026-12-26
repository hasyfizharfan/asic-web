<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\IssuedDocument;
use App\Models\Registration;
use App\Models\UserAccount;
use App\Support\Slides;
use App\Support\StatusLabel;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\Response;

/** Aturan membayar dan melunasi invoice, sama untuk bukti transfer maupun pembayaran online. */
class InvoiceSettlement
{
    public function __construct(private DocumentService $documents, private StatusNotifier $notifier, private PaperFamily $papers) {}

    /** @return array{error: int, message: string}|null alasan invoice belum/tidak bisa dibayar oleh akun ini */
    public function blocker(?Invoice $invoice, UserAccount $user): ?array
    {
        if (! $invoice) {
            return ['error' => Response::HTTP_NOT_FOUND, 'message' => __('asic-api.messages.invoice_tidak_ditemukan')];
        }
        if ($invoice->registration?->participant?->id_user !== $user->id_user) {
            return ['error' => Response::HTTP_FORBIDDEN, 'message' => __('asic-api.messages.anda_bukan_pemilik_invoice_ini')];
        }
        // KF-20: presenter membayar setelah abstrak diterima (invoice lama yang terbit dini tidak dihapus).
        if ($invoice->registration->isPresenter() && $invoice->registration->abstractSubmission?->status_abstrak !== 'Diterima') {
            return ['error' => Response::HTTP_UNPROCESSABLE_ENTITY, 'message' => __('asic-api.payment.presenter_abstract_not_accepted')];
        }
        if (! in_array($invoice->status_pembayaran, OverdueInvoiceProcessor::OPEN_STATUSES, true)) {
            return ['error' => Response::HTTP_CONFLICT, 'message' => __('asic-api.payment.not_payable', ['status' => StatusLabel::of($invoice->status_pembayaran)])];
        }
        $due = $invoice->tanggal_jatuh_tempo_baru ?? $invoice->tanggal_jatuh_tempo;
        if ($due && Carbon::parse($due)->endOfDay()->isPast()) {
            return ['error' => Response::HTTP_UNPROCESSABLE_ENTITY, 'message' => __('asic-api.messages.batas_waktu_pembayaran_invoice_sudah_terlewat')];
        }
        if ($full = $this->papers->waitsForFull($invoice)) {
            return ['error' => Response::HTTP_UNPROCESSABLE_ENTITY, 'message' => __('asic-api.papers.pay_full_first', ['id' => $full->id_registration])];
        }

        return null;
    }

    /** Lunasi invoice dan terbitkan receipt. Panggil di dalam transaksi dengan invoice terkunci. */
    public function settle(Invoice $invoice, mixed $paidAt): ?IssuedDocument
    {
        $invoice->update(['status_pembayaran' => 'Terverifikasi']);

        return $this->documents->issue($invoice->registration, 'Receipt', [
            'invoice_nomor' => $invoice->nomor_invoice,
            'amount' => $invoice->total_tagihan,
            'currency' => $invoice->mata_uang ?? 'IDR',
            'verified_at' => $paidAt,
            'items' => $invoice->invoiceDetails()->get(['jenis_biaya', 'deskripsi', 'jumlah', 'harga_satuan', 'subtotal'])->toArray(),
        ]);
    }

    public function notifyPaid(Registration $registration, string $dedupe): void
    {
        $this->notifier->notify($registration, 'payment_valid', $dedupe, ['reason' => null]);
        $this->remindSlides($registration);
    }

    /** Setelah lunas, tugas presenter oral berikutnya adalah mengirim slide. */
    public function remindSlides(Registration $registration): void
    {
        $paid = $registration->fresh();
        if (Slides::missing($paid)) {
            $this->notifier->notify($paid, 'slides_request', 'slides:'.$paid->id_registration, Slides::params($paid));
        }
    }
}
