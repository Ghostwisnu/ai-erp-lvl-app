<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

/**
 * Validasi create/update PO.
 *
 * Kolom nominal (subtotal/tax_amount/total/total_idr/exchange_rate) TIDAK
 * diterima dari klien — dihitung server-side (D12).
 */
class PurchaseOrderRequest extends MasterDataFormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->whereNull('deleted_at')],
            'currency_id' => ['required', 'integer', Rule::exists('currencies', 'id')->whereNull('deleted_at')],
            'payment_term' => ['nullable', 'string', 'max:100'],
            'delivery_date' => ['nullable', 'date'],
            'tax_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],

            'lines' => ['required', 'array', 'min:1'],
            'lines.*.id' => ['nullable', 'integer'],
            'lines.*.item_id' => ['required', 'integer', Rule::exists('items', 'id')->whereNull('deleted_at')],
            'lines.*.unit_id' => ['required', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
            'lines.*.qty' => ['required', 'numeric', 'gt:0'],
            'lines.*.price' => ['required', 'numeric', 'min:0'],
            'lines.*.spk_msp_line_id' => ['nullable', 'integer', Rule::exists('spk_msp_lines', 'id')],
            'lines.*.spk_msp_id' => ['nullable', 'integer', Rule::exists('spk_msps', 'id')],

            // Foto multipart per baris: `photos[<index_baris>][]`
            'photos' => ['nullable', 'array'],
            'photos.*' => ['array'],
            'photos.*.*' => ['file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'date' => 'tanggal PO',
            'supplier_id' => 'supplier',
            'currency_id' => 'mata uang',
            'payment_term' => 'termin pembayaran',
            'delivery_date' => 'tanggal kirim',
            'tax_pct' => 'PPN (%)',
            'notes' => 'catatan',
            'lines' => 'baris material',
            'lines.*.item_id' => 'item',
            'lines.*.unit_id' => 'satuan',
            'lines.*.qty' => 'qty',
            'lines.*.price' => 'harga',
            'photos.*.*' => 'foto',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'photos.*.*.mimes' => 'Foto harus berformat JPG atau PNG.',
            'photos.*.*.max' => 'Ukuran foto maksimal 5 MB.',
            'lines.*.qty.gt' => 'Qty harus lebih dari 0.',
        ];
    }

    /**
     * File foto yang dikirim, dipetakan per index baris.
     *
     * @return array<int, array<int, \Illuminate\Http\UploadedFile>>
     */
    public function photosByLineIndex(): array
    {
        $photos = $this->file('photos');

        if (! is_array($photos)) {
            return [];
        }

        $mapped = [];
        foreach ($photos as $index => $files) {
            $files = array_values(array_filter((array) $files));
            if ($files !== []) {
                $mapped[(int) $index] = $files;
            }
        }

        return $mapped;
    }
}
