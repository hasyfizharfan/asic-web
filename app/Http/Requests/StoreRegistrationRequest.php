<?php

namespace App\Http\Requests;

use App\Models\AddOn;
use App\Support\Currency;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreRegistrationRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diizinkan membuat permintaan ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi pendaftaran event seminar (KF-10).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_event' => ['required', 'integer', 'exists:event,id_event'],
            'id_period' => ['required', 'integer', 'exists:registration_period,id_period'],
            'registration_type' => ['required', 'in:Student,Regular,Committee'],
            'attendance_mode' => ['required', 'in:Daring,Luring'],
            'participation_type' => ['required', 'in:Oral Presenter,Poster Presenter,Listener'],
            'publication_option' => ['nullable', 'in:Prosiding,Jurnal,Tidak'],
            'add_ons' => ['nullable', 'array'],
            'add_ons.*.id_add_on' => ['required_with:add_ons', 'integer', 'distinct', 'exists:add_on,id_add_on'],
            'add_ons.*.jumlah' => ['required_with:add_ons', 'integer', 'min:1'],
        ];
    }

    /**
     * Pesan kustom validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_event.required' => 'Kegiatan seminar wajib dipilih.',
            'id_event.exists' => 'Kegiatan seminar yang dipilih tidak valid.',
            'id_period.required' => 'Periode pendaftaran wajib dipilih.',
            'id_period.exists' => 'Periode pendaftaran tidak valid.',
            'registration_type.required' => 'Kategori peserta (Student/Regular/Committee) wajib dipilih.',
            'registration_type.in' => 'Kategori peserta harus berupa Student, Regular, atau Committee.',
            'attendance_mode.required' => 'Mode kehadiran (Daring/Luring) wajib dipilih.',
            'attendance_mode.in' => 'Mode kehadiran harus berupa Daring atau Luring.',
            'participation_type.required' => 'Jenis partisipasi (Oral Presenter/Poster Presenter/Listener) wajib dipilih.',
            'participation_type.in' => 'Jenis partisipasi harus berupa Oral Presenter, Poster Presenter, atau Listener.',
            'publication_option.in' => 'Opsi publikasi harus berupa Prosiding, Jurnal, atau Tidak.',
            'add_ons.*.id_add_on.exists' => 'Layanan tambahan (add-on) yang dipilih tidak valid.',
            'add_ons.*.jumlah.min' => 'Jumlah layanan tambahan minimal 1.',
        ];
    }

    /**
     * Layanan tambahan (mis. Field Trip) harus aktif, milik event yang sama, dan sudah bertarif
     * dalam mata uang peserta (IDR untuk Indonesia, USD untuk negara lain).
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $items = $this->input('add_ons');
                if (empty($items) || ! is_array($items)) {
                    return;
                }
                $currency = Currency::forParticipant($this->user()?->participant);
                foreach ($items as $i => $item) {
                    $addOn = AddOn::find($item['id_add_on'] ?? null);
                    if (! $addOn) {
                        continue;
                    }
                    if ($addOn->status !== 'Aktif' || (int) $addOn->id_event !== (int) $this->input('id_event')) {
                        $validator->errors()->add("add_ons.$i.id_add_on", __('asic-api.payment.addon_unavailable'));
                    } elseif ($addOn->priceFor($currency) === null) {
                        $validator->errors()->add("add_ons.$i.id_add_on", __('asic-api.payment.addon_no_price', ['currency' => $currency]));
                    }
                }
            },
        ];
    }
}
