<?php

namespace App\Models;

use App\Support\Currency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AddOn extends Model
{
    use HasFactory;

    protected $table = 'add_on';

    protected $primaryKey = 'id_add_on';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'id_event',
        'nama_add_on',
        'deskripsi',
        'harga',
        'harga_usd',
        'status',
    ];

    /** Dipakai formulir: field trip ditampilkan sendiri (bergambar) dan hanya untuk peserta luring. */
    protected $appends = ['is_field_trip'];

    public function getIsFieldTripAttribute(): bool
    {
        return preg_match('/field[\s-]?trip|kunjungan lapangan|ekskursi/i', (string) $this->nama_add_on) === 1;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'id_event', 'id_event');
    }

    public function registrationAddOns(): HasMany
    {
        return $this->hasMany(RegistrationAddOn::class, 'id_add_on', 'id_add_on');
    }

    /**
     * Harga per unit untuk mata uang peserta; null bila panitia belum mengisi tarif untuk mata uang itu.
     */
    public function priceFor(string $currency): ?float
    {
        $price = $currency === Currency::USD ? $this->harga_usd : $this->harga;

        return $price !== null && (float) $price > 0 ? (float) $price : null;
    }
}
