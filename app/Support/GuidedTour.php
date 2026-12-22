<?php

namespace App\Support;

/**
 * Panduan interaktif portal (tombol ? di kanan atas, resources/js/tour.js). Isi langkah ada di lang/{id,en}/asic-tour.php.
 * Sasaran = nilai atribut data-tour di halaman; "menu:{rute}" = butir menu samping. Langkah yang sasarannya tidak ada dilewati di browser.
 */
class GuidedTour
{
    /**
     * @return array{page: list<array{target: string, title: string, body: string}>, overview: list<array{target: string, title: string, body: string}>, auto: bool}
     */
    public static function for(string $role, ?string $route): array
    {
        $steps = fn (array $rows) => array_map(fn (array $r) => ['target' => $r[0], 'title' => $r[1], 'body' => $r[2]], $rows);
        $closing = (array) trans('asic-tour.closing');

        return [
            'page' => $steps((array) (trans('asic-tour.pages')[(string) $route] ?? [])),
            'overview' => $steps([...(array) (trans('asic-tour.overview')[$role] ?? []), ...$closing]),
            'auto' => str_ends_with((string) $route, '.dashboard'),
        ];
    }
}
