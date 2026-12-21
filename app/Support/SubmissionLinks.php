<?php

namespace App\Support;

use App\Models\Event;
use App\Services\PublicContent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tautan pengiriman makalah lengkap (di luar website ini), satu untuk prosiding dan satu untuk jurnal.
 * Diisi panitia di Konten Website; kosong = peserta melihat "tautan menyusul".
 */
final class SubmissionLinks
{
    public const OPTIONS = ['Prosiding', 'Jurnal'];

    private const KEY = 'submission_links';

    /** @return array{Prosiding: ?string, Jurnal: ?string} */
    public static function all(): array
    {
        $stored = Schema::hasTable('app_setting') ? json_decode((string) DB::table('app_setting')->where('key', self::KEY)->value('value'), true) : null;

        return ['Prosiding' => $stored['Prosiding'] ?? null, 'Jurnal' => $stored['Jurnal'] ?? null];
    }

    /** @param array<string, ?string> $links */
    public static function save(array $links): void
    {
        DB::table('app_setting')->updateOrInsert(['key' => self::KEY], [
            'value' => json_encode(array_intersect_key($links, array_flip(self::OPTIONS))), 'updated_at' => now(), 'created_at' => now(),
        ]);
    }

    /** Rentang pengiriman makalah dari Tanggal penting, mis. "4–11 Agustus 2027". */
    public static function window(?Event $event = null): ?string
    {
        $content = app(PublicContent::class);
        $date = $content->nextDate($event ?? $content->activeEvent(), 'Pengiriman makalah');

        return $date ? DateRange::format($date->tanggal_mulai, $date->tanggal_selesai) : null;
    }
}
