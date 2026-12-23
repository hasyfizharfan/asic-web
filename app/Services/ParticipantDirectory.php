<?php

namespace App\Services;

use App\Models\Registration;
use App\Support\Currency;
use App\Support\Slides;
use App\Support\StatusLabel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tabel peserta untuk tiap peran. Isi kolom, saringan, dan angka ringkas berbeda menurut kebutuhan perannya;
 * layar dan ekspor Excel memakai sumber yang sama.
 * Tim Abstrak tidak pernah menerima identitas penulis (penilaian blind).
 */
class ParticipantDirectory
{
    /** view => [izin, kolom, saringan, saringan utama (tombol berangka di atas tabel)] */
    public const VIEWS = [
        'treasurer' => ['verify_payment', ['person', 'payment', 'amount', 'due', 'invoice', 'type', 'contact'], ['payment', 'type', 'mode', 'category', 'currency'], 'payment'],
        'reviewer' => ['review_abstracts', ['number', 'title', 'scope', 'method', 'submitted', 'abstract', 'decided'], ['abstract', 'scope', 'method'], 'abstract'],
        'secretariat' => ['access_secretariat_portal', ['person', 'type', 'sessions', 'presented', 'certificate', 'slides', 'abstract', 'payment', 'reregistered', 'trip', 'contact'], ['type', 'mode', 'abstract', 'payment', 'trip', 'presented', 'certificate'], 'type'],
        'admin' => ['access_admin_portal', ['person', 'type', 'abstract', 'payment', 'sessions', 'presented', 'certificate', 'publication', 'trip', 'contact'], ['type', 'mode', 'abstract', 'payment', 'publication', 'trip', 'certificate'], 'payment'],
        'presentations' => ['access_secretariat_portal', ['person', 'title', 'scope', 'method', 'mode', 'file', 'uploaded'], ['uploaded', 'scope', 'method', 'mode'], 'uploaded'],
    ];

    private const SORTS = ['newest', 'oldest', 'name'];

    /** @return array<string, array<string, string>> pilihan saringan [nama => [nilai => label]] */
    public function options(string $view): array
    {
        $status = fn (array $values) => collect($values)->mapWithKeys(fn ($v) => [$v => StatusLabel::of($v)])->all();
        $yesNo = fn (string $key) => ['1' => __("asic-directory.$key.1"), '0' => __("asic-directory.$key.0")];
        $all = [
            'payment' => $status(['Menunggu Pembayaran', 'Menunggu Verifikasi', 'Terverifikasi', 'Ditolak', 'Kedaluwarsa']) + ['none' => __('asic-directory.no_invoice')],
            'abstract' => $status(['Diajukan', 'Revisi', 'Diterima', 'Ditolak']) + ($view === 'reviewer' ? [] : ['none' => __('asic-directory.no_abstract')]),
            'type' => __('asic-directory.types'),
            'mode' => $status(['Luring', 'Daring']),
            'category' => __('asic-participant.portal.reg.categories'),
            'currency' => array_combine(Currency::ALL, Currency::ALL),
            'publication' => __('asic-participant.portal.reg.publications'),
            'scope' => config('abstract-scopes', []),
            'method' => ['Oral' => 'Oral', 'Poster' => 'Poster'],
            'trip' => $yesNo('trip'), 'presented' => $yesNo('presented'), 'certificate' => $yesNo('certificate'), 'uploaded' => $yesNo('uploaded'),
        ];

        return collect(self::VIEWS[$view][2])->mapWithKeys(fn ($name) => [$name => $all[$name]])->all();
    }

    /** @param array<string, mixed> $f */
    public function paginate(string $view, array $f): LengthAwarePaginator
    {
        $page = $this->query($view, $f)->paginate(min(100, max(10, (int) ($f['per_page'] ?? 25))));

        return $page->through(fn (Registration $r) => $this->row($view, $r));
    }

    /** Banyak orang di balik baris yang tampil (satu orang bisa punya sampai tiga abstrak). */
    public function people(string $view, array $f): int
    {
        return $this->filtered($view, $f)->distinct()->count('id_participant');
    }

