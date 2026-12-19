<?php

namespace App\Support;

/**
 * Daftar negara baku (permintaan panitia, Des 2026): negara dipilih dari daftar, bukan diketik bebas,
 * karena nilainya menentukan mata uang tagihan (Currency) dan dipakai di dokumen.
 * Nilai yang disimpan = nama bahasa Inggris (mis. "Indonesia", "Malaysia").
 */
final class Countries
{
    /** @var array<string, string>|null */
    private static ?array $cache = null;

    /** @return array<string, string> kode ISO alpha-2 => nama */
    public static function all(): array
    {
        return self::$cache ??= require resource_path('data/countries.php');
    }

    /** @return list<string> */
    public static function names(): array
    {
        return array_values(self::all());
    }

    public static function isValid(?string $name): bool
    {
        return $name !== null && in_array($name, self::names(), true);
    }

    /** Kode ISO untuk nama negara (dipakai menyaring saran universitas). */
    public static function codeFor(?string $name): ?string
    {
        $code = array_search($name, self::all(), true);

        return $code === false ? null : $code;
    }
}
