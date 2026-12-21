<?php

namespace App\Support;

use App\Models\DigitalSignature;
use App\Models\Role;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Susunan sertifikat (Admin > Desain dokumen > Sertifikat). Panitia mengunggah template yang sudah jadi,
 * lalu hanya menentukan letak isian peserta (nama, peran, judul, nomor, tanggal) serta tanda tangan dan stempel.
 * Tanpa template unggahan, desain bawaan dipakai; bagian tetapnya (locked) tidak bisa diubah.
 * Posisi dalam milimeter, huruf dalam pt. Sisi terpanjang lembar 297 mm, sisi lain mengikuti template.
 */
final class CertificateLayout
{
    public const LONG_SIDE = 297;

    /** Isian peserta yang boleh ditaruh di sertifikat. */
    public const FIELDS = ['name', 'role', 'paper_title', 'number', 'issued_date'];

    public const FONTS = ['carlito', 'times'];

    public const FOLDER = 'certificate-assets';

    /** Perbandingan lebar : tinggi template yang masih wajar. */
    public const RATIO = [0.4, 2.5];

    private const KEY = 'certificate_layout';

    private const VERSION = 2;

    /** @return array<string, mixed> */
    public static function current(): array
    {
        $stored = Schema::hasTable('app_setting') ? json_decode((string) DB::table('app_setting')->where('key', self::KEY)->value('value'), true) : null;

        return is_array($stored) && ($stored['version'] ?? 0) === self::VERSION ? self::clean($stored) : self::default();
    }

    /** @param array<string, mixed> $layout */
    public static function save(array $layout): array
    {
        $clean = self::clean($layout);
        DB::table('app_setting')->updateOrInsert(['key' => self::KEY], ['value' => json_encode($clean, JSON_UNESCAPED_UNICODE), 'updated_at' => now(), 'created_at' => now()]);
        // Template lama yang tidak dipakai lagi dibuang (yang baru sehari disimpan dulu untuk Urungkan).
        $disk = Storage::disk('local');
        foreach ($disk->files(self::FOLDER) as $file) {
            if (basename($file) !== $clean['template'] && $disk->lastModified($file) < now()->subDay()->timestamp) {
                $disk->delete($file);
            }
        }

        return $clean;
    }

    public static function reset(): array
    {
        DB::table('app_setting')->where('key', self::KEY)->delete();

        return self::default();
    }

