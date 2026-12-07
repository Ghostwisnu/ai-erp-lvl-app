<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class UnitRequest extends MasterDataFormRequest
{
    /** @return array<string, array<int, string|Unique>> */
    public function rules(): array
    {
        $id = $this->boundKey('unit');

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('units', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'allow_decimal' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'code' => 'kode satuan',
            'name' => 'nama satuan',
            'allow_decimal' => 'boleh desimal',
            'is_active' => 'status aktif',
        ];
    }
}
