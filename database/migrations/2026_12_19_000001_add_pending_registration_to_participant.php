<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Daftar akun dan Registrasi Seminar digabung dalam satu formulir bertahap (Des 2026).
 * Pilihan seminar disimpan di sini sampai email diverifikasi, baru registrasinya dibuat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participant', function (Blueprint $table) {
            $table->json('pending_registration')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('participant', function (Blueprint $table) {
            $table->dropColumn('pending_registration');
        });
    }
};
