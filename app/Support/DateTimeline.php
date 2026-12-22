<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Menyusun tanggal penting menjadi linimasa: status tiap ruas, posisi hari ini, dan agenda yang sedang/akan berjalan.
 * Tanggal berlabel "Kelompok: agenda" (mis. "Early Bird: Pengiriman abstrak") digabung dalam satu ruas.
 * Posisi dihitung dari tanggal mulai ruas: 2,5 berarti di tengah antara ruas ke-3 dan ke-4 (indeks mulai dari 0).
 */
final class DateTimeline
{
    public const ZONE = 'Asia/Jakarta';

    /** Kelompok kegiatan panitia sendiri: ada di linimasa, tetapi tidak ditonjolkan ke peserta. */
    private const INTERNAL = 'Persiapan';

    /** Kelompok perpanjangan masa abstrak: berstatus Draft sampai panitia mengumumkannya lewat Konten Website. */
    public const EXTENSION = 'Perpanjangan';

    public static function isExtension(object $date): bool
    {
        return self::group($date) === self::EXTENSION;
    }

    public static function isInternal(object $date): bool
    {
        return self::group($date) === self::INTERNAL;
    }

    /** Bagian sebelum tanda titik dua pada label Indonesia; null bila tidak dikelompokkan. */
    public static function group(object $date): ?string
    {
        $label = (string) ($date->label_id ?? '');

        return str_contains($label, ': ') ? trim(Str::before($label, ': ')) : null;
    }

    /** @return array{0: ?string, 1: string} [nama kelompok, nama agenda] sesuai bahasa halaman */
    public static function split(string $label): array
    {
        return str_contains($label, ': ') ? [trim(Str::before($label, ': ')), Str::ucfirst(trim(Str::after($label, ': ')))] : [null, $label];
    }

    /**
     * @param  Collection<int, object{tanggal_mulai: Carbon, tanggal_selesai: ?Carbon}>  $dates
     * @return array{items: list<array{dates: list<object>, state: string, fill: float, marker: ?float}>, focus: ?array{date: object, state: string, days: int}, today: Carbon}
     */
    public static function build(Collection $dates, ?Carbon $now = null): array
    {
        $today = ($now ?? Carbon::now(self::ZONE))->copy()->setTimezone(self::ZONE)->startOfDay();
        // Kolom tanggal adalah tanggal kalender; dibaca ulang di zona WIB agar tidak bergeser sehari.
        $day = fn ($value) => Carbon::parse($value->toDateString(), self::ZONE)->startOfDay();
        $rows = $dates->filter(fn ($d) => $d->tanggal_mulai)->values()
            ->map(fn ($d) => ['date' => $d, 'start' => $day($d->tanggal_mulai), 'end' => $day($d->tanggal_selesai ?? $d->tanggal_mulai)])
            ->sortBy(fn ($r) => $r['start']->timestamp)->values();
        $groups = $rows->groupBy(fn ($r, $i) => self::group($r['date']) ?? '#'.$i)->values()->map(fn (Collection $g) => [
            'dates' => $g->pluck('date')->all(),
            'start' => $g->sortBy(fn ($r) => $r['start']->timestamp)->first()['start'],
            'end' => $g->sortByDesc(fn ($r) => $r['end']->timestamp)->first()['end'],
        ]);

        $position = -1.0;
        foreach ($groups as $i => $group) {
            if ($today->lt($group['start'])) {
                break;
            }
            $until = $groups[$i + 1]['start'] ?? $group['end']->copy()->addDay();
            $span = max(1, $group['start']->diffInDays($until));
            $position = $i + min(1, $group['start']->diffInDays($today) / $span);
        }

        $items = $groups->map(function (array $group, int $i) use ($today, $position): array {
            $fill = round(max(0, min(1, $position - $i)), 4);

            return [
                'dates' => $group['dates'],
                'state' => $today->gt($group['end']) ? 'past' : ($today->lt($group['start']) ? 'future' : 'current'),
                'fill' => $fill,
                // Penanda "hari ini" hanya di satu ruas; bila acara terakhir sudah lewat, tidak ada penanda.
                'marker' => $position >= $i && $position < $i + 1 ? $fill : null,
            ];
        })->all();

        // Agenda utama: yang sedang berjalan dan paling cepat berakhir; bila tidak ada, yang terdekat berikutnya.
        $public = $rows->reject(fn ($r) => self::isInternal($r['date']));
        $current = $public->filter(fn ($r) => $today->betweenIncluded($r['start'], $r['end']))->sortBy(fn ($r) => $r['end']->timestamp)->first();
        $next = $public->first(fn ($r) => $today->lt($r['start']));
        $focus = match (true) {
            $current !== null => ['date' => $current['date'], 'state' => 'current', 'days' => (int) $today->diffInDays($current['end'])],
            $next !== null => ['date' => $next['date'], 'state' => 'future', 'days' => (int) $today->diffInDays($next['start'])],
            default => null,
        };

        return ['items' => $items, 'focus' => $focus, 'today' => $today];
    }
}
