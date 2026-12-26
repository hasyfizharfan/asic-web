<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\OnlinePayment;
use App\Models\Role;
use App\Models\UserAccount;
use App\Support\MailGuard;
use App\Support\PaymentSettings;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/** Pembayaran online: membuat halaman bayar, lalu melunasi invoice begitu DOKU memastikan uangnya diterima. */
class OnlinePayments
{
    /** Lama berlaku halaman bayar; tidak pernah melewati jatuh tempo invoice. */
    private const VALID_MINUTES = 1440;

    public function __construct(private Doku $doku, private InvoiceSettlement $settlement, private StaffNotifier $staff) {}

    /**
     * DOKU menagih dalam rupiah. Invoice USD hanya bisa dibayar online bila Bendahara sudah mengisi kurs.
     *
     * @return array{amount: int, rate: float|null}|null
     */
    public function quote(?Invoice $invoice): ?array
    {
        $total = (float) $invoice?->total_tagihan;
        $rate = ($invoice?->mata_uang ?? 'IDR') === 'IDR' ? null : (float) PaymentSettings::current()['usd_idr_rate'];
        $amount = (int) ceil(round($total * ($rate ?? 1), 2));

        return $total > 0 && $amount > 0 ? ['amount' => $amount, 'rate' => $rate] : null;
    }

    /**
     * Alamat halaman bayar. Halaman yang masih berlaku dipakai lagi supaya peserta tidak membayar dua kali,
     * kecuali pembayarannya sudah ditolak: DOKU menutup halaman itu, jadi peserta diberi halaman baru.
     */
    public function start(Invoice $invoice, UserAccount $user, string $returnUrl): string
    {
        return Cache::lock('online-payment:'.$invoice->id_invoice, 40)->block(25, function () use ($invoice, $user, $returnUrl): string {
            $quote = $this->quote($invoice);
            $open = OnlinePayment::where('id_invoice', $invoice->id_invoice)->where('status', OnlinePayment::WAITING)
                ->where('mode_uji', $this->doku->sandbox())->where('jumlah_idr', $quote['amount'])->where('total_tagihan', $invoice->total_tagihan)
                ->whereNotNull('url_bayar')->where('berlaku_sampai', '>', now()->addMinutes(5))->latest('id_online_payment')->first();
            if ($open) {
                $failed = $this->checkQuietly($open);
                if ($open->fresh()->status !== OnlinePayment::WAITING) {
                    return $returnUrl;
                }
                if (! $failed) {
                    return $open->url_bayar;
                }
            }

            $due = OverdueInvoiceProcessor::dueDate($invoice);
            $minutes = max(10, min(self::VALID_MINUTES, $due ? (int) now()->diffInMinutes($due, false) : self::VALID_MINUTES));
            $order = OnlinePayment::create([
                'id_invoice' => $invoice->id_invoice, 'nomor_order' => 'ASIC'.$invoice->id_invoice.'T'.now()->format('ymdHis').Str::upper(Str::random(4)),
                'jumlah_idr' => $quote['amount'], 'total_tagihan' => $invoice->total_tagihan, 'mata_uang' => $invoice->mata_uang ?? 'IDR',
                'status' => OnlinePayment::WAITING, 'mode_uji' => $this->doku->sandbox(), 'dibuat_pada' => now(), 'berlaku_sampai' => now()->addMinutes($minutes),
            ]);

            $body = [
                'order' => ['amount' => $order->jumlah_idr, 'invoice_number' => $order->nomor_order, 'currency' => 'IDR', 'callback_url' => $returnUrl,
                    'callback_url_result' => $returnUrl, 'language' => app()->getLocale() === 'id' ? 'ID' : 'EN', 'auto_redirect' => true],
                'payment' => ['payment_due_date' => $minutes],
                'customer' => ['name' => $this->customerName($invoice), 'email' => $user->email],
            ];
            $notifyUrl = route('api.payments.doku.notification');
            if (str_starts_with($notifyUrl, 'https://')) {
                $body['additional_info'] = ['override_notification_url' => $notifyUrl];
            }
            try {
                $order->update(['url_bayar' => $this->doku->createCheckout($body)]);
            } catch (Throwable $e) {
                $order->delete();
                throw $e;
            }

            return $order->url_bayar;
        });
    }

