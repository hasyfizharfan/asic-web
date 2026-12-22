<?php

namespace App\Services;

use App\Models\CommunicationChannel;
use App\Models\ContactPerson;
use App\Models\Event;
use App\Models\EventContent;
use App\Models\EventPhoto;
use App\Models\EventSponsor;
use App\Models\Faq;
use App\Models\ImportantDate;
use App\Models\LegalDocument;
use App\Models\NearbyPlace;
use App\Models\SponsorshipPackage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Sumber tunggal konten publik: hanya status Dipublikasikan, hanya event Aktif (landing/halaman)
 * atau Aktif/Selesai (API detail). Konten event Draft tidak pernah keluar.
 */
class PublicContent
{
    public const PUBLIC_EVENT_STATUSES = ['Aktif', 'Selesai'];

    public function activeEvent(): ?Event
    {
        if (! Schema::hasTable('event')) {
            return null;
        }

        return Event::query()->where('status_event', 'Aktif')->orderByDesc('tanggal_mulai')->first();
    }

    public function publicEvent(int $idEvent): ?Event
    {
        return Event::query()->whereKey($idEvent)->whereIn('status_event', self::PUBLIC_EVENT_STATUSES)->first();
    }

    /** @return Collection<int, EventContent> */
    public function blocks(?Event $event, ?array $sections = null): Collection
    {
        if (! $event) {
            return new Collection;
        }

        return EventContent::query()->where('id_event', $event->id_event)->where('status', 'Dipublikasikan')
            ->when($sections, fn ($q) => $q->whereIn('section', $sections))
            ->orderBy('urutan')->orderBy('id_content')->get();
    }

    /** @return Collection<int, ImportantDate> */
    public function importantDates(?Event $event): Collection
    {
        return $event ? ImportantDate::query()->where('id_event', $event->id_event)->where('status', 'Dipublikasikan')
            ->orderBy('tanggal_mulai')->orderBy('urutan')->get() : new Collection;
    }

    /** FAQ dan kontak: milik event atau umum (id_event null). */
    public function faqs(?Event $event): Collection
    {
        return Faq::query()->where('status', 'Dipublikasikan')
            ->where(fn ($q) => $q->whereNull('id_event')->when($event, fn ($w) => $w->orWhere('id_event', $event->id_event)))
            ->orderBy('urutan')->orderBy('id_faq')->get();
    }

    public function contacts(?Event $event): Collection
    {
        return ContactPerson::query()->where('status', 'Dipublikasikan')
            ->where(fn ($q) => $q->whereNull('id_event')->when($event, fn ($w) => $w->orWhere('id_event', $event->id_event)))
            ->orderBy('urutan')->orderBy('id_contact')->get();
    }

    /** Penginapan dan penukaran uang di sekitar lokasi acara. @return Collection<int, NearbyPlace> */
    public function places(?Event $event): Collection
    {
        return $event && Schema::hasTable('nearby_place') ? NearbyPlace::query()->where('id_event', $event->id_event)->where('status', 'Dipublikasikan')
            ->orderBy('urutan')->orderBy('id_place')->get() : new Collection;
    }

    /** KF-32: kanal komunikasi aktif berakses Publik. Grup khusus peserta tidak pernah lewat sini. */
    public function channels(?Event $event): Collection
    {
        return $event ? CommunicationChannel::where('id_event', $event->id_event)->where('status', 'Aktif')->where('akses', CommunicationChannel::PUBLIK)->orderBy('id_channel')->get() : new Collection;
    }

    public function photos(?Event $event): Collection
    {
        return $event ? EventPhoto::query()->where('id_event', $event->id_event)->where('status', 'Dipublikasikan')
            ->orderBy('urutan')->orderBy('id_photo')->get() : new Collection;
    }

