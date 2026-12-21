<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreParticipantFileRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diizinkan membuat permintaan ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi pengunggahan berkas peserta (KF-16).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jenis_file' => ['required', 'in:Presentasi'],
            'file' => ['required', 'file', 'mimes:ppt,pptx', 'max:25600'],
        ];
    }

    /**
     * Pesan kustom validasi.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis_file.required' => 'Jenis berkas (Presentasi/Artikel) wajib ditentukan.',
            'jenis_file.in' => __('asic-api.messages.presentation_ppt_only'),
            'file.required' => 'Berkas wajib diunggah.',
            'file.file' => 'Berkas harus berupa file yang valid.',
            'file.mimes' => __('asic-api.messages.presentation_ppt_only'),
            'file.max' => __('asic-api.messages.presentation_max'),
        ];
    }
}
