<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Tarif resmi ASIC 2027 membedakan presenter dan non-presenter. Tarif lama berlaku untuk semua jenis peserta. */
return new class extends Migration
{
    private const OLD = 'registration_fee_combination_currency_unique';

    private const NEW = 'registration_fee_combination_group_unique';

    private const COLUMNS = ['id_event', 'id_period', 'registration_type', 'attendance_mode', 'tujuan_publikasi', 'mata_uang'];

    public function up(): void
    {
        Schema::table('registration_fee', function (Blueprint $table): void {
            $table->string('jenis_peserta', 12)->default('Semua')->after('registration_type');
        });
        // Indeks lama tidak ada bila dulu ditemukan tarif ganda; indeks baru dibuat lebih dulu karena foreign key id_event memakainya.
        if ($this->hasIndex(self::OLD)) {
            Schema::table('registration_fee', fn (Blueprint $table) => $table->unique([...self::COLUMNS, 'jenis_peserta'], self::NEW));
            Schema::table('registration_fee', fn (Blueprint $table) => $table->dropUnique(self::OLD));
        }
    }

    public function down(): void
    {
        $duplicates = DB::table('registration_fee')->select(self::COLUMNS)->groupBy(self::COLUMNS)->havingRaw('count(*) > 1')->exists();
        if ($duplicates) {
            throw new RuntimeException('Hapus dulu tarif khusus Presenter/Listener sebelum membatalkan migrasi ini.');
        }
        if ($this->hasIndex(self::NEW)) {
            Schema::table('registration_fee', fn (Blueprint $table) => $table->unique(self::COLUMNS, self::OLD));
            Schema::table('registration_fee', fn (Blueprint $table) => $table->dropUnique(self::NEW));
        }
        Schema::table('registration_fee', fn (Blueprint $table) => $table->dropColumn('jenis_peserta'));
    }

    private function hasIndex(string $name): bool
    {
        return collect(Schema::getIndexes('registration_fee'))->contains(fn ($index) => $index['name'] === $name);
    }
};
