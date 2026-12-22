<?php

namespace App\Http\Controllers;

use App\Models\DocumentTemplate;
use App\Models\Event;
use App\Models\LegalDocument;
use App\Services\PublicContent;
use Illuminate\View\View;

/**
 * Halaman publik penuh (server-rendered, dua bahasa). Isi hanya dari konten terpublikasi;
 * bila kosong, halaman menyatakan informasinya belum dipublikasikan (bukan teks karangan).
 */
class PublicPageController extends Controller
{
    public const PAGES = ['venue', 'accommodation', 'guidelines', 'faq', 'contact', 'sponsorship', 'travel', 'gallery', 'terms', 'privacy', 'ethics'];

    public function __construct(private readonly PublicContent $content) {}

    public function show(string $page): View
    {
        abort_unless(in_array($page, self::PAGES, true), 404);
        $event = $this->content->activeEvent();

        $data = match ($page) {
            'accommodation' => ['blocks' => $this->content->blocks($event, ['accommodation']), 'places' => $this->content->places($event)->groupBy('jenis')],
            'venue' => ['blocks' => $this->content->blocks($event, ['pickup']), 'address' => $this->content->blocks($event, ['venue_info'])->first()],
            'guidelines' => [
                'blocks' => $this->content->blocks($event, ['presentation_oral', 'presentation_poster', 'guide_detail'])->groupBy('section'),
                'slidesDue' => $this->content->nextDate($event, 'Batas kirim PPT'),
                'guides' => $event ? DocumentTemplate::where('id_event', $event->id_event)->where('jenis_dokumen', 'Panduan')->where('status_template', 'Aktif')->get() : collect(),
            ],
            'faq' => ['groups' => $this->content->faqs($event)->groupBy(fn ($f) => $f->kategori ?: 'Umum')],
            'contact' => ['contacts' => $this->content->contacts($event), 'channels' => $this->content->channels($event)],
            'sponsorship' => [
                'blocks' => $this->content->blocks($event, ['sponsorship_intro', 'exhibition_intro']),
                'packages' => $this->content->packages($event), 'sponsors' => $this->content->sponsors($event),
            ],
            'travel' => ['blocks' => $this->content->blocks($event, ['visa', 'travel', 'pickup'])],
            'gallery' => [
                'groups' => $this->content->photosByEdition($event),
                'archiveLinks' => Event::where('status_event', 'Arsip')->get()->mapWithKeys(fn ($e) => [$e->nama_event => route('public.archive.show', $e->id_event)])->all(),
            ],
            'terms', 'privacy', 'ethics' => ['legal' => LegalDocument::where('jenis', $page)->where('status', 'Dipublikasikan')->first()],
        };

        return view('public.info.'.(in_array($page, LegalDocument::TYPES, true) ? 'legal' : $page), $data + ['page' => $page, 'event' => $event]);
    }
}
