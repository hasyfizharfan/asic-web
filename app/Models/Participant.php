<?php

namespace App\Models;

use App\Support\PersonName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Participant extends Model
{
    use HasFactory;

    /**
     * Nama tabel di database.
     *
     * @var string
     */
    protected $table = 'participant';

    /**
     * Primary key tabel.
     *
     * @var string
     */
    protected $primaryKey = 'id_participant';

    /**
     * Tipe primary key (INT Auto Increment).
     *
     * @var string
     */
    protected $keyType = 'int';

    /**
     * Indikasi primary key bersifat auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Tabel participant tidak memiliki created_at dan updated_at.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Atribut yang dapat diisi (mass assignable).
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'prefix',
        'first_name',
        'last_name',
        'suffix',
        'passport_no',
        'job_title',
        'phone',
        'institution',
        'address',
        'city',
        'country',
        'postcode',
    ];

    /** Pilihan seminar yang menunggu verifikasi email (SeminarRegistrar); bukan data untuk ditampilkan. */
    protected $hidden = ['pending_registration'];

    protected $casts = ['pending_registration' => 'array'];

    /**
     * Atribut tambahan yang otomatis disertakan dalam serialisasi JSON/Array.
     *
     * @var list<string>
     */
    protected $appends = [
        'full_name',
    ];

    /**
     * Relasi belongsTo ke UserAccount (1 Participant dimiliki oleh 1 UserAccount).
     *
     * @return BelongsTo<UserAccount, $this>
     */
    public function userAccount(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'id_user', 'id_user');
    }

    /**
     * Relasi hasMany ke Registration (1 Participant dapat memiliki riwayat pendaftaran).
     *
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'id_participant', 'id_participant');
    }

    /**
     * Nama lengkap beserta gelar depan dan belakang, dipakai di semua dokumen.
     */
    public function getFullNameAttribute(): string
    {
        return PersonName::format($this->prefix, $this->first_name, $this->last_name, $this->suffix);
    }
}
