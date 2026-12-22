<?php

namespace App\Services;

use App\Models\DocumentTemplate;
use App\Models\Event;
use App\Models\LegalDocument;
use App\Models\Speaker;
use App\Support\DateRange;
use App\Support\DateTimeline;
use App\Support\RichText;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Pencarian halaman informasi publik: FAQ, panduan, lokasi, tanggal, unduhan, pembicara, arsip, dan ketentuan yang sudah terbit. */
class InfoSearch
{
    public function __construct(private readonly PublicContent $content) {}

    /** @return Collection<int, array{title: string, page: string, url: string, snippet: string}> */
    public function find(string $query, int $limit = 30): Collection
    {
        $words = array_slice(array_values(array_unique(array_filter(preg_split('/\s+/', $this->plain($query)), fn ($w) => mb_strlen($w) > 1))), 0, 6);
        if ($words === []) {
            return collect();
        }

        return $this->entries()
            ->map(function (array $e) use ($words): ?array {
                $title = $this->plain($e['title']);
                $all = $title.' '.$this->plain($e['page']).' '.$this->plain($e['text']);
                $score = 0;
                foreach ($words as $w) {
                    if (! str_contains($all, $w)) {
                        return null;
                    }
                    $score += str_contains($title, $w) ? 5 : 1;
                }

                return ['title' => $e['title'], 'page' => $e['page'], 'url' => $e['url'], 'snippet' => $this->snippet($e['text'], $words), 'score' => $score];
            })
            ->filter()->sortByDesc('score')->take($limit)->map(fn (array $e) => array_diff_key($e, ['score' => 1]))->values();
    }

    /** @return Collection<int, array{title: string, page: string, url: string, text: string}> */
    private function entries(): Collection
    {
        $event = $this->content->activeEvent();
        $nav = __('asic-info.nav');
        $pages = $this->content->availablePages($event) + ['downloads' => true, 'archive' => true];
        $out = collect();
        $add = fn (string $title, string $page, string $url, ?string $text = '') => $out->push(['title' => trim($title), 'page' => $page, 'url' => $url, 'text' => trim((string) $text)]);

        foreach (__('asic-info.pages') as $key => [$title, $lead]) {
            if ($pages[$key] ?? false) {
                $add($title, $nav[$key], route('public.'.$key), $lead);
            }
        }
        $sections = [
            'guide_detail' => 'guidelines', 'presentation_oral' => 'guidelines', 'presentation_poster' => 'guidelines', 'accommodation' => 'accommodation', 'pickup' => 'venue', 'venue_info' => 'venue',
            'visa' => 'travel', 'travel' => 'travel', 'sponsorship_intro' => 'sponsorship', 'exhibition_intro' => 'sponsorship',
        ];
        $landing = ['about' => 'about', 'publication' => 'publication', 'facilities' => 'fees', 'committee' => 'committee', 'scope' => 'cfa'];
        foreach ($this->content->blocks($event) as $b) {
            if (isset($sections[$b->section])) {
                $add((string) $b->localized('judul'), $nav[$sections[$b->section]], route('public.'.$sections[$b->section]), $b->localized('isi'));
            } elseif (isset($landing[$b->section])) {
                $add((string) $b->localized('judul'), __('asic-public.nav.home'), route('portal.landing').'#'.$landing[$b->section], $b->localized('isi'));
            }
        }
        foreach ($this->content->faqs($event) as $faq) {
            $add((string) $faq->localized('pertanyaan'), $nav['faq'], route('public.faq').'#faq-'.$faq->id_faq, $faq->localized('jawaban'));
        }
        foreach ($this->content->places($event) as $place) {
            $add($place->nama, $nav['accommodation'], route('public.accommodation'), __('asic-content.place_types.'.$place->jenis).'. '.$place->alamat);
        }
        foreach ($this->content->importantDates($event)->reject(fn ($d) => DateTimeline::isInternal($d)) as $date) {
            $add((string) $date->localized('label'), __('asic-public.important_dates'), route('portal.landing').'#dates', DateRange::format($date->tanggal_mulai, $date->tanggal_selesai));
        }
        foreach (LegalDocument::where('status', 'Dipublikasikan')->get() as $legal) {
            $body = str_replace("\r", '', (string) $legal->localized('isi'));
            foreach (RichText::headings($body) as $id => $heading) {
                $add($heading, $nav[$legal->jenis], route('public.'.$legal->jenis).'#'.$id, Str::before(Str::after($body, '## '.$heading), "\n## "));
            }
        }
        if ($event) {
            foreach (DocumentTemplate::where('id_event', $event->id_event)->whereIn('jenis_dokumen', DocumentTemplate::DOWNLOADS)->where('status_template', 'Aktif')->get() as $file) {
                $add($file->nama_template, $nav['downloads'], route('public.downloads'), __('asic-info.downloads.about')[$file->jenis_dokumen][1] ?? '');
            }
        }
        foreach (Speaker::whereIn('id_event', Event::whereIn('status_event', ['Aktif', 'Arsip'])->select('id_event'))->with('event')->get() as $s) {
            $active = $s->id_event === $event?->id_event;
            $add($s->nama_speaker, $active ? __('asic-landing.sec.nav_speakers') : (string) $s->event?->nama_event, $active ? route('portal.landing').'#speakers' : route('public.archive.show', $s->id_event),
                collect([$s->institusi, $s->negara, $active ? $s->deskripsi : null])->filter()->implode(', '));
        }
        foreach (Event::where('status_event', 'Arsip')->get() as $past) {
            $add($past->nama_event, $nav['archive'], route('public.archive.show', $past->id_event), $past->tema.' '.$past->lokasi);
        }

        return $out->filter(fn (array $e) => $e['title'] !== '');
    }

    private function plain(string $text): string
    {
        return mb_strtolower(Str::ascii($text));
    }

    private function snippet(string $text, array $words): string
    {
        $text = trim(preg_replace('/\s+/', ' ', preg_replace('/^(## |- |\d+[.)] )/m', '', $text)));
        $at = 0;
        foreach ($words as $w) {
            if (($pos = mb_strpos($this->plain($text), $w)) !== false) {
                $at = max(0, $pos - 50);
                break;
            }
        }
        if ($at > 0) {
            $at = (mb_strpos($text, ' ', $at) ?: $at) + 1;
        }

        return ($at > 0 ? '… ' : '').Str::limit(mb_substr($text, $at), 170, ' …');
    }
}
