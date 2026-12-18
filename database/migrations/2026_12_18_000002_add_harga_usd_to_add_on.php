<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permintaan panitia (Des 2026): pilihan ikut field trip saat Registrasi Seminar.
 * Field trip memakai tabel add_on; tarifnya diisi panitia (IDR untuk peserta Indonesia, USD untuk peserta luar negeri).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('add_on', function (Blueprint $table) {
            $table->decimal('harga_usd', 12, 2)->nullable()->after('harga');
        });
    }

    public function down(): void
    {
        Schema::table('add_on', function (Blueprint $table) {
            $table->dropColumn('harga_usd');
        });
    }
};
