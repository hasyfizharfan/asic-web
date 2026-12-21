<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Teks polos panitia menjadi HTML rapi. Semua isi di-escape lebih dulu.
 * Aturan: "## Judul" = subjudul, "- " = daftar, "1. " = daftar bernomor, baris kosong = paragraf baru,
 * alamat https:// menjadi tautan.
 */
class RichText
{
    public static function html(?string $text): HtmlString
    {
        $html = '';
        $list = null;
        $paragraph = [];
        $flush = function () use (&$html, &$paragraph): void {
            if ($paragraph) {
                $html .= '<p>'.implode('<br />', $paragraph).'</p>';
                $paragraph = [];
            }
        };
        $close = function () use (&$html, &$list): void {
            if ($list) {
                $html .= "</{$list}>";
                $list = null;
            }
        };

        foreach (preg_split('/\R/', trim((string) $text)) as $line) {
            $line = trim($line);
            if ($line === '') {
                $flush();

                continue;
            }
            if (str_starts_with($line, '## ')) {
                $flush();
                $close();
                $title = substr($line, 3);
                $html .= '<h2 id="'.Str::slug($title).'">'.e($title).'</h2>';

                continue;
            }
            if (preg_match('/^(-|\d+[.)])\s+(.*)$/', $line, $m)) {
                $flush();
                $type = $m[1] === '-' ? 'ul' : 'ol';
                if ($list !== $type) {
                    $close();
                    $html .= "<{$type}>";
                    $list = $type;
                }
                $html .= '<li>'.self::inline($m[2]).'</li>';

                continue;
            }
            $close();
            $paragraph[] = self::inline($line);
        }
        $flush();
        $close();

        return new HtmlString($html);
    }

    /** @return array<string, string> [id => judul] dari setiap baris "## Judul". */
    public static function headings(?string $text): array
    {
        preg_match_all('/^## (.+)$/m', str_replace("\r", '', (string) $text), $m);

        return collect($m[1])->mapWithKeys(fn ($t) => [Str::slug(trim($t)) => trim($t)])->all();
    }

    private static function inline(string $line): string
    {
        return preg_replace_callback('#https://[^\s<>"]+[^\s<>".,;:)]#', function (array $m): string {
            return '<a href="'.$m[0].'" target="_blank" rel="noopener noreferrer">'.preg_replace('#^https://(www\.)?#', '', rtrim($m[0], '/')).'</a>';
        }, e($line));
    }
}
