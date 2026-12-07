<?php

namespace App\Services;

use App\Models\Bom;
use App\Models\BomLine;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Penyimpanan dokumen BOM (header + N baris + range sizerun khusus).
 *
 * Semua tulis dibungkus satu transaksi. Edit BOM **tidak** menyentuh
 * SPK/MSP yang sudah ada karena barisnya sudah disalin sebagai snapshot
 * (`spk_msp_lines`).
 */
class BomService
{
    public function __construct(private readonly DocumentNumberService $numbers) {}

    /**
     * @param  array<string, mixed>  $data  payload tervalidasi (BomRequest)
     */
    public function create(array $data): Bom
    {
        return DB::transaction(function () use ($data): Bom {
            $date = Carbon::parse($data['date']);

            $bom = Bom::create([
                'bom_no' => $this->numbers->nextBom($date),
                'date' => $date->toDateString(),
                'brand_id' => $data['brand_id'],
                'fg_item_id' => $data['fg_item_id'],
                'revision' => $data['revision'] ?? null,
                'status' => $data['status'] ?? 'draft',
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $this->syncLines($bom, $data['lines'] ?? []);

            return $bom->load('lines.sizeRanges');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Bom $bom, array $data): Bom
    {
        return DB::transaction(function () use ($bom, $data): Bom {
            $bom->update([
                'date' => Carbon::parse($data['date'])->toDateString(),
                'brand_id' => $data['brand_id'],
                'fg_item_id' => $data['fg_item_id'],
                'revision' => $data['revision'] ?? null,
                'status' => $data['status'] ?? 'draft',
                'notes' => $data['notes'] ?? null,
            ]);

            // Baris lama di-soft-delete lalu dibuat ulang: histori tetap ada,
            // range sizerun lama ikut terhapus bersama barisnya (cascade).
            $bom->lines()->get()->each(fn (BomLine $line) => $line->delete());

            $this->syncLines($bom, $data['lines'] ?? []);

            return $bom->load('lines.sizeRanges');
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function syncLines(Bom $bom, array $lines): void
    {
        foreach ($lines as $row) {
            /** @var BomLine $line */
            $line = $bom->lines()->create([
                'item_id' => $row['item_id'],
                'qty_spk' => $row['qty_spk'] ?? 0,
                'qty_msp' => $row['qty_msp'] ?? 0,
                'lost_pct' => $row['lost_pct'] ?? 0,
                'bsj_hfg' => $row['bsj_hfg'] ?? null,
                'note' => $row['note'] ?? null,
                'department_id' => $row['department_id'] ?? null,
                'line_type' => $row['line_type'] ?? 'normal',
            ]);

            if ($line->line_type === 'sizerun_khusus') {
                $ids = array_values(array_unique(array_map('intval', (array) ($row['size_range_ids'] ?? []))));
                $line->sizeRanges()->sync($ids);
            }
        }
    }
}
