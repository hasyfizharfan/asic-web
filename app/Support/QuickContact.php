<?php

namespace App\Support;

use App\Models\ContactPerson;
use App\Services\PublicContent;

/**
 * Panitia yang tepat untuk setiap masalah peserta. Urusan uang ke Bendahara, selebihnya ke Sekretaris.
 * Pertanyaan soal abstrak sengaja TIDAK ke Tim Abstrak: mereka menilai tanpa mengetahui nama penulis.
 */
final class QuickContact
{
    public const TREASURER = 'treasurer';

    public const SECRETARIAT = 'secretariat';

    private const TOPICS = [
        'payment_rejected' => self::TREASURER,
        'payment_expired' => self::TREASURER,
        'payment_info' => self::TREASURER,
        'cancelled' => self::TREASURER,
        'refund' => self::TREASURER,
        'invoice_waiting' => self::SECRETARIAT,
        'abstract_rejected' => self::SECRETARIAT,
        'abstract_revision' => self::SECRETARIAT,
        'certificate' => self::SECRETARIAT,
    ];

    private const NEEDLES = [self::TREASURER => 'bendahara', self::SECRETARIAT => 'sekretar'];

    public static function roleFor(string $topic): string
    {
        return self::TOPICS[$topic];
    }

    /** Alamat WhatsApp (atau email bila nomor belum diisi) tanpa isi pesan; null bila belum ada kontak. */
    public static function urlFor(string $topic): ?string
    {
        $content = app(PublicContent::class);
        $people = $content->contacts($content->activeEvent());
        $person = $people->first(fn (ContactPerson $c) => str_contains(mb_strtolower((string) $c->peran_id), self::NEEDLES[self::roleFor($topic)]));
        if ($url = $person?->whatsappUrl()) {
            return $url;
        }
        $email = $person?->email ?: $people->pluck('email')->filter()->first() ?: config('asic.contact_email');

        return $email ? 'mailto:'.$email : null;
    }

    /** @param array<string, scalar|null> $params */
    public static function message(string $topic, array $params): string
    {
        return __('asic-participant.portal.ask.intro', $params).' '.__('asic-participant.portal.ask.topics.'.$topic, $params);
    }

    public static function link(string $url, string $message): string
    {
        return $url.(str_starts_with($url, 'mailto:') ? '?subject='.rawurlencode('ASIC 2027').'&body=' : '?text=').rawurlencode($message);
    }
}
