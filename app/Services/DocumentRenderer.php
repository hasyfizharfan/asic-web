<?php

namespace App\Services;

use App\Models\DigitalSignature;
use App\Models\Role;
use App\Support\CertificateLayout;
use App\Support\Currency;
use App\Support\PaymentSettings;
use App\Support\SignatureLayout;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

/**
 * Render dokumen (LoA, Surat Penolakan, Invoice, Receipt) mengikuti format template panitia
 * (folder resources/views/documents). Tanda tangan + stempel diambil dari modul Tanda Tangan Digital:
 * LoA & penolakan oleh Ketua (peran Admin), invoice & receipt oleh Bendahara.
 */
class DocumentRenderer
{
    /** Batas perapatan huruf dan jarak (lihat documents/layout.blade.php). */
    public const MAX_DENSITY = 6;

    private const VIEWS = [
        'LOA' => 'documents.loa',
        'Penolakan' => 'documents.rejection',
        'Invoice' => 'documents.invoice',
        'Receipt' => 'documents.receipt',
        'Sertifikat' => 'documents.certificate',
    ];

    private const SIGNER = [
        'LOA' => ['chair', Role::ROLE_ADMIN],
        'Penolakan' => ['chair', Role::ROLE_ADMIN],
        'Invoice' => ['treasurer', Role::ROLE_BENDAHARA],
        'Receipt' => ['treasurer', Role::ROLE_BENDAHARA],
        'Sertifikat' => ['chair', Role::ROLE_ADMIN],
    ];

    /**
     * @param  array<string, mixed>  $c
     */
    public function render(string $jenis, array $c): string
    {
        if ($jenis === 'Sertifikat') {
            // Tinggi baris Carlito di dompdf disamakan dengan browser agar PDF persis seperti papan desain.
            $c['layout'] ??= CertificateLayout::current();
            $pt = fn (float $mm) => $mm * 72 / 25.4;

            return Pdf::loadHTML($this->html($jenis, $c))->setOption(['isFontSubsettingEnabled' => true, 'fontHeightRatio' => 0.82])->setPaper([0, 0, $pt($c['layout']['width']), $pt($c['layout']['height'])])->output();
        }

        // Surat resmi selalu diusahakan satu halaman: huruf dan jarak dirapatkan bertahap hanya bila perlu.
        for ($density = 0; ; $density++) {
            $pdf = Pdf::loadHTML($this->html($jenis, ['density' => $density] + $c))->setOption('isFontSubsettingEnabled', true)->setPaper('a4', 'portrait');
            $output = $pdf->output();
            if ($density >= self::MAX_DENSITY || $pdf->getDomPDF()->getCanvas()->get_page_count() <= 1) {
                return $output;
            }
        }
    }

    /**
     * HTML dokumen sebelum diubah ke PDF (dipakai juga untuk pratinjau/test).
     *
     * @param  array<string, mixed>  $c
     */
    public function html(string $jenis, array $c): string
    {
        $view = self::VIEWS[$jenis] ?? throw new InvalidArgumentException("Jenis dokumen '$jenis' tidak didukung.");

        return view($view, $c + [
            'letterhead' => config('asic.letterhead'),
            'logoLeft' => $this->publicImage(config('asic.letterhead.logo_left')),
            'logoRight' => $this->publicImage(config('asic.letterhead.logo_right')),
            'city' => config('asic.city', 'Padang'),
            'payment' => PaymentSettings::current(),
            'signer' => $this->signer($jenis),
            'signature_layout' => SignatureLayout::all()[$jenis] ?? null,
        ])->render();
    }

    /** Nama, jabatan, tanda tangan, dan stempel penanda tangan satu jenis dokumen. */
    public function signer(string $jenis): array
    {
        [$key, $role] = self::SIGNER[$jenis];

        return config("asic.signers.$key") + $this->signatureImages($role);
    }

    /** Format nominal seperti di template panitia: 1,000,000 (IDR) atau 1,000.00 (USD). */
    public static function money(mixed $value, ?string $currency = 'IDR'): string
    {
        return Currency::plain($value, $currency);
    }

    /** Terbilang bahasa Inggris untuk receipt ("Five million rupiah" / "... US dollars"). */
    public static function amountInWords(mixed $value, ?string $currency = 'IDR'): string
    {
        return Currency::words($value, $currency);
    }

    /**
     * @return array{ttd: ?string, stempel: ?string}
     */
    private function signatureImages(string $roleName): array
    {
        try {
            $sig = DigitalSignature::whereHas('role', fn ($q) => $q->where('nama_role', $roleName))
                ->orderByDesc('tanggal_upload')->first();
        } catch (Throwable) {
            $sig = null;
        }

        return [
            'ttd' => $this->privateSignatureImage($sig, 'file_ttd'),
            'stempel' => $this->privateSignatureImage($sig, 'file_stempel'),
        ];
    }

    private function privateSignatureImage(?DigitalSignature $signature, string $attribute): ?string
    {
        if (! $signature || ! ($path = $signature->privateFilePath($attribute))) {
            return null;
        }

        try {
            $disk = Storage::disk('local');

            return 'data:'.($disk->mimeType($path) ?: 'image/png').';base64,'.base64_encode($disk->get($path));
        } catch (Throwable) {
            return null;
        }
    }

    /** Gambar dari disk "public" sebagai data URI agar dompdf tidak perlu akses berkas/URL luar. */
    private function publicImage(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        try {
            $disk = Storage::disk('public');
            if (! $disk->exists($path)) {
                return null;
            }

            return 'data:'.($disk->mimeType($path) ?: 'image/png').';base64,'.base64_encode($disk->get($path));
        } catch (Throwable) {
            return null;
        }
    }
}
