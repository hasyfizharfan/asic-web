<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Keputusan ketiga "Revisi" (permintaan panitia Des 2026) dengan batas waktu, dan kata kunci abstrak. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('abstract_submission', function (Blueprint $table): void {
            $table->enum('status_abstrak', ['Diajukan', 'Revisi', 'Diterima', 'Ditolak'])->default('Diajukan')->change();
        });
        Schema::table('abstract_review', function (Blueprint $table): void {
            $table->enum('hasil_review', ['Diterima', 'Revisi', 'Ditolak'])->change();
        });
        Schema::table('abstract_submission', function (Blueprint $table): void {
            $table->string('kata_kunci', 255)->nullable();
            $table->date('batas_revisi')->nullable();
        });
    }

    public function down(): void
    {
        DB::table('abstract_review')->where('hasil_review', 'Revisi')->delete();
        DB::table('abstract_submission')->where('status_abstrak', 'Revisi')->update(['status_abstrak' => 'Diajukan']);
        Schema::table('abstract_submission', function (Blueprint $table): void {
            $table->dropColumn(['kata_kunci', 'batas_revisi']);
        });
        Schema::table('abstract_submission', function (Blueprint $table): void {
            $table->enum('status_abstrak', ['Diajukan', 'Diterima', 'Ditolak'])->default('Diajukan')->change();
        });
        Schema::table('abstract_review', function (Blueprint $table): void {
            $table->enum('hasil_review', ['Diterima', 'Ditolak'])->change();
        });
    }
};
