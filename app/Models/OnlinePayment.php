<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class OnlinePayment extends Model
{
    public const WAITING = 'Menunggu';

    public const PAID = 'Lunas';

    /** Uang diterima, tetapi invoice tidak bisa dilunasi otomatis (mis. nominal berubah atau sudah lunas). */
    public const REVIEW = 'Perlu Ditinjau';

    public const EXPIRED = 'Kedaluwarsa';

    protected $table = 'online_payment';

    protected $primaryKey = 'id_online_payment';

    public $timestamps = false;

    protected $fillable = ['id_invoice', 'nomor_order', 'jumlah_idr', 'dibayar_idr', 'total_tagihan', 'mata_uang', 'status', 'mode_uji',
        'url_bayar', 'kanal', 'catatan', 'dibuat_pada', 'berlaku_sampai', 'dibayar_pada'];

    protected $hidden = ['url_bayar'];

    protected $appends = ['kanal_label'];

    protected function casts(): array
    {
        return ['jumlah_idr' => 'integer', 'dibayar_idr' => 'integer', 'total_tagihan' => 'decimal:2', 'mode_uji' => 'boolean',
            'dibuat_pada' => 'datetime', 'berlaku_sampai' => 'datetime', 'dibayar_pada' => 'datetime'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'id_invoice', 'id_invoice');
    }

    /** VIRTUAL_ACCOUNT_BANK_MANDIRI → "Virtual account Mandiri". */
    public function getKanalLabelAttribute(): ?string
    {
        $channel = (string) $this->kanal;

        return match (true) {
            $channel === '' => null,
            $channel === 'QRIS' => 'QRIS',
            $channel === 'CREDIT_CARD' => __('asic-common.online_payment.card'),
            $channel === 'VIRTUAL_ACCOUNT_BANK_SYARIAH_MANDIRI' => 'Virtual account BSI',
            str_starts_with($channel, 'VIRTUAL_ACCOUNT_') => 'Virtual account '.$this->bank(Str::after($channel, 'VIRTUAL_ACCOUNT_')),
            default => Str::headline(strtolower($channel)),
        };
    }

    private function bank(string $code): string
    {
        $name = Str::after($code, 'BANK_');

        return strlen($name) <= 4 ? $name : Str::title($name);
    }
}
