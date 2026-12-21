<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Susunan sertifikat A4 mendatar (297 × 210 mm) yang diatur panitia di Admin > Desain sertifikat.
 * Semua posisi dalam milimeter, ukuran huruf dalam pt, sehingga layar dan PDF sama.
 * Teks memakai penanda seperti {name}; elemen yang salah satu penandanya kosong tidak dicetak
 * (mis. judul makalah untuk non-presenter).
 */
final class CertificateLayout
{
    public const WIDTH = 297;

    public const HEIGHT = 210;

    public const TOKENS = ['name', 'role', 'paper_title', 'event', 'conference', 'theme', 'dates', 'venue', 'city', 'issued_date', 'number', 'signer_name', 'signer_title'];

    public const FONTS = ['carlito', 'times'];

    public const FRAMES = ['none', 'line', 'double'];

    /** Gambar bawaan: tanda tangan dan stempel Ketua (menu Tanda tangan digital) serta logo. */
    public const SOURCES = ['signature', 'stamp', 'logo'];

    public const FOLDER = 'certificate-assets';

    private const KEY = 'certificate_layout';

    /** @return array<string, mixed> */
    public static function current(): array
    {
        $stored = Schema::hasTable('app_setting') ? json_decode((string) DB::table('app_setting')->where('key', self::KEY)->value('value'), true) : null;

        return is_array($stored) ? self::clean($stored) : self::default();
    }

    /** @param array<string, mixed> $layout */
    public static function save(array $layout): array
    {
        $clean = self::clean($layout);
        DB::table('app_setting')->updateOrInsert(['key' => self::KEY], ['value' => json_encode($clean, JSON_UNESCAPED_UNICODE), 'updated_at' => now(), 'created_at' => now()]);

        return $clean;
    }

    public static function reset(): array
    {
        DB::table('app_setting')->where('key', self::KEY)->delete();

        return self::default();
    }

    /** Hanya nilai yang dikenal dan masuk akal yang disimpan. */
    public static function clean(array $in): array
    {
        $num = fn ($v, float $min, float $max, float $default) => is_numeric($v) ? round(max($min, min($max, (float) $v)), 2) : $default;
        $color = fn ($v, string $default) => is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtoupper($v) : $default;
        $elements = [];
        foreach (array_slice(is_array($in['elements'] ?? null) ? $in['elements'] : [], 0, 60) as $e) {
            if (! is_array($e)) {
                continue;
            }
            $image = ($e['type'] ?? '') === 'image';
            $shape = ($e['type'] ?? '') === 'shape';
            $base = [
                'id' => preg_match('/^[a-z0-9-]{1,40}$/i', (string) ($e['id'] ?? '')) ? $e['id'] : Str::lower(Str::random(8)),
                'type' => $image ? 'image' : ($shape ? 'shape' : 'text'),
                'label' => mb_substr(strip_tags((string) ($e['label'] ?? '')), 0, 60),
                'x' => $num($e['x'] ?? null, -50, self::WIDTH, 0), 'y' => $num($e['y'] ?? null, -50, self::HEIGHT, 0),
                'w' => $num($e['w'] ?? null, $shape ? 0.3 : 5, self::WIDTH + 50, 60),
                'visible' => (bool) ($e['visible'] ?? true),
            ];
            if ($shape) {
                $elements[] = $base + [
                    'h' => $num($e['h'] ?? null, 0.3, self::HEIGHT + 50, 20), 'shape' => ($e['shape'] ?? '') === 'circle' ? 'circle' : 'rect',
                    'color' => $color($e['color'] ?? null, '#0A4527'), 'opacity' => $num($e['opacity'] ?? null, 0.1, 1, 1),
                ];
            } elseif ($image) {
                $source = (string) ($e['source'] ?? '');
                if (! in_array($source, self::SOURCES, true) && ! self::isAsset($source)) {
                    continue;
                }
                $elements[] = $base + ['h' => $num($e['h'] ?? null, 5, self::HEIGHT + 50, 30), 'source' => $source, 'opacity' => $num($e['opacity'] ?? null, 0.1, 1, 1)];
            } else {
                $elements[] = $base + [
                    'text' => mb_substr((string) ($e['text'] ?? ''), 0, 600), 'size' => $num($e['size'] ?? null, 6, 90, 14),
                    'align' => in_array($e['align'] ?? '', ['left', 'center', 'right'], true) ? $e['align'] : 'center',
                    'bold' => (bool) ($e['bold'] ?? false), 'italic' => (bool) ($e['italic'] ?? false), 'spacing' => $num($e['spacing'] ?? null, 0, 10, 0),
                    'color' => $color($e['color'] ?? null, '#17261D'), 'font' => in_array($e['font'] ?? '', self::FONTS, true) ? $e['font'] : 'carlito',
                ];
            }
        }
        $frame = is_array($in['frame'] ?? null) ? $in['frame'] : [];
        $background = (string) ($in['background'] ?? '');

        return [
            'paper' => $color($in['paper'] ?? null, '#FFFFFF'),
            'background' => self::isAsset($background) ? $background : null,
            'frame' => ['style' => in_array($frame['style'] ?? '', self::FRAMES, true) ? $frame['style'] : 'double', 'color' => $color($frame['color'] ?? null, '#0A4527'), 'inset' => $num($frame['inset'] ?? null, 0, 40, 8)],
            'elements' => $elements,
        ];
    }

