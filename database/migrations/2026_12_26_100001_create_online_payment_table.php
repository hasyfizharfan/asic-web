<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pembayaran lewat payment gateway. Satu baris = satu halaman bayar yang dibuat untuk satu invoice. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_payment', function (Blueprint $table) {
            $table->increments('id_online_payment');
            $table->unsignedInteger('id_invoice');
            $table->string('nomor_order', 30)->unique();
            $table->unsignedBigInteger('jumlah_idr');
            $table->unsignedBigInteger('dibayar_idr')->nullable();
            // Total invoice saat halaman bayar dibuat: bila invoice berubah sebelum dibayar, Bendahara yang memutuskan.
            $table->decimal('total_tagihan', 12, 2);
            $table->string('mata_uang', 3);
            $table->string('status', 20)->default('Menunggu')->index();
            $table->boolean('mode_uji')->default(true);
            $table->text('url_bayar')->nullable();
            $table->string('kanal', 60)->nullable();
            $table->string('catatan', 40)->nullable();
            $table->dateTime('dibuat_pada');
            $table->dateTime('berlaku_sampai');
            $table->dateTime('dibayar_pada')->nullable();

            $table->foreign('id_invoice')->references('id_invoice')->on('invoice')->onUpdate('cascade')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_payment');
    }
};
