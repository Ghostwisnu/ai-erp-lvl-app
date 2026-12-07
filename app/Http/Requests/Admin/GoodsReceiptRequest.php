<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

/**
 * Validasi posting Goods Receipt (D13).
 * `lines.*.qty_received` boleh parsial; batas sisa divalidasi di service
 * (butuh data PO terkunci).
 */
class GoodsReceiptRequest extends MasterDataFormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'po_id' => ['required', 'integer', Rule::exists('purchase_orders', 'id')->whereNull('deleted_at')],
            'notes' => ['nullable', 'string'],

            'lines' => ['required', 'array', 'min:1'],
            'lines.*.po_line_id' => ['required', 'integer', Rule::exists('po_lines', 'id')],
            'lines.*.qty_received' => ['required', 'numeric', 'gt:0'],
            'lines.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'date' => 'tanggal terima',
            'po_id' => 'PO',
            'notes' => 'catatan',
            'lines' => 'baris penerimaan',
            'lines.*.po_line_id' => 'baris PO',
            'lines.*.qty_received' => 'qty diterima',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lines.*.qty_received.gt' => 'Qty diterima harus lebih dari 0.',
        ];
    }

    /**
     * Hanya baris dengan qty > 0 yang diposting.
     *
     * @return array<int, array<string, mixed>>
     */
    public function receiptLines(): array
    {
        $lines = [];

        foreach ((array) $this->input('lines', []) as $row) {
            $qty = (float) ($row['qty_received'] ?? 0);

            if ($qty <= 0) {
                continue;
            }

            $lines[] = [
                'po_line_id' => (int) ($row['po_line_id'] ?? 0),
                'qty_received' => $qty,
                'notes' => $row['notes'] ?? null,
            ];
        }

        return $lines;
    }
}
