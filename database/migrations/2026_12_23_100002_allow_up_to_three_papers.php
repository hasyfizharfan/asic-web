<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu peserta boleh mengirim sampai tiga abstrak (keputusan 22 Des 2026, K-20).
 * Abstrak ke-2 dan ke-3 menjadi registrasi sendiri yang menunjuk registrasi utama lewat id_parent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registration', function (Blueprint $table) {
            $table->unsignedInteger('id_parent')->nullable()->after('id_registration')->index();
        });
        Schema::table('invoice', function (Blueprint $table) {
            // Invoice abstrak tambahan: biaya registrasinya 50%.
            $table->boolean('abstrak_tambahan')->default(false)->after('total_tagihan');
            $table->string('catatan_revisi', 255)->nullable()->after('abstrak_tambahan');
        });
    }

    public function down(): void
    {
        Schema::table('invoice', fn (Blueprint $table) => $table->dropColumn(['abstrak_tambahan', 'catatan_revisi']));
        Schema::table('registration', function (Blueprint $table) {
            $table->dropIndex(['id_parent']);
            $table->dropColumn('id_parent');
        });
    }
};
