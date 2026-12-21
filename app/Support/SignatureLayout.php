<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Letak tanda tangan dan stempel di LoA, surat penolakan, invoice, dan receipt (Admin > Desain dokumen).
 * Posisi dalam milimeter, dihitung dari ruang kosong antara tanggal dan nama penanda tangan,
 * jadi tetap pas walau isi surat lebih panjang atau lebih pendek.
 */
final class SignatureLayout
{
    public const DOCUMENTS = ['LOA', 'Penolakan', 'Invoice', 'Receipt'];

    public const ALIGNS = ['left', 'center', 'right'];

    /** Lebar isi halaman A4 dengan margin 2 cm dan lebar blok penanda tangan (mm). */
    public const CONTENT_WIDTH = 170;

    public const BLOCK_WIDTH = 80;

    private const KEY = 'signature_layouts';

    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        $stored = Schema::hasTable('app_setting') ? json_decode((string) DB::table('app_setting')->where('key', self::KEY)->value('value'), true) : null;

        return collect(self::DOCUMENTS)->mapWithKeys(fn (string $jenis) => [$jenis => self::clean(is_array($stored[$jenis] ?? null) ? $stored[$jenis] : [])])->all();
    }

    /** @param array<string, mixed> $layouts @return array<string, array<string, mixed>> */
    public static function save(array $layouts): array
    {
        $clean = array_replace(self::all(), array_map(fn ($l) => self::clean((array) $l), array_intersect_key($layouts, array_flip(self::DOCUMENTS))));
        DB::table('app_setting')->updateOrInsert(['key' => self::KEY], ['value' => json_encode($clean), 'updated_at' => now(), 'created_at' => now()]);

        return $clean;
    }

    /** @return array<string, mixed> */
    public static function clean(array $in): array
    {
        $num = fn ($v, float $min, float $max, float $default) => is_numeric($v) ? round(max($min, min($max, (float) $v)), 2) : $default;
        $item = fn (array $e, array $d) => [
            'x' => $num($e['x'] ?? null, -130, 130, $d[0]), 'y' => $num($e['y'] ?? null, -120, 80, $d[1]),
            'w' => $num($e['w'] ?? null, 5, 120, $d[2]), 'h' => $num($e['h'] ?? null, 5, 90, $d[3]),
            'opacity' => $num($e['opacity'] ?? null, 0.1, 1, $d[4]), 'visible' => (bool) ($e['visible'] ?? true),
        ];

        return [
            'signature' => $item((array) ($in['signature'] ?? []), [19.5, 0, 45, 24, 1]),
            'stamp' => $item((array) ($in['stamp'] ?? []), [0, 0, 25, 24, 0.85]),
            'gap' => $num($in['gap'] ?? null, 10, 45, 24),
            'align' => in_array($in['align'] ?? '', self::ALIGNS, true) ? $in['align'] : 'right',
            'stamp_on_top' => (bool) ($in['stamp_on_top'] ?? false),
        ];
    }

    /**
     * Data siap cetak: jarak blok dari kiri serta gambar yang sudah dipaskan ke kotaknya (tidak gepeng).
     *
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $signer  berisi data URI 'ttd' dan 'stempel'
     * @return array{left: float, gap: float, images: list<array{src: string, style: string}>}
     */
    public static function render(array $layout, array $signer): array
    {
        $images = [];
        foreach ($layout['stamp_on_top'] ? ['signature' => 'ttd', 'stamp' => 'stempel'] : ['stamp' => 'stempel', 'signature' => 'ttd'] as $key => $field) {
            $e = $layout[$key];
            if (! $e['visible'] || empty($signer[$field])) {
                continue;
            }
            $size = @getimagesizefromstring((string) base64_decode(Str::after($signer[$field], 'base64,'), true));
            $ratio = $size && $size[1] ? $size[0] / $size[1] : null;
            $w = $ratio ? min($e['w'], $e['h'] * $ratio) : $e['w'];
            $h = $ratio ? $w / $ratio : $e['h'];
            $images[] = ['src' => $signer[$field], 'style' => sprintf('left:%.2Fmm;top:%.2Fmm;width:%.2Fmm;height:%.2Fmm;opacity:%.2F;', $e['x'] + ($e['w'] - $w) / 2, $e['y'] + ($e['h'] - $h) / 2, $w, $h, $e['opacity'])];
        }

        return ['left' => ['left' => 0, 'center' => 45, 'right' => 90][$layout['align']], 'gap' => $layout['gap'], 'images' => $images];
    }
}
