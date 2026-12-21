<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Akses kanal: 'Publik' (semua pengunjung) atau 'Peserta' (hanya peserta yang sudah resmi). Kanal lama tetap publik. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communication_channel', function (Blueprint $table) {
            $table->string('akses', 20)->default('Peserta')->after('url');
        });
        DB::table('communication_channel')->update(['akses' => 'Publik']);
    }

    public function down(): void
    {
        Schema::table('communication_channel', function (Blueprint $table) {
            $table->dropColumn('akses');
        });
    }
};
