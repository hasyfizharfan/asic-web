<?php

namespace App\Console\Commands;

use App\Models\IssuedDocument;
use App\Services\DocumentService;
use App\Support\SignatureLayout;
use Illuminate\Console\Command;
use Throwable;

/** Membuat ulang PDF surat yang sudah terbit (LoA, penolakan, invoice, receipt) dengan tampilan terbaru. */
class RefreshDocuments extends Command
{
    protected $signature = 'asic:documents-refresh {--jenis= : Hanya satu jenis, mis. LOA}';

    protected $description = 'Buat ulang PDF dokumen terbit tanpa mengubah nomor, tanggal, atau mengirim notifikasi';

    public function handle(DocumentService $documents): int
    {
        $types = $this->option('jenis') ? [(string) $this->option('jenis')] : SignatureLayout::DOCUMENTS;
        $done = $skipped = 0;
        foreach (IssuedDocument::whereIn('jenis_dokumen', $types)->orderBy('id_document')->lazy() as $document) {
            try {
                $documents->refresh($document) ? $done++ : $skipped++;
            } catch (Throwable $e) {
                $skipped++;
                $this->warn("Dokumen #{$document->id_document} dilewati: {$e->getMessage()}");
            }
        }
        $this->info("Dibuat ulang: $done, dilewati: $skipped.");

        return self::SUCCESS;
    }
}