    /** Hanya isian, tanda tangan, dan stempel yang dikenal yang disimpan; sisanya dibuang. */
    public static function clean(array $in): array
    {
        $num = fn ($v, float $min, float $max, float $default) => is_numeric($v) ? round(max($min, min($max, (float) $v)), 2) : $default;
        $template = is_string($in['template'] ?? null) && self::isAsset($in['template']) ? $in['template'] : null;
        $size = $template ? self::templateSize($template) : null;
        [$width, $height] = $size ?? [self::LONG_SIDE, 210];
        $template = $size ? $template : null;

        $sources = self::sources();
        $elements = [];
        foreach (array_slice(is_array($in['elements'] ?? null) ? $in['elements'] : [], 0, 80) as $e) {
            $id = is_array($e) ? (string) ($e['id'] ?? '') : '';
            $field = in_array($id, self::FIELDS, true);
            if (isset($elements[$id]) || ! empty($e['locked']) || (! $field && ! in_array($id, $sources, true))) {
                continue;
            }
            $base = [
                'id' => $id, 'type' => $field ? 'text' : 'image',
                'x' => $num($e['x'] ?? null, -50, $width, 0), 'y' => $num($e['y'] ?? null, -50, $height, 0),
                'w' => $num($e['w'] ?? null, 5, $width + 50, $field ? 200 : 45), 'visible' => (bool) ($e['visible'] ?? true),
            ];
            $elements[$id] = $base + ($field ? [
                'text' => $template ? '{'.$id.'}' : self::text($id), 'size' => $num($e['size'] ?? null, 6, 90, 14),
                'align' => in_array($e['align'] ?? '', ['left', 'center', 'right'], true) ? $e['align'] : 'center',
                'bold' => (bool) ($e['bold'] ?? false), 'italic' => (bool) ($e['italic'] ?? false), 'spacing' => 0,
                'color' => is_string($e['color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $e['color']) ? strtoupper($e['color']) : '#17261D',
                'font' => in_array($e['font'] ?? '', self::FONTS, true) ? $e['font'] : 'carlito',
            ] : ['h' => $num($e['h'] ?? null, 4, $height + 50, 24), 'source' => $id, 'opacity' => $num($e['opacity'] ?? null, 0.1, 1, 1)]);
        }

        return ['version' => self::VERSION, 'template' => $template, 'width' => $width, 'height' => $height, 'elements' => [...($template ? [] : self::builtIn()), ...array_values($elements)]];
    }

    public static function isAsset(string $name): bool
    {
        return (bool) preg_match('/^[0-9a-f-]{36}\.(png|jpg)$/', $name);
    }

    /** Ukuran lembar (mm) dari perbandingan gambar template. @return array{0: float, 1: float}|null */
    public static function templateSize(string $name): ?array
    {
        $disk = Storage::disk('local');
        $size = $disk->exists(self::FOLDER.'/'.$name) ? @getimagesizefromstring((string) $disk->get(self::FOLDER.'/'.$name)) : false;

        return $size && $size[1] ? self::sheet($size[0] / $size[1]) : null;
    }

    /** @return array{0: float, 1: float} */
    public static function sheet(float $ratio): array
    {
        return $ratio >= 1 ? [self::LONG_SIDE, round(self::LONG_SIDE / $ratio, 2)] : [round(self::LONG_SIDE * $ratio, 2), self::LONG_SIDE];
    }

    /**
     * Semua penanda tangan yang sudah diunggah di menu Tanda tangan digital.
     *
     * @return list<array{id: int, name: string, title: string, has_stamp: bool}>
     */
    public static function signers(): array
    {
        return DigitalSignature::with('role')->orderByRaw('id_role is null')->orderBy('id_signature')->get()
            ->map(fn (DigitalSignature $s) => ['id' => $s->id_signature, 'name' => $s->signer_name, 'title' => $s->signer_title, 'has_stamp' => (bool) $s->file_stempel, 'version' => (int) $s->tanggal_upload?->timestamp])->all();
    }

    /** Apakah tanda tangan atau stempel ini sedang dipakai di sertifikat. */
    public static function uses(int $signatureId): bool
    {
        return collect(self::current()['elements'])->contains(fn ($e) => $e['visible'] && in_array($e['id'], ["signature-$signatureId", "stamp-$signatureId"], true));
    }

    /**
     * Nilai isian dari konteks dokumen.
     *
     * @param  array<string, mixed>  $c
     * @return array<string, string>
     */
    public static function values(array $c): array
    {
        $signer = config('asic.signers.chair');

        return array_map(fn ($v) => trim((string) $v), [
            'name' => $c['name'] ?? '',
            'role' => __('asic-documents.certificate.roles.'.($c['participation_type'] ?? 'Listener'), [], 'en'),
            'paper_title' => ! empty($c['is_presenter']) ? ($c['abstract_title'] ?? '') : '',
            'number' => $c['nomor'] ?? '',
            'issued_date' => isset($c['tanggal']) ? Carbon::parse($c['tanggal'])->locale('en')->translatedFormat('j F Y') : '',
            // Hanya dipakai bagian tetap desain bawaan.
            'event' => $c['event_name'] ?? '', 'conference' => $c['letterhead']['title'] ?? config('asic.letterhead.title'), 'theme' => $c['event_theme'] ?? '',
            'dates' => $c['event_dates'] ?? '', 'venue' => $c['event_location'] ?? '', 'signer_name' => $signer['name'] ?? '', 'signer_title' => $signer['title'] ?? '',
        ]);
    }

    /** Teks jadi, atau null bila salah satu penandanya kosong. */
    public static function fill(string $text, array $values): ?string
    {
        $missing = false;
        $out = preg_replace_callback('/\{([a-z_]+)\}/', function (array $m) use ($values, &$missing): string {
            $missing = $missing || ($values[$m[1]] ?? '') === '';

            return $values[$m[1]] ?? '';
        }, $text);

        return $missing ? null : $out;
    }

    /** Ukuran huruf (pt) agar teks tetap satu baris; judul abstrak boleh lebih dari satu baris. */
    public static function fit(array $e, string $text): float
    {
        if (! empty($e['locked']) || $e['id'] === 'paper_title' || ! function_exists('imagettfbbox')) {
            return $e['size'];
        }
        $file = public_path('fonts/carlito/Carlito-'.(($e['bold'] ? 'Bold' : '').($e['italic'] ? 'Italic' : '') ?: 'Regular').'.ttf');
        $box = imagettfbbox(200, 0, $file, $text);
        // GD mengukur dalam piksel 96 dpi. Times sedikit lebih lebar daripada Carlito.
        $width = ($box[2] - $box[0]) * 25.4 / 96 * $e['size'] / 200 * ($e['font'] === 'times' ? 1.1 : 1);

        return $width > $e['w'] * 0.985 ? max(6, round($e['size'] * $e['w'] * 0.985 / $width, 1)) : $e['size'];
    }

    /** Isi gambar (biner) atau null: logo, template unggahan, signature-{id}, atau stamp-{id}. */
    public static function image(string $source): ?string
    {
        if ($source === 'logo') {
            $path = public_path('images/asic/logo-asic-2027.png');

            return is_file($path) ? file_get_contents($path) : null;
        }
        $disk = Storage::disk('local');
        if (preg_match('/^(signature|stamp)-(\d{1,9})$/', $source, $m)) {
            $path = DigitalSignature::find((int) $m[2])?->privateFilePath($m[1] === 'signature' ? 'file_ttd' : 'file_stempel');

            return $path ? $disk->get($path) : null;
        }

        return self::isAsset($source) && $disk->exists(self::FOLDER.'/'.$source) ? $disk->get(self::FOLDER.'/'.$source) : null;
    }

    /** Desain bawaan: dipakai sampai panitia mengunggah template. @return array<string, mixed> */
    public static function default(): array
    {
        $field = fn (string $id, float $y, float $size, array $o = []) => $o + ['id' => $id, 'x' => 28.5, 'y' => $y, 'w' => 240, 'size' => $size];
        $chair = DigitalSignature::whereHas('role', fn ($q) => $q->where('nama_role', Role::ROLE_ADMIN))->orderByDesc('tanggal_upload')->first();

        return self::clean(['elements' => [
            $field('name', 81, 30, ['bold' => true]),
            $field('role', 96, 15),
            $field('paper_title', 105, 14, ['italic' => true]),
            $field('number', 191, 10, ['x' => 16, 'w' => 110, 'align' => 'left', 'color' => '#4A5A50']),
            ...($chair ? [
                ['id' => 'stamp-'.$chair->id_signature, 'x' => 110, 'y' => 147, 'w' => 30, 'h' => 30],
                ['id' => 'signature-'.$chair->id_signature, 'x' => 125.5, 'y' => 150, 'w' => 46, 'h' => 22],
            ] : []),
        ]]);
    }

    /** Kalimat isian pada desain bawaan. Pada template unggahan hanya isinya yang dicetak. */
    private static function text(string $field): string
    {
        $l = fn (string $key) => __('asic-documents.certificate.pdf.'.$key, [], 'en');

        return ['role' => $l('as').' {role}', 'paper_title' => '“{paper_title}”', 'number' => $l('number').': {number}'][$field] ?? '{'.$field.'}';
    }

    /** Bagian tetap desain bawaan. @return list<array<string, mixed>> */
    private static function builtIn(): array
    {
        $l = fn (string $key) => __('asic-documents.certificate.pdf.'.$key, [], 'en');
        $text = fn (string $id, string $text, float $y, float $size, array $o = []) => $o + [
            'id' => $id, 'type' => 'text', 'locked' => true, 'text' => $text, 'x' => 28.5, 'y' => $y, 'w' => 240, 'size' => $size, 'align' => 'center',
            'bold' => false, 'italic' => false, 'spacing' => 0, 'color' => '#17261D', 'font' => 'carlito', 'visible' => true,
        ];
        $green = ['bold' => true, 'color' => '#0A4527'];

        return [
            ['id' => 'fixed-logo', 'type' => 'image', 'locked' => true, 'source' => 'logo', 'x' => 131.5, 'y' => 15, 'w' => 34, 'h' => 29, 'opacity' => 1, 'visible' => true],
            $text('fixed-conference', '{conference}', 47, 13, $green),
            $text('fixed-title', $l('title'), 54, 40, $green + ['spacing' => 2]),
            $text('fixed-awarded', $l('awarded'), 74, 14),
            $text('fixed-event', $l('at').' {event}', 119, 15, $green),
            $text('fixed-theme', '{theme}', 127, 12, ['italic' => true]),
            $text('fixed-place', '{dates}, {venue}', 135, 13),
            $text('fixed-signer', '{signer_name}', 174, 13, ['bold' => true]),
            $text('fixed-signer-title', '{signer_title}', 180, 12),
        ];
    }

    /** @return list<string> */
    private static function sources(): array
    {
        return DigitalSignature::get(['id_signature', 'file_stempel'])
            ->flatMap(fn (DigitalSignature $s) => array_filter(["signature-{$s->id_signature}", $s->file_stempel ? "stamp-{$s->id_signature}" : null]))->all();
    }
}
