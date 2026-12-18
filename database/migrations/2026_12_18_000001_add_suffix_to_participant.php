<?php

use App\Support\PersonName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permintaan panitia (Des 2026): nama lengkap beserta gelar dipakai di semua dokumen.
 * Tambah kolom gelar belakang (suffix), perlebar gelar depan, dan pindahkan gelar belakang
 * yang dulu ikut tersimpan di last_name ("Wulandari, M.Si.") ke kolom suffix.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participant', function (Blueprint $table) {
            $table->string('prefix', 50)->nullable()->change();
            $table->string('last_name', 100)->nullable()->change();
            $table->string('suffix', 100)->nullable()->after('last_name');
        });

        DB::table('participant')->select(['id_participant', 'first_name', 'last_name'])
            ->whereNotNull('last_name')->orderBy('id_participant')
            ->each(function ($row) {
                $parts = PersonName::split(trim($row->first_name.' '.$row->last_name));
                if ($parts['suffix'] === null || $parts['given'] === '') {
                    return;
                }
                $given = PersonName::splitGiven($parts['given']);
                DB::table('participant')->where('id_participant', $row->id_participant)->update([
                    'first_name' => mb_substr($given['first_name'], 0, 50),
                    'last_name' => $given['last_name'] !== null ? mb_substr($given['last_name'], 0, 100) : null,
                    'suffix' => mb_substr($parts['suffix'], 0, 100),
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('participant', function (Blueprint $table) {
            $table->dropColumn('suffix');
        });
    }
};
