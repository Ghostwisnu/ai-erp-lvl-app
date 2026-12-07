<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class SupplierRequest extends MasterDataFormRequest
{
    /** @return array<string, array<int, string|Unique>> */
    public function rules(): array
    {
        $id = $this->boundKey('supplier');

        return [
            'supplier_code' => ['required', 'string', 'max:30', Rule::unique('suppliers', 'supplier_code')->ignore($id)],
            'supplier_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'country' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'payment_term' => ['nullable', 'string', 'max:50'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'bank_account' => ['nullable', 'string', 'max:100'],
            'lead_time_days' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'supplier_code' => 'kode supplier',
            'supplier_name' => 'nama supplier',
            'address' => 'alamat',
            'city' => 'kota',
            'province' => 'provinsi',
            'postal_code' => 'kode pos',
            'country' => 'negara',
            'phone' => 'telepon',
            'email' => 'email',
            'npwp' => 'NPWP',
            'contact_person' => 'kontak person',
            'payment_term' => 'termin pembayaran',
            'credit_limit' => 'limit kredit',
            'bank_account' => 'rekening bank',
            'lead_time_days' => 'lead time (hari)',
            'notes' => 'catatan',
        ];
    }
}
