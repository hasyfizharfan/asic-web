<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyusun tanggal penting menjadi linimasa: status tiap tanggal, posisi hari ini, dan agenda yang sedang/akan berjalan.
 * Posisi dihitung dari tanggal mulai: 2,5 berarti di tengah antara agenda ke-3 dan ke-4 (indeks mulai dari 0).
 */
final class DateTimeline
{
    public const ZONE = 'Asia/Jakarta';

    /**
     * @param  Collection<int, object{tanggal_mulai: Carbon, tanggal_selesai: ?Carbon}>  $dates
     * @return array{items: list<array{date: object, state: string, fill: float, marker: ?float}>, focus: ?array{date: object, state: string, days: int}, today: Carbon}
     */
    public static function build(Collection $dates, ?Carbon $now = null): array
    {
        $today = ($now ?? Carbon::now(self::ZONE))->copy()->setTimezone(self::ZONE)->startOfDay();
        // Kolom tanggal adalah tanggal kalender; dibaca ulang di zona WIB agar tidak bergeser sehari.
        $day = fn ($value) => Carbon::parse($value->toDateString(), self::ZONE)->startOfDay();
        $rows = $dates->filter(fn ($d) => $d->tanggal_mulai)->sortBy(fn ($d) => $d->tanggal_mulai->toDateString())->values()
            ->map(fn ($d) => ['date' => $d, 'start' => $day($d->tanggal_mulai), 'end' => $day($d->tanggal_selesai ?? $d->tanggal_mulai)]);

        $position = -1.0;
        foreach ($rows as $i => $row) {
            if ($today->lt($row['start'])) {
                break;
            }
            $until = $rows[$i + 1]['start'] ?? $row['end']->copy()->addDay();
            $span = max(1, $row['start']->diffInDays($until));
            $position = $i + min(1, $row['start']->diffInDays($today) / $span);
        }

        $items = $rows->map(function (array $row, int $i) use ($today, $position): array {
            $fill = round(max(0, min(1, $position - $i)), 4);

            return [
                'date' => $row['date'],
                'state' => $today->gt($row['end']) ? 'past' : ($today->lt($row['start']) ? 'future' : 'current'),
                'fill' => $fill,
                // Penanda "hari ini" hanya di satu ruas; bila acara terakhir sudah lewat, tidak ada penanda.
                'marker' => $position >= $i && $position < $i + 1 ? $fill : null,
            ];
        })->all();

        // Agenda utama: yang sedang berjalan dan paling cepat berakhir; bila tidak ada, yang terdekat berikutnya.
        $current = $rows->filter(fn ($r) => $today->betweenIncluded($r['start'], $r['end']))->sortBy(fn ($r) => $r['end']->timestamp)->first();
        $next = $rows->first(fn ($r) => $today->lt($r['start']));
        $focus = match (true) {
            $current !== null => ['date' => $current['date'], 'state' => 'current', 'days' => (int) $today->diffInDays($current['end'])],
            $next !== null => ['date' => $next['date'], 'state' => 'future', 'days' => (int) $today->diffInDays($next['start'])],
            default => null,
        };

        return ['items' => $items, 'focus' => $focus, 'today' => $today];
    }
}
