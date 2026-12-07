<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class DepartmentRequest extends MasterDataFormRequest
{
    /** @return array<string, array<int, string|Unique>> */
    public function rules(): array
    {
        $id = $this->boundKey('department');

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('departments', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'code' => 'kode departemen',
            'name' => 'nama departemen',
            'notes' => 'catatan',
            'is_active' => 'status aktif',
        ];
    }
}
