<?php

namespace App\Http\Requests\Admin;

use App\Models\Bom;
use App\Models\SizeRun;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

/**
 * Validasi pembuatan / perubahan SPK-MSP.
 *
 * - `bom_id` harus BOM yang ada (bukan terhapus).
 * - `sizes.*.size_run_id` harus milik brand BOM tersebut (D4).
 * - qty per size ≥ 0; total_size_run dihitung server, bukan dari client.
 */
class SpkMspRequest extends MasterDataFormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'bom_id' => ['required', 'integer', Rule::exists('boms', 'id')->whereNull('deleted_at')],
            'date' => ['required', 'date'],
            'status' => ['required', 'in:draft,approved'],
            'notes' => ['nullable', 'string'],

            'sizes' => ['required', 'array', 'min:1'],
            'sizes.*.size_run_id' => ['required', 'integer', 'distinct', Rule::exists('size_runs', 'id')],
            'sizes.*.qty' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $bomId = (int) $this->input('bom_id');
                $bom = $bomId > 0 ? Bom::query()->find($bomId) : null;

                if ($bom === null) {
                    return; // ditangani rule exists
                }

                $ids = array_values(array_filter(array_map(
                    static fn ($row) => (int) ($row['size_run_id'] ?? 0),
                    (array) $this->input('sizes', []),
                )));

                if ($ids === []) {
                    return;
                }

                $owned = SizeRun::query()
                    ->whereIn('id', $ids)
                    ->where('brand_id', $bom->brand_id)
                    ->count();

                if ($owned !== count(array_unique($ids))) {
                    $validator->errors()->add(
                        'sizes',
                        'Ukuran (size run) harus milik brand BOM yang dipilih.',
                    );
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'bom_id' => 'BOM',
            'date' => 'tanggal',
            'status' => 'status',
            'notes' => 'catatan',
            'sizes' => 'size run',
            'sizes.*.size_run_id' => 'ukuran',
            'sizes.*.qty' => 'qty per ukuran',
        ];
    }
}
