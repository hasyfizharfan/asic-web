<?php

namespace App\Http\Controllers;

use App\Models\AddOn;
use App\Models\DocumentTemplate;
use App\Models\Event;
use App\Models\EventSchedule;
use App\Models\RegistrationFee;
use App\Models\Speaker;
use App\Services\PublicContent;
use App\Support\Currency;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/** Landing publik: data event, pembicara, program, tarif, dan konten terpublikasi (tanpa teks pengganti seperti "TBA"). */
class PublicPortalController extends Controller
{
    public function index(PublicContent $content): View
    {
        $event = $content->activeEvent();
        $fees = $event && Schema::hasTable('registration_fee')
            ? RegistrationFee::query()->where('id_event', $event->id_event)->with('registrationPeriod')->get()
            : collect();
        $hasContent = Schema::hasTable('event_content');
        $blocks = $hasContent ? $content->blocks($event) : collect();

        return view('public.landing', [
            'event' => $event,
            'feeCards' => $this->feeCards($fees),
            'tripPrices' => $this->tripPrices($event),
            'speakers' => $event ? Speaker::query()->where('id_event', $event->id_event)->orderBy('id_speaker')->get() : collect(),
            'programDays' => $event ? $this->programDays(EventSchedule::query()->where('id_event', $event->id_event)->orderBy('tanggal')->orderBy('waktu_mulai')->get()) : collect(),
            'scopeBlocks' => $blocks->where('section', 'scope')->values(),
            'aboutBlocks' => $blocks->where('section', 'about')->values(),
            'publicationBlocks' => $blocks->where('section', 'publication')->values(),
            'pastPublications' => $blocks->where('section', 'past_publication')->values(),
            'facilityBlocks' => $blocks->where('section', 'facilities')->values(),
            'committeeBlocks' => $blocks->where('section', 'committee')->values(),
            'venueBlocks' => $blocks->where('section', 'venue_info')->values(),
            'guideBlocks' => $blocks->whereIn('section', ['presentation_oral', 'presentation_poster'])->values(),
            'importantDates' => $hasContent ? $content->importantDates($event) : collect(),
            'faqs' => $hasContent ? $content->faqs($event)->take(4) : collect(),
            'contacts' => $hasContent ? $content->contacts($event) : collect(),
            'packages' => $hasContent ? $content->packages($event)->take(3) : collect(),
            'sponsors' => $hasContent ? $content->sponsors($event) : collect(),
            'photos' => $hasContent ? $content->photos($event)->take(6) : collect(),
            'channels' => $hasContent ? $content->channels($event) : collect(),
            'pages' => $hasContent ? $content->availablePages($event) : [],
            'hasDownloads' => $event && DocumentTemplate::where('id_event', $event->id_event)->whereIn('jenis_dokumen', DocumentTemplate::DOWNLOADS)->where('status_template', 'Aktif')->exists(),
            'isDemo' => Schema::hasTable('app_setting') && DB::table('app_setting')->where('key', 'demo_landing')->exists(),
            'asic' => [
                'countdown_status' => $event?->nama_event,
                'countdown_target' => $event?->tanggal_mulai ? Carbon::parse($event->tanggal_mulai)->setTime(8, 0)->toIso8601String() : null,
            ],
        ]);
    }

    /**
     * Tarif field trip termurah per mata uang (dari Layanan tambahan yang aktif). Kosong = belum diisi panitia.
     *
     * @return array<string, string>
     */
    private function tripPrices(?Event $event): array
    {
        if (! $event || ! Schema::hasTable('add_on')) {
            return [];
        }
        $trips = AddOn::where('id_event', $event->id_event)->where('status', 'Aktif')->get()->filter->is_field_trip;

        return collect(Currency::ALL)
            ->mapWithKeys(fn (string $currency) => [$currency => $trips->map->priceFor($currency)->filter()->min()])
            ->filter()
            ->map(fn (float $price, string $currency) => Currency::format($price, $currency))
            ->all();
    }

