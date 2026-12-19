<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Layanan tambahan berbayar, mis. Field Trip (permintaan panitia Des 2026). */
class SaveAddOnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'id_event' => [$required, 'integer', 'exists:event,id_event'],
            'nama_add_on' => [$required, 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'harga' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'harga_usd' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'status' => ['nullable', Rule::in(['Aktif', 'Tidak Aktif'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_add_on' => __('asic-treasurer.addons.name'),
            'harga' => __('asic-treasurer.addons.price_idr'),
            'harga_usd' => __('asic-treasurer.addons.price_usd'),
        ];
    }
}