    /** Jumlah per nilai saringan utama, dengan saringan lain tetap berlaku. @return array<string, int> */
    public function counts(string $view, array $f): array
    {
        $main = self::VIEWS[$view][3];
        $counts = ['' => $this->filtered($view, [$main => null] + $f)->count()];
        foreach (array_keys($this->options($view)[$main]) as $value) {
            $counts[$value] = $this->filtered($view, [$main => (string) $value] + $f)->count();
        }

        return $counts;
    }

    /** @return array{0: list<string>, 1: list<list<mixed>>} judul kolom dan baris untuk Excel */
    public function export(string $view, array $f): array
    {
        $columns = self::VIEWS[$view][1];
        $heads = [];
        foreach ($columns as $c) {
            array_push($heads, ...match ($c) {
                'person' => array_map(fn ($k) => __("asic-directory.export.$k"), ['id', 'name', 'institution', 'country', 'main']),
                'contact' => array_map(fn ($k) => __("asic-directory.export.$k"), ['email', 'phone']),
                'type' => array_map(fn ($k) => __("asic-directory.export.$k"), ['type', 'mode', 'category']),
                'amount' => array_map(fn ($k) => __("asic-directory.export.$k"), ['amount', 'currency']),
                default => [__("asic-directory.columns.$c")],
            });
        }
        $rows = [];
        $this->query($view, $f)->chunk(300, function ($chunk) use (&$rows, $columns, $view): void {
            foreach ($chunk as $r) {
                $row = $this->row($view, $r);
                $out = [];
                foreach ($columns as $c) {
                    array_push($out, ...match ($c) {
                        'person' => [$r->id_registration, $row['person']['name'], $r->participant?->institution, $r->participant?->country, $r->id_parent],
                        'contact' => [$row['contact']['email'], $row['contact']['phone']],
                        'type' => [$row['type']['label'], $row['type']['mode'], $row['type']['category']],
                        'amount' => [$r->invoice ? (float) $r->invoice->total_tagihan : null, $r->invoice?->mata_uang],
                        'file' => [$row['file']['name'] ?? '-'],
                        default => [is_array($row[$c]) ? ($row[$c]['label'] ?? '-') : ($row[$c] ?? '-')],
                    });
                }
                $rows[] = $out;
            }
        });

        return [$heads, $rows];
    }

    public function query(string $view, array $f): Builder
    {
        $q = $this->filtered($view, $f)->with(['participant.userAccount', 'invoice', 'abstractSubmission.latestReview', 'participantFiles'])
            ->select('registration.*')
            ->selectSub(DB::table('attendance')->selectRaw('count(distinct id_session)')->whereColumn('attendance.id_registration', 'registration.id_registration')->where('status_kehadiran', 'Hadir'), 'sessions_count')
            ->selectSub(DB::table('attendance')->selectRaw('count(*)')->whereColumn('attendance.id_registration', 'registration.id_registration')->where('status_presentasi', 'Sudah'), 'presented_count')
            ->selectSub(DB::table('issued_document')->selectRaw('count(*)')->whereColumn('issued_document.id_registration', 'registration.id_registration')->where('jenis_dokumen', 'Sertifikat'), 'certificate_count');

        return match (in_array($f['sort'] ?? null, self::SORTS, true) ? $f['sort'] : 'newest') {
            'oldest' => $q->orderBy('registration.id_registration'),
            // Tim Abstrak: urut nama = urut judul, karena nama penulis tidak boleh dipakai.
            'name' => $view === 'reviewer'
                ? $q->orderBy(DB::table('abstract_submission')->select('judul_abstrak')->whereColumn('abstract_submission.id_registration', 'registration.id_registration')->limit(1))
                : $q->orderBy(DB::table('participant')->select('first_name')->whereColumn('participant.id_participant', 'registration.id_participant')->limit(1)),
            default => $q->orderByDesc('registration.id_registration'),
        };
    }

