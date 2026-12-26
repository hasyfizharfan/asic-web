<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Models\Invoice;
use App\Models\OnlinePayment;
use App\Models\UserAccount;
use App\Services\Doku;
use App\Services\InvoiceSettlement;
use App\Services\OnlinePayments;
use App\Services\OverdueInvoiceProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class OnlinePaymentController extends Controller
{
    use ApiResponses;

    public function __construct(private Doku $doku, private OnlinePayments $payments, private InvoiceSettlement $settlement) {}

    /** Peserta menekan "Bayar online": balasannya alamat halaman bayar DOKU. */
    public function store(int $id_invoice): JsonResponse
    {
        /** @var UserAccount $user */
        $user = Auth::user();
        $invoice = Invoice::with(['registration.participant', 'registration.abstractSubmission'])->find($id_invoice);
        // Lewat jatuh tempo: tarif bisa berubah, jadi peserta harus melihat invoice barunya dulu.
        if ($invoice && $invoice->registration?->participant?->id_user === $user->id_user && app(OverdueInvoiceProcessor::class)->process($invoice)) {
            return $this->fail(__('asic-api.payment.online_invoice_changed'), Response::HTTP_CONFLICT);
        }
        if ($blocker = $this->settlement->blocker($invoice, $user)) {
            return $this->fail($blocker['message'], $blocker['error']);
        }
        if (! $this->doku->availableFor($user) || ! $this->payments->quote($invoice)) {
            return $this->fail(__('asic-api.payment.online_unavailable'), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $url = $this->payments->start($invoice, $user, route('portal.participant.payment.checkout', ['id_registration' => $invoice->id_registration, 'online' => 1]));
        } catch (Throwable $e) {
            Log::error('payment.online_start_failed', ['id_invoice' => $invoice->id_invoice, 'error' => $e->getMessage()]);

            return $this->fail(__('asic-api.payment.online_failed'), Response::HTTP_BAD_GATEWAY);
        }

        return $this->ok(__('asic-api.payment.online_ready'), ['url' => $url]);
    }

    /** Peserta kembali dari halaman bayar: pastikan ke DOKU, jangan percaya alamat kembalinya. */
    public function check(int $id_invoice): JsonResponse
    {
        /** @var UserAccount $user */
        $user = Auth::user();
        $invoice = Invoice::with('registration.participant')->find($id_invoice);
        if (! $invoice) {
            return $this->fail(__('asic-api.messages.invoice_tidak_ditemukan'), Response::HTTP_NOT_FOUND);
        }
        if ($invoice->registration?->participant?->id_user !== $user->id_user) {
            return $this->fail(__('asic-api.messages.anda_bukan_pemilik_invoice_ini'), Response::HTTP_FORBIDDEN);
        }

        $order = OnlinePayment::where('id_invoice', $id_invoice)->latest('id_online_payment')->first();
        $failed = false;
        if ($order && $this->doku->configured()) {
            try {
                $failed = $this->payments->check($order);
            } catch (Throwable $e) {
                Log::warning('payment.online_check_failed', ['order' => $order->nomor_order, 'error' => $e->getMessage()]);
            }
        }

        return $this->ok(__('asic-api.payment.online_checked'), [
            'status_pembayaran' => $invoice->fresh()->status_pembayaran,
            'online_status' => $order?->fresh()?->status,
            'last_attempt_failed' => $failed,
        ]);
    }

    /** Dipanggil server DOKU, tanpa login. Satu-satunya bukti keasliannya adalah tanda tangan. */
    public function notification(Request $request): JsonResponse
    {
        $valid = $this->doku->signatureIsValid('/'.ltrim($request->path(), '/'), $request->getContent(),
            $request->header('Client-Id'), $request->header('Request-Id'), $request->header('Request-Timestamp'), $request->header('Signature'));
        if (! $valid) {
            Log::warning('payment.online_bad_signature', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Invalid signature'], Response::HTTP_UNAUTHORIZED);
        }

        $data = (array) json_decode($request->getContent(), true);
        // Selain SUCCESS diabaikan: di DOKU Checkout peserta masih bisa mencoba cara bayar lain.
        if (data_get($data, 'transaction.status') === 'SUCCESS') {
            $this->payments->markPaid((string) data_get($data, 'order.invoice_number'), data_get($data, 'order.amount'), data_get($data, 'channel.id'), data_get($data, 'transaction.date'));
        }

        return response()->json(['message' => 'OK']);
    }
}