    /**
     * Foto galeri per edisi: edisi sebelumnya (Arsip) lebih dulu, lalu foto event aktif yang keterangannya tidak menyebut edisi tersebut.
     *
     * @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, EventPhoto>>
     */
    public function photosByEdition(?Event $event): \Illuminate\Support\Collection
    {
        $groups = collect();
        foreach (Event::query()->where('status_event', 'Arsip')->orderByDesc('tanggal_mulai')->get() as $past) {
            if (($photos = $this->photos($past))->isNotEmpty()) {
                $groups[$past->nama_event] = $photos->toBase();
            }
        }
        $own = $this->photos($event)->reject(fn (EventPhoto $p) => $groups->keys()->contains(fn ($name) => str_contains((string) $p->caption_id, $name)));

        return $own->isNotEmpty() ? collect([$event->nama_event => $own->values()->toBase()])->merge($groups) : $groups;
    }

    /** Tanggal penting terdekat yang belum lewat untuk satu tahapan (dicari dari label Indonesia); null bila tidak ada. */
    public function nextDate(?Event $event, string $label): ?ImportantDate
    {
        $match = $this->importantDates($event)->filter(fn (ImportantDate $d) => str_contains(mb_strtolower((string) $d->label_id), mb_strtolower($label)));

        return $match->first(fn (ImportantDate $d) => ($d->tanggal_selesai ?? $d->tanggal_mulai)->endOfDay()->isFuture());
    }

    public function sponsors(?Event $event): Collection
    {
        return $event && Schema::hasTable('event_sponsor') ? EventSponsor::query()->where('id_event', $event->id_event)->where('status', 'Dipublikasikan')
            ->orderBy('urutan')->orderBy('id_sponsor')->get() : new Collection;
    }

    public function packages(?Event $event): Collection
    {
        return $event ? SponsorshipPackage::query()->where('id_event', $event->id_event)->where('status', 'Dipublikasikan')
            ->orderBy('urutan')->orderBy('id_package')->get() : new Collection;
    }

    /**
     * Susunan menu halaman informasi (navbar dan menu samping); hanya halaman yang punya isi atau sedang dibuka.
     *
     * @param  array<string, bool>  $pages  hasil availablePages()
     * @return array<string, list<string>>
     */
    public static function menu(array $pages, ?string $active = null): array
    {
        $pages += ['downloads' => true, 'archive' => true];

        return array_filter(array_map(fn (array $keys) => array_values(array_filter($keys, fn ($key) => ($pages[$key] ?? false) || $key === $active)), [
            'participants' => ['downloads', 'guidelines', 'faq', 'venue', 'accommodation', 'travel'],
            'conference' => ['archive', 'gallery', 'sponsorship', 'contact'],
            'legal' => ['terms', 'privacy', 'ethics'],
        ]));
    }

    /**
     * Halaman publik yang punya isi (untuk nav/footer: tautan hanya tampil bila ada isi).
     *
     * @return array<string, bool>
     */
    public function availablePages(?Event $event): array
    {
        if (! Schema::hasTable('event_content')) {
            return [];
        }
        $sections = $this->blocks($event)->pluck('section')->unique()->all();
        $published = LegalDocument::where('status', 'Dipublikasikan')->pluck('jenis')->all();
        $has = fn (array $s) => count(array_intersect($s, $sections)) > 0;

        return [
            'venue' => $has(['pickup']) || (bool) $event?->lokasi,
            'accommodation' => $has(['accommodation']) || $this->places($event)->isNotEmpty(),
            'guidelines' => $has(['presentation_oral', 'presentation_poster', 'guide_detail']),
            'faq' => $this->faqs($event)->isNotEmpty(),
            'contact' => $this->contacts($event)->isNotEmpty() || $this->channels($event)->isNotEmpty(),
            'sponsorship' => $this->packages($event)->isNotEmpty() || $this->sponsors($event)->isNotEmpty() || $has(['sponsorship_intro', 'exhibition_intro']),
            'travel' => $has(['visa', 'travel']),
            'gallery' => $this->photosByEdition($event)->isNotEmpty(),
        ] + collect(LegalDocument::TYPES)->mapWithKeys(fn ($jenis) => [$jenis => in_array($jenis, $published, true)])->all();
    }
}
