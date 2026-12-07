<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class PurchaseTypeRequest extends MasterDataFormRequest
{
    /** @return array<string, array<int, string|Unique>> */
    public function rules(): array
    {
        $id = $this->boundKey('purchase_type');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('purchase_types', 'name')->ignore($id)],
            'notes' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama jenis pembelian',
            'notes' => 'catatan',
        ];
    }
}
