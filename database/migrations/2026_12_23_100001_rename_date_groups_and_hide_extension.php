<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Kelompok tanggal penting tanpa istilah gelombang; perpanjangan disembunyikan sampai panitia mengumumkannya. */
return new class extends Migration
{
    /** [id lama, id baru, en lama, en baru, status baru] */
    private const GROUPS = [
        ['Gelombang I (Waiver)', 'Early Bird', 'Wave I (Waiver)', 'Early Bird', 'Dipublikasikan'],
        ['Gelombang II (Extension)', 'Perpanjangan', 'Wave II (Extension)', 'Extension', 'Draft'],
        ['Gelombang III (Regular)', 'Regular', 'Wave III (Regular)', 'Regular', 'Dipublikasikan'],
    ];

    public function up(): void
    {
        foreach (self::GROUPS as [$idOld, $idNew, $enOld, $enNew, $status]) {
            $this->rename($idOld, $idNew, $enOld, $enNew, $status === 'Draft' ? 'Draft' : null);
        }
    }

    public function down(): void
    {
        foreach (self::GROUPS as [$idOld, $idNew, $enOld, $enNew, $status]) {
            $this->rename($idNew, $idOld, $enNew, $enOld, $status === 'Draft' ? 'Dipublikasikan' : null);
        }
    }

    private function rename(string $idFrom, string $idTo, string $enFrom, string $enTo, ?string $status): void
    {
        foreach (DB::table('important_date')->where('label_id', 'like', $idFrom.': %')->get() as $row) {
            DB::table('important_date')->where('id_date', $row->id_date)->update([
                'label_id' => $idTo.substr($row->label_id, strlen($idFrom)),
                'label_en' => str_starts_with((string) $row->label_en, $enFrom.': ') ? $enTo.substr($row->label_en, strlen($enFrom)) : $row->label_en,
            ] + ($status ? ['status' => $status] : []));
        }
    }
};
