<?php

namespace App\Support;

/**
 * Label rincian biaya pada invoice/receipt. Permintaan panitia (Des 2026): semua dokumen berbahasa Inggris.
 * english() juga menerjemahkan label lama berbahasa Indonesia yang sudah tersimpan di invoice_detail.
 */
class FeeLabel
{
    public const DISCOUNT = 'Discount';

    public const EXTRA_ABSTRACT = 'Additional abstract: 50% off the registration fee';

    private const MODES = ['Daring' => 'Online', 'Luring' => 'Onsite'];

    private const PUBLICATIONS = ['Prosiding' => 'Proceedings', 'Jurnal' => 'Journal', 'Tidak' => 'None'];

    public static function registration(?string $type, ?string $mode): string
    {
        return 'Registration Fee – '.($type ?: '-').' ('.(self::MODES[$mode] ?? $mode ?: '-').')';
    }

    public static function publication(?string $option): string
    {
        return 'Publication: '.(self::PUBLICATIONS[$option] ?? $option ?: 'None');
    }

    public static function addOn(?string $name): string
    {
        return 'Add-on: '.($name ?: 'Additional service');
    }

    public static function english(?string $label): string
    {
        $label = (string) $label;
        if (preg_match('/^Biaya Registrasi (\S+) \((Daring|Luring)\)$/u', $label, $m)) {
            return self::registration($m[1], $m[2]);
        }
        if (preg_match('/^Publikasi: (.+)$/u', $label, $m)) {
            return self::publication($m[1]);
        }
        if ($label === 'Potongan Harga') {
            return self::DISCOUNT;
        }
        if ($label === 'Add-on: Layanan tambahan') {
            return self::addOn(null);
        }

        return $label;
    }
}
