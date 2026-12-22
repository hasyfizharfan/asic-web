<?php

use App\Support\NearbyPlaces;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Penginapan dan penukaran uang di sekitar lokasi acara; situs yang halaman informasinya sudah terpasang langsung terisi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nearby_place', function (Blueprint $table) {
            $table->increments('id_place');
            $table->unsignedInteger('id_event');
            $table->foreign('id_event')->references('id_event')->on('event')->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->string('nama', 150);
            $table->string('alamat', 255)->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('tautan', 500)->nullable();
            $table->decimal('jarak_km', 4, 1)->nullable();
            $table->string('catatan_id', 300)->nullable();
            $table->string('catatan_en', 300)->nullable();
            $table->string('harga_khusus_id', 300)->nullable();
            $table->string('harga_khusus_en', 300)->nullable();
            $table->enum('status', ['Draft', 'Dipublikasikan'])->default('Draft');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
            $table->index(['id_event', 'jenis', 'status']);
        });

        if (DB::table('app_setting')->where('key', 'info_content')->exists()) {
            DB::table('event')->where('status_event', 'Aktif')->pluck('id_event')->each(fn ($id) => NearbyPlaces::install((int) $id));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nearby_place');
    }
};
