<?php

namespace App\Support;

/**
 * Memisahkan nama lengkap yang diketik dalam satu kolom menjadi gelar depan, nama, dan gelar belakang.
 * Permintaan panitia (Des 2026): peserta tetap mengetik di satu kolom, sistem memisahkan lalu peserta mengonfirmasi.
 * Aturan yang sama dipakai di browser (resources/js/asic.js, asicSplitName) lewat rules().
 *
 * Contoh: "Prof. Dr. Ir. Ahmad Fauzi, S.P., M.Si." → prefix "Prof. Dr. Ir.", given "Ahmad Fauzi", suffix "S.P., M.Si."
 */
class PersonName
{
    /** Gelar/sapaan di depan nama (dibandingkan tanpa titik, huruf besar-kecil diabaikan). */
    public const PREFIXES = [
        'prof', 'professor', 'dr', 'ir', 'drs', 'dra', 'drh', 'drg', 'hj', 'h', 'kh', 'ust', 'ustadz',
        'mr', 'mrs', 'ms', 'miss', 'mx', 'assoc', 'asst', 'assist', 'associate', 'assistant', 'adj', 'em', 'emeritus',
        'eng', 'apt', 'ns',
    ];

    /** Gelar sesudah nama yang sering ditulis tanpa koma (dibandingkan tanpa titik). */
    public const SUFFIXES = [
        'phd', 'dphil', 'msc', 'ms', 'ma', 'mba', 'mph', 'meng', 'mphil', 'bsc', 'ba', 'beng', 'md', 'dvm', 'dsc',
        'sp', 'si', 'st', 'se', 'sh', 'skom', 'spd', 'spt', 'ssi', 'ssos', 'sked', 'stp', 'sfarm', 'shut', 'spi',
        'msi', 'mt', 'mkom', 'mm', 'mp', 'mpd', 'mh', 'msc', 'mkes', 'mag', 'meng', 'mkn',
        'jr', 'sr', 'ii', 'iii', 'iv', 'ipm', 'ipu', 'asean eng', 'cpa', 'pe',
    ];

    /** @return array{prefixes: list<string>, suffixes: list<string>} */
    public static function rules(): array
    {
        return ['prefixes' => self::PREFIXES, 'suffixes' => array_values(array_unique(self::SUFFIXES))];
    }

    /**
     * @return array{prefix: ?string, given: string, suffix: ?string}
     */
    public static function split(?string $full): array
    {
        $full = trim(preg_replace('/\s+/u', ' ', (string) $full));
        $suffixParts = [];

        // 1. Semua yang ada sesudah koma pertama dianggap gelar belakang ("Nama, S.P., M.Si.").
        if (str_contains($full, ',')) {
            [$full, $rest] = array_map('trim', explode(',', $full, 2));
            $suffixParts[] = $rest;
        }

        $words = $full === '' ? [] : explode(' ', $full);

        // 2. Gelar depan: kata-kata awal yang dikenal ("Prof.", "Dr.", "Ir.", "Assoc. Prof.").
        $prefix = [];
        while (count($words) > 1 && self::isPrefix($words[0])) {
            $prefix[] = array_shift($words);
        }

        // 3. Gelar belakang tanpa koma ("Ahmad Fauzi S.P M.Si", "John Smith PhD").
        $tail = [];
        while (count($words) > 1 && self::isSuffix(end($words))) {
            array_unshift($tail, array_pop($words));
        }
        if ($tail) {
            array_unshift($suffixParts, implode(' ', $tail));
        }

        $suffix = trim(implode(', ', array_filter($suffixParts, fn ($p) => trim($p, ' ,') !== '')), ' ,');

        return [
            'prefix' => $prefix ? implode(' ', $prefix) : null,
            'given' => implode(' ', $words),
            'suffix' => $suffix !== '' ? $suffix : null,
        ];
    }

    /**
     * Nama (tanpa gelar) → kolom first_name/last_name: kata pertama dan sisanya.
     *
     * @return array{first_name: string, last_name: ?string}
     */
    public static function splitGiven(string $given): array
    {
        $words = preg_split('/\s+/u', trim($given), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $first = array_shift($words) ?? '';

        return ['first_name' => $first, 'last_name' => $words ? implode(' ', $words) : null];
    }

    /**
     * Ubah isian formulir menjadi kolom tabel participant.
     * Jika peserta sudah mengonfirmasi pemisahan (given terisi), pakai itu; jika tidak, pisahkan nama lengkap.
     *
     * @return array{prefix: ?string, first_name: string, last_name: ?string, suffix: ?string}
     */
    public static function toColumns(?string $full, ?string $prefix = null, ?string $given = null, ?string $suffix = null, ?string $first = null, ?string $last = null, string $fallback = ''): array
    {
        $clean = fn (?string $v, int $max) => ($v = trim((string) $v, ' ,')) === '' ? null : mb_substr(preg_replace('/\s+/u', ' ', $v), 0, $max);

        if (trim((string) $first) !== '') {
            $cols = ['first_name' => $first, 'last_name' => $last];
        } else {
            if (trim((string) $given) === '') {
                $parts = self::split($full);
                $prefix ??= $parts['prefix'];
                $suffix ??= $parts['suffix'];
                $given = $parts['given'];
            }
            $cols = self::splitGiven(trim((string) $given) !== '' ? $given : $fallback);
        }

        return [
            'prefix' => $clean($prefix, 50),
            'first_name' => $clean($cols['first_name'], 50) ?? mb_substr($fallback, 0, 50),
            'last_name' => $clean($cols['last_name'], 100),
            'suffix' => $clean($suffix, 100),
        ];
    }

    /** "Prof. Dr." + "Ahmad Fauzi" + "S.P., M.Si." → "Prof. Dr. Ahmad Fauzi, S.P., M.Si." */
    public static function format(?string $prefix, ?string $first, ?string $last, ?string $suffix): string
    {
        $name = implode(' ', array_filter(array_map('trim', [(string) $prefix, (string) $first, (string) $last]), 'strlen'));
        $suffix = trim((string) $suffix, ' ,');

        return $suffix !== '' ? $name.', '.$suffix : $name;
    }

    private static function key(string $word): string
    {
        return strtolower(str_replace(['.', ','], '', $word));
    }

    private static function isPrefix(string $word): bool
    {
        return in_array(self::key($word), self::PREFIXES, true);
    }

    private static function isSuffix(string $word): bool
    {
        $key = self::key($word);
        if (in_array($key, self::SUFFIXES, true)) {
            // Tanpa titik, kata biasa seperti "Ma" (marga) bukan gelar; "MA", "PhD", "MSc", "Jr" tetap gelar.
            return str_contains($word, '.') || preg_match_all('/\p{Lu}/u', $word) >= 2 || in_array($key, ['jr', 'sr'], true);
        }

        // Pola gelar bertitik ala Indonesia/Barat: "S.P.", "M.Si.", "Ph.D.", "S.Kom.", "M.Sc."
        return (bool) preg_match('/^(?:[A-Z][a-z]{0,3}\.){1,3}(?:[A-Z][a-z]{0,4}\.?)?$/u', $word) && str_contains($word, '.') && strlen($key) <= 6 && strlen($word) > 2;
    }
}
