<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewAbstractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function needsNote(): bool
    {
        return in_array($this->input('hasil_review'), ['Revisi', 'Ditolak'], true);
    }

    public function rules(): array
    {
        return [
            'hasil_review' => ['required', 'in:Diterima,Revisi,Ditolak'],
            'catatan_review' => ['nullable', 'string', 'max:2000', Rule::requiredIf(fn () => $this->needsNote())],
        ];
    }

    public function messages(): array
    {
        return [
            'hasil_review.required' => 'Keputusan review wajib ditentukan (Diterima, Revisi, atau Ditolak).',
            'hasil_review.in' => 'Hasil review harus berupa Diterima, Revisi, atau Ditolak.',
            'catatan_review.max' => 'Catatan review maksimal 2000 karakter.',
            'catatan_review.required' => 'Catatan review wajib diisi saat meminta revisi atau menolak.',
            'catatan_review.min' => 'Catatan review minimal 15 karakter.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->sometimes('catatan_review', ['string', 'min:15'], fn () => $this->needsNote());
    }
}
