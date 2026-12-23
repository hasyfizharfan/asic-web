<?php

namespace App\Models;

use App\Support\DateRange;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    use HasFactory;

    protected $table = 'event';

    protected $primaryKey = 'id_event';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'nama_event',
        'tema',
        'deskripsi',
        'tanggal_mulai',
        'tanggal_selesai',
        'lokasi',
        'mode_kegiatan',
        'status_event',
        'sertifikat_rilis_pada',
    ];

    protected $casts = ['sertifikat_rilis_pada' => 'datetime'];

    protected static function booted(): void
    {
        // Baris event_photo terhapus lewat FK cascade; berkas fisiknya dihapus di sini agar tidak yatim.
        static::deleting(function (Event $event): void {
            foreach ($event->photos()->pluck('file_path') as $path) {
                Storage::disk('public')->delete($path);
            }
        });
    }

    /** Waktu sertifikat terbit serentak. Bila belum diatur: sehari setelah acara selesai, pukul 16.00 WIB. */
    public function certificateReleaseAt(): ?Carbon
    {
        $end = $this->tanggal_selesai ?? $this->tanggal_mulai;

        return $this->sertifikat_rilis_pada ?? ($end ? Carbon::parse($end)->addDay()->setTime(16, 0) : null);
    }

    public function certificatesReleased(): bool
    {
        return $this->certificateReleaseAt()?->lte(now()) ?? false;
    }

    /** "5 Agustus 2027, 16.00 WIB" sesuai bahasa halaman. */
    public function certificateReleaseLabel(): string
    {
        $at = $this->certificateReleaseAt();

        return $at ? DateRange::format($at).', '.$at->format(app()->getLocale() === 'id' ? 'H.i' : 'H:i').' WIB' : '-';
    }

    public function photos(): HasMany
    {
        return $this->hasMany(EventPhoto::class, 'id_event', 'id_event');
    }

    public function registrationPeriods(): HasMany
    {
        return $this->hasMany(RegistrationPeriod::class, 'id_event', 'id_event');
    }

    public function registrationFees(): HasMany
    {
        return $this->hasMany(RegistrationFee::class, 'id_event', 'id_event');
    }

    public function addOns(): HasMany
    {
        return $this->hasMany(AddOn::class, 'id_event', 'id_event');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'id_event', 'id_event');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(EventSession::class, 'id_event', 'id_event');
    }

    public function documentTemplates(): HasMany
    {
        return $this->hasMany(DocumentTemplate::class, 'id_event', 'id_event');
    }
}
