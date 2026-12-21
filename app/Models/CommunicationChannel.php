<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunicationChannel extends Model
{
    use HasFactory;

    protected $table = 'communication_channel';

    protected $primaryKey = 'id_channel';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = ['id_event', 'nama_kanal', 'jenis_kanal', 'url', 'akses', 'status'];

    public const TYPES = ['WhatsApp', 'Google Group', 'Telegram', 'Lainnya'];

    /** Publik = tampil untuk semua pengunjung; Peserta = hanya peserta resmi (abstrak diterima dan pembayaran terverifikasi). */
    public const PUBLIK = 'Publik';

    public const PESERTA = 'Peserta';

    public const ACCESS = [self::PUBLIK, self::PESERTA];

    /** Grup untuk satu registrasi: null bila belum menjadi peserta resmi atau grupnya belum diisi panitia. */
    public static function groupFor(?Registration $registration): ?self
    {
        return $registration?->isConfirmed()
            ? self::query()->where('id_event', $registration->id_event)->where('status', 'Aktif')->orderByRaw("akses = 'Peserta' desc")->orderBy('id_channel')->first()
            : null;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'id_event', 'id_event');
    }
}
