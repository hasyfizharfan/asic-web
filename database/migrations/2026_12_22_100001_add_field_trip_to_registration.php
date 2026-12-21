<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pilihan field trip peserta luring: true ikut, false tidak, null belum ditanya (daring atau registrasi lama). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registration', function (Blueprint $table) {
            $table->boolean('field_trip')->nullable()->after('publication_option');
        });
    }

    public function down(): void
    {
        Schema::table('registration', function (Blueprint $table) {
            $table->dropColumn('field_trip');
        });
    }
};
