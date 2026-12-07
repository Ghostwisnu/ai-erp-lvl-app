<?php

namespace App\Http\Requests\Admin;

use App\Models\ItemCategory;
use App\Models\SizeRun;
use App\Rules\ItemCategoryCode;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

/**
 * Validasi dokumen BOM (header + N baris + range sizerun khusus).
 *
 * Aturan bisnis yang dijaga di sini:
 * - fg_item kategori FG; item baris kategori MAT/HFG.
 * - qty ≥ 0, lost_pct 0..100.
 * - minimal 1 baris.
 * - line_type=sizerun_khusus wajib punya ≥1 size_run DAN semua size_run itu
 *   milik brand BOM yang sama (D4).
 */
class BomRequest extends MasterDataFormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')],
            'fg_item_id' => [
                'required', 'integer',
                Rule::exists('items', 'id')->whereNull('deleted_at'),
                new ItemCategoryCode(['FG']),
            ],
            'revision' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:draft,active,obsolete'],
            'notes' => ['nullable', 'string'],

            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => [
                'required', 'integer',
                Rule::exists('items', 'id')->whereNull('deleted_at'),
                new ItemCategoryCode(self::lineCategories()),
            ],
            'lines.*.qty_spk' => ['required', 'numeric', 'min:0'],
            'lines.*.qty_msp' => ['required', 'numeric', 'min:0'],
            'lines.*.lost_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.bsj_hfg' => ['nullable', 'numeric'],
            'lines.*.note' => ['nullable', 'string'],
            'lines.*.department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->whereNull('deleted_at')],
            'lines.*.line_type' => ['required', 'in:normal,sizerun_khusus'],
            'lines.*.size_range_ids' => ['nullable', 'array'],
            'lines.*.size_range_ids.*' => ['integer', Rule::exists('size_runs', 'id')],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $brandId = (int) $this->input('brand_id');
                $lines = (array) $this->input('lines', []);

                foreach ($lines as $index => $line) {
                    if (! is_array($line)) {
                        continue;
                    }

                    if (($line['line_type'] ?? 'normal') !== 'sizerun_khusus') {
                        continue;
                    }

                    $ids = array_values(array_filter(array_map('intval', (array) ($line['size_range_ids'] ?? []))));

                    if ($ids === []) {
                        $validator->errors()->add(
                            "lines.{$index}.size_range_ids",
                            'Material sizerun khusus wajib memilih minimal satu ukuran.',
                        );

                        continue;
                    }

                    $owned = SizeRun::query()
                        ->whereIn('id', $ids)
                        ->where('brand_id', $brandId)
                        ->count();

                    if ($owned !== count(array_unique($ids))) {
                        $validator->errors()->add(
                            "lines.{$index}.size_range_ids",
                            'Range ukuran harus milik brand BOM ini.',
                        );
                    }
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'date' => 'tanggal',
            'brand_id' => 'brand',
            'fg_item_id' => 'item FG',
            'revision' => 'revisi',
            'status' => 'status',
            'notes' => 'catatan',
            'lines' => 'baris material',
            'lines.*.item_id' => 'item material',
            'lines.*.qty_spk' => 'qty SPK',
            'lines.*.qty_msp' => 'qty MSP',
            'lines.*.lost_pct' => 'lost (%)',
            'lines.*.bsj_hfg' => 'BSJ/HFG',
            'lines.*.department_id' => 'departement',
            'lines.*.line_type' => 'tipe sizerun',
            'lines.*.size_range_ids' => 'range sizerun',
        ];
    }

    /**
     * Kode kategori item yang boleh dipakai sebagai baris material BOM.
     * Sumber: seeder MasterDataSeeder (MAT = Material, HFG = Hasil setengah jadi).
     *
     * @return array<int, string>
     */
    public static function lineCategories(): array
    {
        $codes = ItemCategory::query()
            ->whereIn('code', ['MAT', 'HFG'])
            ->pluck('code')
            ->all();

        return $codes === [] ? ['MAT', 'HFG'] : $codes;
    }
}
