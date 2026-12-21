<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class RegistrationPeriod extends Model
{
    use HasFactory;

    protected $table = 'registration_period';

    protected $primaryKey = 'id_period';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'id_event',
        'nama_periode',
        'tanggal_mulai',
        'tanggal_selesai',
        'status_periode',
    ];

    /** Periode terdekat di suatu event yang belum berakhir (dipakai bila periode peserta sudah lewat). */
    public static function nextOpen(?int $idEvent): ?self
    {
        return static::query()->where('id_event', $idEvent)->whereDate('tanggal_selesai', '>=', today())->orderBy('tanggal_selesai')->first();
    }

    public function isOver(): bool
    {
        return Carbon::parse($this->tanggal_selesai)->endOfDay()->isPast();
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'id_event', 'id_event');
    }

    public function registrationFees(): HasMany
    {
        return $this->hasMany(RegistrationFee::class, 'id_period', 'id_period');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'id_period', 'id_period');
    }
}
