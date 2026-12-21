<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class AbstractSubmission extends Model
{
    use HasFactory;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'abstract_submission';

    /**
     * Primary key tabel.
     *
     * @var string
     */
    protected $primaryKey = 'id_abstract';

    /**
     * Tipe data primary key.
     *
     * @var string
     */
    protected $keyType = 'int';

    /**
     * Auto incrementing primary key.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Menggunakan kolom custom tanggal_submit.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Atribut yang dapat diisi massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_registration',
        'judul_abstrak',
        'scope',
        'metode_presentasi',
        'file_abstrak',
        'tanggal_submit',
        'status_abstrak',
        'kata_kunci',
        'batas_revisi',
    ];

    /**
     * Cast atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_submit' => 'datetime',
            'batas_revisi' => 'date',
        ];
    }

    /** Peserta boleh mengirim (ulang): belum diputuskan, atau diminta revisi dan batas waktunya belum lewat. */
    public function canBeReplaced(): bool
    {
        return $this->status_abstrak === 'Diajukan' || ($this->status_abstrak === 'Revisi' && ! $this->revisionExpired());
    }

    public function revisionExpired(): bool
    {
        return $this->status_abstrak === 'Revisi' && $this->batas_revisi !== null && $this->batas_revisi->copy()->endOfDay()->isPast();
    }

    /**
     * Batas revisi: akhir periode pendaftaran peserta ini. Bila sudah lewat (penilaian sering baru selesai setelah
     * gelombang ditutup), dipakai periode terdekat di event yang sama yang belum berakhir. Null = waktu sudah habis.
     */
    public function revisionDeadline(): ?Carbon
    {
        $period = $this->registration?->registrationPeriod;
        if ($period === null || $period->isOver()) {
            $period = RegistrationPeriod::nextOpen($this->registration?->id_event);
        }

        return $period === null ? null : Carbon::parse($period->tanggal_selesai)->startOfDay();
    }

    /** Tim Abstrak memutuskan abstrak baru, atau abstrak yang tidak direvisi sampai batas waktunya. */
    public function awaitsDecision(): bool
    {
        return $this->status_abstrak === 'Diajukan' || $this->revisionExpired();
    }

    /**
     * Relasi belongsTo ke Registration.
     *
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class, 'id_registration', 'id_registration');
    }

    /**
     * Relasi hasMany ke AbstractReview.
     *
     * @return HasMany<AbstractReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(AbstractReview::class, 'id_abstract', 'id_abstract');
    }

    /**
     * Relasi hasOne ke review terbaru.
     *
     * @return HasOne<AbstractReview, $this>
     */
    public function latestReview(): HasOne
    {
        return $this->hasOne(AbstractReview::class, 'id_abstract', 'id_abstract')->latestOfMany('id_review');
    }
}
