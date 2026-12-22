<?php

namespace App\Http\Controllers;

use App\Models\ImportantDate;
use App\Models\RegistrationPeriod;
use App\Support\Audit;
use App\Support\DateRange;
use App\Support\DateTimeline;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/** Menampilkan atau menyembunyikan tanggal perpanjangan abstrak sekaligus (kelompok "Perpanjangan"). */
class DateExtensionController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_event' => ['required', 'integer', 'exists:event,id_event'],
            'visible' => ['required', 'boolean'],
        ]);
        $dates = ImportantDate::query()->where('id_event', $data['id_event'])->get()->filter(fn ($d) => DateTimeline::isExtension($d));
        if ($dates->isEmpty()) {
            return response()->json(['success' => false, 'message' => __('asic-content.extension.none')], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $visible = (bool) $data['visible'];
        ImportantDate::whereKey($dates->modelKeys())->update(['status' => $visible ? 'Dipublikasikan' : 'Draft']);
        Audit::log('important_dates.extension', 'event', $data['id_event'], null, ['visible' => $visible]);

        return response()->json([
            'success' => true,
            'message' => __($visible ? 'asic-content.extension.shown' : 'asic-content.extension.hidden'),
            'warning' => $visible ? $this->periodWarning($data['id_event'], $dates->sortBy('tanggal_mulai')->first()) : null,
        ]);
    }

    /** Tanggal yang diumumkan tidak ada artinya bila formulir pendaftaran sudah tutup lebih dulu. */
    private function periodWarning(int $idEvent, ImportantDate $submission): ?string
    {
        $until = ($submission->tanggal_selesai ?? $submission->tanggal_mulai)->toDateString();
        $open = RegistrationPeriod::query()->where('id_event', $idEvent)->where('status_periode', 'Aktif')->orderByDesc('tanggal_selesai')->first();
        if ($open && Carbon::parse($open->tanggal_selesai)->toDateString() >= $until) {
            return null;
        }

        return __('asic-content.extension.period_warning', [
            'until' => DateRange::format($submission->tanggal_selesai ?? $submission->tanggal_mulai),
            'closes' => $open ? DateRange::format(Carbon::parse($open->tanggal_selesai)) : '-',
        ]);
    }
}
