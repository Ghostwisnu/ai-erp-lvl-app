<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class ItemRequest extends MasterDataFormRequest
{
    /** @return array<string, array<int, string|Unique>> */
    public function rules(): array
    {
        $id = $this->boundKey('item');

        return [
            'item_code' => ['required', 'string', 'max:30', Rule::unique('items', 'item_code')->ignore($id)],
            'description' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('item_categories', 'id')->whereNull('deleted_at')],
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
            'specification' => ['nullable', 'string'],
            'hs_code' => ['nullable', 'string', 'max:30'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'currency_id' => ['nullable', 'integer', Rule::exists('currencies', 'id')->whereNull('deleted_at')],
            'color' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
            'net_weight' => ['nullable', 'numeric', 'min:0'],
            'gross_weight' => ['nullable', 'numeric', 'min:0'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'item_code' => 'kode item',
            'description' => 'deskripsi item',
            'category_id' => 'kategori',
            'unit_id' => 'satuan',
            'specification' => 'spesifikasi',
            'hs_code' => 'HS code',
            'price' => 'harga',
            'currency_id' => 'mata uang',
            'color' => 'warna',
            'notes' => 'catatan',
            'net_weight' => 'berat bersih',
            'gross_weight' => 'berat kotor',
            'barcode' => 'barcode',
            'min_stock' => 'stok minimum',
            'is_active' => 'status aktif',
        ];
    }
}
