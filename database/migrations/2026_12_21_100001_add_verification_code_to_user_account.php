<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kode verifikasi email 6 angka: disimpan sebagai HMAC, berlaku singkat, dan percobaannya dibatasi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_account', function (Blueprint $table): void {
            $table->string('verification_code', 64)->nullable()->after('email_verified_at');
            $table->timestamp('verification_code_expires_at')->nullable()->after('verification_code');
            $table->unsignedTinyInteger('verification_code_attempts')->default(0)->after('verification_code_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('user_account', function (Blueprint $table): void {
            $table->dropColumn(['verification_code', 'verification_code_expires_at', 'verification_code_attempts']);
        });
    }
};
