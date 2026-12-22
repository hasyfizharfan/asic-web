<?php

namespace App\Http\Requests;

/** Abstrak tambahan: isian abstrak biasa ditambah tujuan publikasi (tiap makalah bisa berbeda). */
class StorePaperRequest extends StoreAbstractRequest
{
    public function rules(): array
    {
        return parent::rules() + ['publication_option' => ['required', 'in:Prosiding,Jurnal,Tidak']];
    }

    public function messages(): array
    {
        return parent::messages() + ['publication_option.required' => __('asic-api.papers.publication_required')];
    }
}