    private function filtered(string $view, array $f): Builder
    {
        $q = Registration::query()->where('registration_status', 'Terdaftar');
        if (! empty($f['id_event'])) {
            $q->where('id_event', $f['id_event']);
        }
        if ($view === 'reviewer') {
            $q->whereHas('abstractSubmission');
        }
        if ($view === 'presentations') {
            $q->whereHas('abstractSubmission', fn ($a) => $a->where('status_abstrak', 'Diterima'))->whereIn('participation_type', ['Oral Presenter', 'Poster Presenter'])
                // Poster tidak mengirim slide; hanya tampil bila berkas lamanya sudah ada.
                ->where(fn ($w) => $w->whereHas('abstractSubmission', fn ($a) => $a->where('metode_presentasi', '!=', 'Poster'))->orWhereHas('participantFiles', fn ($p) => $p->where('jenis_file', 'Presentasi')));
        }
        $this->search($q, $view, trim((string) ($f['search'] ?? '')));

        $value = fn (string $name) => in_array($name, self::VIEWS[$view][2], true) && isset($f[$name]) && $f[$name] !== '' ? (string) $f[$name] : null;
        if ($v = $value('payment')) {
            $v === 'none' ? $q->whereDoesntHave('invoice') : $q->whereHas('invoice', fn ($i) => $i->whereIn('status_pembayaran', $v === 'Kedaluwarsa' ? ['Kedaluwarsa', 'Kadaluwarsa'] : [$v]));
        }
        if ($v = $value('abstract')) {
            $v === 'none'
                ? $q->where('participation_type', '!=', 'Listener')->whereDoesntHave('abstractSubmission')
                : $q->whereHas('abstractSubmission', fn ($a) => $a->where('status_abstrak', $v));
        }
        foreach (['type' => 'participation_type', 'mode' => 'attendance_mode', 'category' => 'registration_type', 'publication' => 'publication_option'] as $name => $column) {
            if ($v = $value($name)) {
                $q->where($column, $v);
            }
        }
        if ($v = $value('currency')) {
            $q->whereHas('invoice', fn ($i) => $i->where('mata_uang', $v));
        }
        if ($v = $value('scope')) {
            $q->whereHas('abstractSubmission', fn ($a) => $a->whereIn('scope', array_filter([$v, config("abstract-scopes.$v")])));
        }
        if ($v = $value('method')) {
            $q->whereHas('abstractSubmission', fn ($a) => $a->where('metode_presentasi', $v));
        }
        if (($v = $value('trip')) !== null) {
            $v === '1' ? $q->where('field_trip', true) : $q->main()->where(fn ($w) => $w->whereNull('field_trip')->orWhere('field_trip', false));
        }
        $exists = function (string $table, string $column, string $match, bool $want) use ($q): void {
            $q->{$want ? 'whereExists' : 'whereNotExists'}(fn ($s) => $s->from($table)->whereColumn("$table.id_registration", 'registration.id_registration')->where($column, $match));
        };
        if (($v = $value('presented')) !== null) {
            $q->where('participation_type', '!=', 'Listener');
            $exists('attendance', 'status_presentasi', 'Sudah', $v === '1');
        }
        if (($v = $value('certificate')) !== null) {
            $exists('issued_document', 'jenis_dokumen', 'Sertifikat', $v === '1');
        }
        if (($v = $value('uploaded')) !== null) {
            $exists('participant_file', 'jenis_file', 'Presentasi', $v === '1');
        }

        return $q;
    }

