<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Models\CommunicationChannel;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Role;
use App\Models\UserAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** Tautan kanal komunikasi WhatsApp/Google Group (KF-32). */
class CommunicationChannelController extends Controller
{
    use ApiResponses;

    private function rules(bool $partial): array
    {
        $p = $partial ? ['sometimes'] : [];

        return [
            'id_event' => [...$p, 'required', 'integer', 'exists:event,id_event'],
            'nama_kanal' => [...$p, 'required', 'string', 'max:100'],
            'jenis_kanal' => [...$p, 'required', Rule::in(CommunicationChannel::TYPES)],
            // Hanya http/https agar tidak ada skema berbahaya (javascript:, data:) yang ikut tampil di frontend.
            'url' => [...$p, 'required', 'url:http,https', 'max:500'],
            'akses' => ['sometimes', 'required', Rule::in(CommunicationChannel::ACCESS)],
            'status' => [...$p, 'required', Rule::in(['Aktif', 'Nonaktif'])],
        ];
    }

    public function manageIndex(Request $request): JsonResponse
    {
        $items = CommunicationChannel::query()
            ->when($request->filled('id_event'), fn ($q) => $q->where('id_event', $request->integer('id_event')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderBy('id_channel')
            ->paginate(min(max($request->integer('per_page', 15), 1), 100));

        return $this->page('Daftar kanal komunikasi berhasil dimuat.', $items, $items->getCollection());
    }

    public function show(int $id_channel): JsonResponse
    {
        $c = CommunicationChannel::find($id_channel);

        return $c ? $this->ok(__('asic-api.messages.detail_kanal_berhasil_dimuat'), $c) : $this->fail(__('asic-api.messages.kanal_tidak_ditemukan'), Response::HTTP_NOT_FOUND);
    }

    public function store(Request $request): JsonResponse
    {
        return $this->ok(__('asic-api.messages.kanal_komunikasi_berhasil_ditambahkan'), CommunicationChannel::create($request->validate($this->rules(false)))->fresh(), Response::HTTP_CREATED);
    }

    public function update(Request $request, int $id_channel): JsonResponse
    {
        $c = CommunicationChannel::find($id_channel);
        if (! $c) {
            return $this->fail(__('asic-api.messages.kanal_tidak_ditemukan'), Response::HTTP_NOT_FOUND);
        }
        $c->update($request->validate($this->rules(true)));

        return $this->ok(__('asic-api.messages.kanal_komunikasi_berhasil_diperbarui'), $c->fresh());
    }

    public function destroy(int $id_channel): JsonResponse
    {
        $c = CommunicationChannel::find($id_channel);
        if (! $c) {
            return $this->fail(__('asic-api.messages.kanal_tidak_ditemukan'), Response::HTTP_NOT_FOUND);
        }
        $c->delete();

        return $this->ok(__('asic-api.messages.kanal_komunikasi_berhasil_dihapus'));
    }

    /** KF-32: tautan grup untuk pengunjung (event Aktif/Selesai, kanal Aktif berakses Publik, hanya nama/jenis/url). */
    public function publicIndex(int $id_event): JsonResponse
    {
        abort_unless(Event::whereKey($id_event)->whereIn('status_event', ['Aktif', 'Selesai'])->exists(), Response::HTTP_NOT_FOUND);

        return $this->ok(__('asic-api.messages.daftar_kanal_komunikasi_berhasil_dimuat'), CommunicationChannel::where('status', 'Aktif')->where('akses', CommunicationChannel::PUBLIK)->where('id_event', $id_event)
            ->orderBy('id_channel')->get(['id_channel', 'nama_kanal', 'jenis_kanal', 'url']));
    }

    /** Untuk peserta/panitia yang login: hanya kanal Aktif; kanal khusus peserta hanya untuk panitia dan peserta resmi event itu. */
    public function visibleIndex(Request $request): JsonResponse
    {
        /** @var UserAccount $user */
        $user = $request->user();
        $confirmed = $user->role?->nama_role === Role::ROLE_PESERTA
            ? Registration::where('id_participant', $user->participant?->id_participant ?? 0)->with(['invoice', 'abstractSubmission'])->get()->filter->isConfirmed()->pluck('id_event')->all()
            : null;

        return $this->ok(__('asic-api.messages.daftar_kanal_komunikasi_berhasil_dimuat'), CommunicationChannel::where('status', 'Aktif')
            ->when($confirmed !== null, fn ($q) => $q->where(fn ($w) => $w->where('akses', CommunicationChannel::PUBLIK)->orWhereIn('id_event', $confirmed)))
            ->when($request->filled('id_event'), fn ($q) => $q->where('id_event', $request->integer('id_event')))
            ->orderBy('id_channel')->get(['id_channel', 'id_event', 'nama_kanal', 'jenis_kanal', 'url']));
    }
}
