<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Rentang tanggal ringkas sesuai locale: "9–10 Juni 2027", "30 Mei – 2 Juni 2027", "30 Des 2026 – 2 Jan 2027". */
class DateRange
{
    /** Bentuk pendek dengan nama bulan disingkat: "7 Feb – 14 Mar 2027", "3–4 Agu 2027". */
    public static function short(mixed $start, mixed $end = null): string
    {
        $a = Carbon::parse($start)->locale(app()->getLocale());
        $b = Carbon::parse($end ?: $start)->locale(app()->getLocale());

        return match (true) {
            $a->isSameDay($b) => $a->translatedFormat('j M Y'),
            $a->isSameMonth($b) => $a->format('j').'–'.$b->translatedFormat('j M Y'),
            $a->isSameYear($b) => $a->translatedFormat('j M').' – '.$b->translatedFormat('j M Y'),
            default => $a->translatedFormat('j M Y').' – '.$b->translatedFormat('j M Y'),
        };
    }

    /** Seperti format(), selalu berbahasa Inggris (seluruh dokumen resmi berbahasa Inggris). */
    public static function english(mixed $start, mixed $end = null): string
    {
        $locale = app()->getLocale();
        app()->setLocale('en');
        try {
            return self::format($start, $end);
        } finally {
            app()->setLocale($locale);
        }
    }

    public static function format(mixed $start, mixed $end = null): string
    {
        if (! $start) {
            return '';
        }
        $a = Carbon::parse($start)->locale(app()->getLocale());
        $b = $end ? Carbon::parse($end)->locale(app()->getLocale()) : null;

        if (! $b || $a->isSameDay($b)) {
            return $a->translatedFormat('j F Y');
        }
        if ($a->isSameMonth($b)) {
            return $a->format('j').'–'.$b->translatedFormat('j F Y');
        }
        if ($a->isSameYear($b)) {
            return $a->translatedFormat('j F').' – '.$b->translatedFormat('j F Y');
        }

        return $a->translatedFormat('j F Y').' – '.$b->translatedFormat('j F Y');
    }
}