    public static function isAsset(string $name): bool
    {
        return (bool) preg_match('/^[0-9a-f-]{36}\.(png|jpg)$/', $name);
    }

    /**
     * Nilai penanda dari konteks dokumen.
     *
     * @param  array<string, mixed>  $c
     * @return array<string, string>
     */
    public static function values(array $c): array
    {
        $signer = $c['signer'] ?? config('asic.signers.chair');

        return array_map(fn ($v) => trim((string) $v), [
            'name' => $c['name'] ?? '',
            'role' => __('asic-documents.certificate.roles.'.($c['participation_type'] ?? 'Listener'), [], 'en'),
            'paper_title' => ! empty($c['is_presenter']) ? ($c['abstract_title'] ?? '') : '',
            'event' => $c['event_name'] ?? '', 'conference' => $c['letterhead']['title'] ?? config('asic.letterhead.title'), 'theme' => $c['event_theme'] ?? '',
            'dates' => $c['event_dates'] ?? '', 'venue' => $c['event_location'] ?? '', 'city' => $c['city'] ?? config('asic.city', 'Padang'),
            'issued_date' => isset($c['tanggal']) ? Carbon::parse($c['tanggal'])->locale('en')->translatedFormat('j F Y') : '',
            'number' => $c['nomor'] ?? '', 'signer_name' => $signer['name'] ?? '', 'signer_title' => $signer['title'] ?? '',
        ]);
    }

    /** Teks jadi, atau null bila salah satu penandanya kosong. */
    public static function fill(string $text, array $values): ?string
    {
        $missing = false;
        $out = preg_replace_callback('/\{([a-z_]+)\}/', function (array $m) use ($values, &$missing): string {
            if (! array_key_exists($m[1], $values)) {
                return $m[0];
            }
            $missing = $missing || $values[$m[1]] === '';

            return $values[$m[1]];
        }, $text);

        return $missing ? null : $out;
    }

    /** Isi berkas gambar (biner) atau null. $signer berisi data URI dari DocumentRenderer. */
    public static function image(string $source, array $signer): ?string
    {
        if ($source === 'logo') {
            $path = public_path('images/asic/logo-asic-2027.png');

            return is_file($path) ? file_get_contents($path) : null;
        }
        if (in_array($source, ['signature', 'stamp'], true)) {
            $uri = $signer[$source === 'signature' ? 'ttd' : 'stempel'] ?? null;

            return $uri ? base64_decode(Str::after($uri, 'base64,'), true) ?: null : null;
        }
        $disk = Storage::disk('local');

        return self::isAsset($source) && $disk->exists(self::FOLDER.'/'.$source) ? $disk->get(self::FOLDER.'/'.$source) : null;
    }

    /** @return array<string, mixed> */
    public static function default(): array
    {
        $text = fn (string $id, string $label, string $text, float $y, float $size, array $o = []) => $o + [
            'id' => $id, 'type' => 'text', 'label' => $label, 'text' => $text, 'x' => 28.5, 'y' => $y, 'w' => 240, 'size' => $size, 'align' => 'center',
            'bold' => false, 'italic' => false, 'spacing' => 0, 'color' => '#17261D', 'font' => 'carlito', 'visible' => true,
        ];
        $l = fn (string $key) => __('asic-documents.certificate.pdf.'.$key, [], 'en');

        return self::clean([
            'background' => null,
            'frame' => ['style' => 'double', 'color' => '#0A4527', 'inset' => 8],
            'elements' => [
                ['id' => 'logo', 'type' => 'image', 'label' => 'Logo', 'source' => 'logo', 'x' => 131.5, 'y' => 15, 'w' => 34, 'h' => 29, 'visible' => true],
                $text('conference', 'Conference', '{conference}', 47, 13, ['bold' => true, 'color' => '#0A4527']),
                $text('title', 'Title', $l('title'), 54, 40, ['bold' => true, 'spacing' => 2, 'color' => '#0A4527']),
                $text('awarded', 'Opening line', $l('awarded'), 74, 14),
                $text('name', 'Name', '{name}', 81, 30, ['bold' => true]),
                $text('role', 'Role', $l('as').' {role}', 96, 15),
                $text('paper', 'Paper title', '“{paper_title}”', 105, 14, ['italic' => true]),
                $text('event', 'Event', $l('at').' {event}', 119, 15, ['bold' => true, 'color' => '#0A4527']),
                $text('theme', 'Theme', '{theme}', 127, 12, ['italic' => true]),
                $text('place', 'Date and venue', '{dates}, {venue}', 135, 13),
                ['id' => 'stamp', 'type' => 'image', 'label' => 'Stamp', 'source' => 'stamp', 'x' => 110, 'y' => 147, 'w' => 30, 'h' => 30, 'visible' => true],
                ['id' => 'signature', 'type' => 'image', 'label' => 'Signature', 'source' => 'signature', 'x' => 125.5, 'y' => 150, 'w' => 46, 'h' => 22, 'visible' => true],
                $text('signer', 'Signer name', '{signer_name}', 174, 13, ['bold' => true]),
                $text('signer-title', 'Signer title', '{signer_title}', 180, 12),
                $text('number', 'Number', $l('number').': {number}', 191, 10, ['x' => 16, 'w' => 110, 'align' => 'left', 'color' => '#4A5A50']),
            ],
        ]);
    }
}