    private function search(Builder $q, string $view, string $text): void
    {
        foreach (array_slice(array_filter(preg_split('/\s+/', $text)), 0, 6) as $word) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $word).'%';
            $q->where(function (Builder $w) use ($like, $word, $view): void {
                $w->whereHas('abstractSubmission', fn ($a) => $a->where('judul_abstrak', 'like', $like)->orWhere('kata_kunci', 'like', $like));
                if (ctype_digit(ltrim($word, '#'))) {
                    $w->orWhere('registration.id_registration', (int) ltrim($word, '#'));
                }
                if ($view === 'reviewer') {
                    return;
                }
                $w->orWhereHas('participant', fn ($p) => $p->where(fn ($n) => $n->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)
                    ->orWhere('institution', 'like', $like)->orWhere('country', 'like', $like)->orWhere('phone', 'like', $like))
                    ->orWhereHas('userAccount', fn ($u) => $u->where('email', 'like', $like)))
                    ->orWhereHas('invoice', fn ($i) => $i->where('nomor_invoice', 'like', $like));
            });
        }
    }

    /** @return array<string, mixed> */
    private function row(string $view, Registration $r): array
    {
        $a = $r->abstractSubmission;
        $i = $r->invoice;
        $date = fn ($d) => $d ? Carbon::parse($d)->timezone('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('j M Y') : null;
        $status = fn (?string $s, ?string $empty = null) => ['value' => $s, 'label' => $s ? StatusLabel::of($s) : $empty];
        $flag = fn (bool $on, string $key) => ['on' => $on, 'label' => __("asic-directory.$key.".($on ? 1 : 0))];
        $presenter = $r->isPresenter();
        $file = $r->participantFiles->where('jenis_file', 'Presentasi')->sortByDesc('id_file')->first();
        $scopes = config('abstract-scopes', []);

        $row = [
            'id' => $r->id_registration,
            'number' => '#'.$r->id_registration,
            'title' => $a?->judul_abstrak,
            'scope' => $a ? ($scopes[$a->scope] ?? $a->scope) : null,
            'method' => $a?->metode_presentasi,
            'submitted' => $date($a?->tanggal_submit),
            'decided' => $date($a?->latestReview?->tanggal_review),
            'abstract' => $status($a?->status_abstrak, $presenter ? __('asic-directory.no_abstract') : '–'),
            'link' => match (true) {
                $view === 'reviewer' && $a !== null => route('portal.reviewer.abstracts.show', $a->id_abstract),
                $view === 'treasurer' && $i !== null => route('portal.treasurer.payments.show', $i->id_invoice),
                default => null,
            },
        ];
        if ($view === 'reviewer') {
            return $row;
        }

        $p = $r->participant;

        return $row + [
            'person' => ['name' => $p?->full_name ?: '-', 'sub' => collect([$p?->institution, $p?->country])->filter()->implode(', '), 'tag' => $r->id_parent ? __('asic-papers.tag', ['id' => $r->id_parent]) : null],
            'contact' => ['email' => $p?->userAccount?->email, 'phone' => $p?->phone],
            'type' => ['label' => __('asic-directory.types')[$r->participation_type] ?? $r->participation_type, 'mode' => StatusLabel::of($r->attendance_mode), 'category' => __('asic-participant.portal.reg.categories')[$r->registration_type] ?? $r->registration_type],
            'mode' => StatusLabel::of($r->attendance_mode),
            'publication' => $presenter ? (__('asic-participant.portal.reg.publications')[$r->publication_option] ?? $r->publication_option) : '–',
            'invoice' => $i?->nomor_invoice ?? '–',
            'amount' => $i ? Currency::format($i->total_tagihan, $i->mata_uang) : '–',
            'payment' => $status($i?->status_pembayaran, __('asic-directory.no_invoice')),
            'due' => $i && ! in_array($i->status_pembayaran, ['Terverifikasi'], true) ? $date($i->tanggal_jatuh_tempo_baru ?? $i->tanggal_jatuh_tempo) : '–',
            'trip' => $r->field_trip === null ? '–' : $flag($r->field_trip, 'trip'),
            'reregistered' => $r->attendance_mode === 'Luring' && ! $r->id_parent ? $flag($r->reregistered_at !== null, 'reregistered') : '–',
            'sessions' => (int) $r->sessions_count,
            'presented' => $presenter ? $flag((int) $r->presented_count > 0, 'presented') : '–',
            'slides' => $file !== null || Slides::applies($r) ? $flag($file !== null, 'uploaded') : '–',
            'certificate' => $flag((int) $r->certificate_count > 0, 'certificate'),
            'file' => $file ? ['name' => $file->nama_file, 'url' => route('api.participant-files.download', $file->id_file)] : null,
            'uploaded' => $file ? $date($file->tanggal_upload) : null,
        ];
    }
}
