<?php

namespace App\Http\Requests;

use App\Services\SeminarRegistrar;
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
        return SeminarRegistrar::rules();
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
                if (SeminarRegistrar::posterNeedsOnsite($this->input('participation_type'), $this->input('attendance_mode'))) {
                    $validator->errors()->add('attendance_mode', __('asic-api.messages.poster_onsite_only'));
                }
                $problems = app(SeminarRegistrar::class)->addOnProblems(
                    $this->input('add_ons'), (int) $this->input('id_event'), Currency::forParticipant($this->user()?->participant),
                    $this->input('attendance_mode')
                );
                foreach ($problems as $i => $message) {
                    $validator->errors()->add("add_ons.$i.id_add_on", $message);
                }
            },
        ];
    }
}