    /**
     * Kartu harga: [mode][jenis kartu][mata uang] => isi kartu, sehingga ganti mata uang cukup mengganti angkanya. Presenter umum dan mahasiswa digabung bila harganya sama.
     * Periode yang sudah berakhir tidak ditampilkan (kecuali semuanya sudah berakhir).
     *
     * @return array<string, array<string, array<string, array<string, mixed>>>>
     */
    private function feeCards(Collection $fees): array
    {
        $today = Carbon::today()->toDateString();
        $periods = $fees->map(fn (RegistrationFee $f) => $f->registrationPeriod)->filter()->unique('id_period')->sortBy('tanggal_mulai')->values();
        $open = $periods->filter(fn ($p) => Carbon::parse($p->tanggal_selesai)->toDateString() >= $today)->values();
        $periods = $open->isNotEmpty() ? $open : $periods;

        $groups = ['general' => ['Regular', 'Presenter'], 'student' => ['Student', 'Presenter'], 'listener' => ['Regular', 'Listener'], 'listener_student' => ['Student', 'Listener']];
        $cards = [];
        foreach (['Luring', 'Daring'] as $mode) {
            foreach (Currency::ALL as $currency) {
                $prices = [];
                foreach ($groups as $key => [$type, $group]) {
                    $matching = $fees->filter(fn (RegistrationFee $f) => $f->registration_type === $type && $f->attendance_mode === $mode
                        && ($f->mata_uang ?? Currency::IDR) === $currency && in_array($f->jenis_peserta ?? 'Semua', [$group, 'Semua'], true));
                    $prices[$key] = $this->priceByPeriod($matching, $periods, $group, $currency);
                }
                $list = $prices['general'] && $prices['general'] === $prices['student']
                    ? ['presenter' => $prices['general']]
                    : ['general' => $prices['general'], 'student' => $prices['student']];
                // Kartu non-presenter hanya bila tarifnya memang dibedakan.
                $list['listener'] = $prices['listener'] !== $prices['general'] ? ($prices['listener'] ?: $prices['listener_student']) : [];

                foreach (array_filter($list) as $key => $byPeriod) {
                    $index = collect($byPeriod)->search(fn ($p) => $p['active']);
                    $current = $byPeriod[$index === false ? 0 : $index];
                    $flat = count($byPeriod) > 1 && count(array_unique(array_column($byPeriod, 'base'))) === 1;
                    // Harga asli yang dicoret: tarif periode sesudahnya, atau tarif sebelum potongan.
                    $next = $flat ? null : ($byPeriod[($index === false ? 0 : $index) + 1] ?? null);
                    $was = max($current['full'], $next['amount'] ?? 0);
                    $cards[$mode][$key][$currency] = [
                        'current' => $current, 'flat' => $flat,
                        'was' => ! $current['free'] && $was > $current['amount'] ? Currency::format($was, $currency) : null,
                        'others' => $flat ? [] : array_values(array_filter($byPeriod, fn ($p) => $p['name'] !== $current['name'])),
                    ];
                }
            }
        }

        return $cards;
    }

    /** @return list<array{name: string, active: bool, until: mixed, base: string, free: bool, amount: float, full: float, proceedings: ?string, journal: ?string}> */
    private function priceByPeriod(Collection $fees, Collection $periods, string $group, string $currency): array
    {
        $rows = [];
        foreach ($periods as $period) {
            $fee = fn (string $publication): ?RegistrationFee => $fees->where('id_period', $period->id_period)->where('tujuan_publikasi', $publication)
                ->sortBy(fn (RegistrationFee $f) => $f->jenis_peserta === $group ? 0 : 1)->first();
            $price = fn (string $publication): ?float => ($match = $fee($publication)) ? (float) $match->finalAmount() : null;
            if (($base = $price('Tidak')) === null) {
                continue;
            }
            $extra = fn (string $publication) => ($total = $price($publication)) !== null && $total > $base ? Currency::format($total - $base, $currency) : null;
            $rows[] = [
                'name' => $period->nama_periode, 'active' => $period->status_periode === 'Aktif', 'until' => $period->tanggal_selesai,
                'base' => Currency::format($base, $currency), 'free' => $base <= 0, 'amount' => $base, 'full' => (float) $fee('Tidak')->amount,
                'proceedings' => $extra('Prosiding'), 'journal' => $extra('Jurnal'),
            ];
        }

        return $rows;
    }

    /** @return Collection<string, Collection<int, EventSchedule>> */
    private function programDays(Collection $items): Collection
    {
        return $items->groupBy(fn (EventSchedule $s) => Carbon::parse($s->tanggal)->toDateString());
    }
}
