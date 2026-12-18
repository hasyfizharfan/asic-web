<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveAddOnRequest;
use App\Models\AddOn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Layanan tambahan berbayar yang bisa dipilih saat Registrasi Seminar, mis. Field Trip
 * (permintaan panitia Des 2026). Tarif diisi Bendahara/Admin di menu Tarif.
 */
class AddOnController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $rows = AddOn::with('event:id_event,nama_event')->withCount('registrationAddOns')
            ->when($request->filled('id_event'), fn ($q) => $q->where('id_event', $request->integer('id_event')))
            ->orderBy('id_event')->orderBy('nama_add_on')->get();

        return response()->json(['success' => true, 'message' => __('asic-treasurer.addons.loaded'), 'data' => $rows]);
    }

    /** Untuk formulir Registrasi Seminar: hanya layanan aktif dari event aktif. */
    public function publicIndex(): JsonResponse
    {
        $rows = AddOn::where('status', 'Aktif')
            ->whereHas('event', fn ($q) => $q->where('status_event', 'Aktif'))
            ->orderBy('nama_add_on')->get(['id_add_on', 'id_event', 'nama_add_on', 'deskripsi', 'harga', 'harga_usd']);

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function store(SaveAddOnRequest $request): JsonResponse
    {
        $addOn = AddOn::create($this->payload($request->validated()) + ['status' => 'Aktif']);

        return response()->json(['success' => true, 'message' => __('asic-treasurer.addons.saved'), 'data' => $addOn], Response::HTTP_CREATED);
    }

    public function update(SaveAddOnRequest $request, int $id): JsonResponse
    {
        $addOn = AddOn::findOrFail($id);
        $data = $this->payload($request->validated());
        // Harga yang sudah dipakai pendaftar tidak boleh berubah diam-diam: invoice lama tetap memakai harga lama.
        if ($addOn->registrationAddOns()->exists() && (array_key_exists('id_event', $data) && (int) $data['id_event'] !== (int) $addOn->id_event)) {
            return response()->json(['success' => false, 'message' => __('asic-treasurer.addons.event_locked')], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $addOn->update($data);

        return response()->json(['success' => true, 'message' => __('asic-treasurer.addons.saved'), 'data' => $addOn->fresh()]);
    }

    public function destroy(int $id): JsonResponse
    {
        $addOn = AddOn::findOrFail($id);
        if ($addOn->registrationAddOns()->exists()) {
            $addOn->update(['status' => 'Tidak Aktif']);

            return response()->json(['success' => true, 'message' => __('asic-treasurer.addons.deactivated'), 'data' => $addOn]);
        }
        $addOn->delete();

        return response()->json(['success' => true, 'message' => __('asic-treasurer.addons.deleted')]);
    }

    /** @param array<string, mixed> $data */
    private function payload(array $data): array
    {
        foreach (['harga', 'harga_usd'] as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = $data[$key] === null || $data[$key] === '' ? ($key === 'harga' ? 0 : null) : $data[$key];
            }
        }

        return $data;
    }
}