    /**
     * Uang sudah diterima DOKU. Aman dipanggil berulang untuk pesanan yang sama.
     *
     * @return 'paid'|'review'|'duplicate'|'unknown'
     */
    public function markPaid(string $orderNumber, mixed $amount, ?string $channel, ?string $paidAt): string
    {
        $registration = null;
        $order = null;
        $result = DB::transaction(function () use ($orderNumber, $amount, $channel, $paidAt, &$registration, &$order): string {
            $order = OnlinePayment::where('nomor_order', $orderNumber)->where('mode_uji', $this->doku->sandbox())->lockForUpdate()->first();
            if (! $order) {
                return 'unknown';
            }
            if (in_array($order->status, [OnlinePayment::PAID, OnlinePayment::REVIEW], true)) {
                return 'duplicate';
            }
            $invoice = Invoice::with('registration')->lockForUpdate()->findOrFail($order->id_invoice);
            $time = $paidAt ? Carbon::parse($paidAt)->setTimezone(config('app.timezone')) : now();
            $problem = match (true) {
                ! is_numeric($amount) || (int) round((float) $amount) !== $order->jumlah_idr => 'amount',
                $invoice->status_pembayaran === 'Terverifikasi' => 'already_paid',
                $invoice->registration?->registration_status === 'Dibatalkan' => 'cancelled',
                (float) $invoice->total_tagihan !== (float) $order->total_tagihan || ($invoice->mata_uang ?? 'IDR') !== $order->mata_uang => 'invoice_changed',
                default => null,
            };
            $order->update(['status' => $problem ? OnlinePayment::REVIEW : OnlinePayment::PAID, 'catatan' => $problem, 'dibayar_idr' => is_numeric($amount) ? (int) round((float) $amount) : null, 'kanal' => Str::limit((string) $channel, 60, ''), 'dibayar_pada' => $time]);
            if ($problem) {
                return 'review';
            }
            $this->settlement->settle($invoice, $time);
            $registration = $invoice->registration;

            return 'paid';
        });

        Log::info('payment.online', ['order' => $orderNumber, 'result' => $result, 'note' => $order?->catatan]);
        if ($result === 'paid') {
            $this->settlement->notifyPaid($registration, 'online_payment:'.$order->id_online_payment);
        } elseif ($result === 'review') {
            $this->staff->notifyRole(Role::ROLE_BENDAHARA, 'online_payment_review', StaffNotifier::url('portal.treasurer.payments.show', ['id' => $order->id_invoice]),
                ['number' => $order->invoice?->nomor_invoice], 'online_payment:'.$order->id_online_payment);
        }

        return $result;
    }

    /**
     * Tanya DOKU langsung; dipakai saat peserta kembali dari halaman bayar dan bila pemberitahuan DOKU tidak sampai.
     *
     * @return bool true bila percobaan terakhir ditolak; peserta bisa mencoba lagi lewat halaman bayar baru
     */
    public function check(OnlinePayment $order): bool
    {
        if ($order->status !== OnlinePayment::WAITING || $order->mode_uji !== $this->doku->sandbox()) {
            return false;
        }
        $data = $this->doku->status($order->nomor_order);
        if (data_get($data, 'transaction.status') === 'SUCCESS' && data_get($data, 'order.invoice_number') === $order->nomor_order) {
            $this->markPaid($order->nomor_order, data_get($data, 'order.amount'), data_get($data, 'channel.id'), data_get($data, 'transaction.date'));
        } elseif ($order->berlaku_sampai->copy()->addHours(2)->isPast()) {
            OnlinePayment::whereKey($order->getKey())->where('status', OnlinePayment::WAITING)->update(['status' => OnlinePayment::EXPIRED]);
        }

        return data_get($data, 'transaction.status') === 'FAILED';
    }

    /** Sama seperti check(), tetapi gangguan di DOKU hanya dicatat. */
    public function checkQuietly(OnlinePayment $order): bool
    {
        try {
            return $this->check($order);
        } catch (Throwable $e) {
            Log::warning('payment.online_check_failed', ['order' => $order->nomor_order, 'error' => $e->getMessage()]);

            return false;
        }
    }

    public function checkOpen(): int
    {
        if (! $this->doku->configured()) {
            return 0;
        }
        $orders = OnlinePayment::where('status', OnlinePayment::WAITING)->where('mode_uji', $this->doku->sandbox())
            ->where('dibuat_pada', '<', now()->subMinute())->orderBy('id_online_payment')->limit(100)->get();
        foreach ($orders as $order) {
            $this->checkQuietly($order);
        }

        return $orders->count();
    }

    /** DOKU hanya menerima huruf; nama asli tetap dipakai di receipt. */
    private function customerName(Invoice $invoice): string
    {
        $name = MailGuard::plainName((string) $invoice->registration?->participant?->full_name);
        $name = trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^A-Za-z ]+/', ' ', Str::ascii($name))));

        return Str::limit($name, 60, '') ?: 'ASIC Participant';
    }
}
