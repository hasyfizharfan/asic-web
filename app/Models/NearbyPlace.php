<?php

namespace App\Models;

use App\Models\Concerns\HasBilingualFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Penginapan dan tempat penukaran uang di sekitar lokasi acara (halaman /accommodation, dikelola di menu Konten). */
class NearbyPlace extends Model
{
    use HasBilingualFields;

    public const HOTEL_UTAMA = 'Hotel utama';

    public const HOTEL_CADANGAN = 'Hotel cadangan';

    public const PENUKARAN_UANG = 'Penukaran uang';

    /** Urutan pilihan di formulir; yang pertama menjadi bawaan entri baru. */
    public const TYPES = [self::HOTEL_CADANGAN, self::PENUKARAN_UANG, self::HOTEL_UTAMA];

    /** harga_khusus: penawaran khusus peserta; tidak tampil selama kosong. */
    public const BILINGUAL = ['catatan', 'harga_khusus'];

    protected $table = 'nearby_place';

    protected $primaryKey = 'id_place';

    protected $fillable = [
        'id_event', 'jenis', 'nama', 'alamat', 'telepon', 'tautan', 'jarak_km',
        'catatan_id', 'catatan_en', 'harga_khusus_id', 'harga_khusus_en', 'status', 'urutan',
    ];

    protected function casts(): array
    {
        return ['jarak_km' => 'float', 'urutan' => 'integer'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'id_event', 'id_event');
    }

    /** Rute Google Maps dari lokasi acara ke tempat ini; untuk lokasi acaranya sendiri cukup petanya. */
    public function directionsUrl(?string $venue): string
    {
        $place = urlencode(collect([$this->nama, $this->alamat])->filter()->implode(', '));

        return $venue && $this->jenis !== self::HOTEL_UTAMA
            ? 'https://www.google.com/maps/dir/?api=1&origin='.urlencode($venue).'&destination='.$place
            : 'https://www.google.com/maps/search/?api=1&query='.$place;
    }

    public function distance(): ?string
    {
        return $this->jarak_km ? rtrim(rtrim(number_format($this->jarak_km, 1, app()->getLocale() === 'en' ? '.' : ',', ''), '0'), ',.') : null;
    }
}
