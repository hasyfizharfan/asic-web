<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Penanda tangan selain peran panitia (mis. Dekan) untuk sertifikat: id_role kosong, nama dan jabatan diisi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('digital_signature', function (Blueprint $table) {
            $table->unsignedInteger('id_role')->nullable()->change();
            $table->string('nama', 150)->nullable()->after('id_role');
            $table->string('jabatan', 150)->nullable()->after('nama');
        });
    }

    public function down(): void
    {
        DB::table('digital_signature')->whereNull('id_role')->delete();
        Schema::table('digital_signature', function (Blueprint $table) {
            $table->dropColumn(['nama', 'jabatan']);
            $table->unsignedInteger('id_role')->nullable(false)->change();
        });
    }
};
