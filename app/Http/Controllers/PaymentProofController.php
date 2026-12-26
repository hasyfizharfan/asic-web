<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Models\Invoice;
use App\Models\PaymentProof;
use App\Models\Role;
use App\Models\UserAccount;
use App\Services\InvoiceSettlement;
use App\Services\StaffNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * KF-21: peserta mengunggah bukti pembayaran sebelum jatuh tempo.
 * Dibuat karena endpoint ini belum ada di repo dan menjadi prasyarat verifikasi Bendahara;
 * sinkronkan dengan anggota tim yang memegang modul M-06 sisi peserta.
 */
class PaymentProofController extends Controller
{
    use ApiResponses;

    public function store(Request $request, int $id_invoice): JsonResponse
    {
        /** @var UserAccount $user */
        $user = Auth::user();

        $input = $request->validate([
            'file_bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'metode_pembayaran' => ['nullable', 'string', 'in:'.implode(',', PaymentProof::METHODS)],
            'catatan_peserta' => ['nullable', 'string', 'max:1000'],
        ], [
            'file_bukti.required' => 'Berkas bukti pembayaran wajib diunggah.',
            'file_bukti.mimes' => 'Bukti pembayaran harus berformat JPG, PNG, atau PDF.',
            'file_bukti.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ]);

        $outcome = DB::transaction(function () use ($id_invoice, $user, $request, $input) {
            $invoice = Invoice::with(['registration.participant', 'registration.abstractSubmission'])->lockForUpdate()->find($id_invoice);
            if ($blocker = app(InvoiceSettlement::class)->blocker($invoice, $user)) {
                return $blocker;
            }

            $path = $request->file('file_bukti')->store('payment-proofs/'.$invoice->id_invoice, 'local');
            $proof = PaymentProof::create([
                'id_invoice' => $invoice->id_invoice,
                'file_bukti' => $path,
                'tanggal_upload' => now(),
                // Peserta mentransfer sesuai total tagihan (nominal tidak diisi/diubah peserta);
                // kecocokan dana dengan mutasi rekening diperiksa Bendahara.
                'nominal_transfer' => $invoice->total_tagihan,
                'metode_pembayaran' => $input['metode_pembayaran'] ?? null,
                'catatan_peserta' => $input['catatan_peserta'] ?? null,
            ]);
            $invoice->update(['status_pembayaran' => 'Menunggu Verifikasi']);

            return compact('proof', 'invoice');
        });

        if (isset($outcome['error'])) {
            return $this->fail($outcome['message'], $outcome['error']);
        }

        Log::info('payment.proof_uploaded', ['id_invoice' => $outcome['invoice']->id_invoice, 'id_payment_proof' => $outcome['proof']->id_payment_proof]);
        app(StaffNotifier::class)->notifyRole(
            Role::ROLE_BENDAHARA, 'payment_proof_submitted',
            StaffNotifier::url('portal.treasurer.payments.show', ['id' => $outcome['invoice']->id_invoice]),
            ['number' => $outcome['invoice']->nomor_invoice, 'name' => $outcome['invoice']->registration?->participant?->full_name],
            'proof:'.$outcome['proof']->id_payment_proof,
        );

        return $this->ok(__('asic-api.messages.bukti_pembayaran_berhasil_diunggah_dan_menunggu_ve'), [
            'id_payment_proof' => $outcome['proof']->id_payment_proof,
            'status_pembayaran' => $outcome['invoice']->status_pembayaran,
        ], Response::HTTP_CREATED);
    }
}
