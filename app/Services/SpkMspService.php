<?php

namespace App\Services;

use App\Models\Bom;
use App\Models\SpkMsp;
use App\Models\SpkMspLine;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pembuatan & perhitungan SPK/MSP (D2 + snapshot FREEZE #1).
 *
 * - `createFromBom()`: menyalin seluruh `bom_lines` ke `spk_msp_lines` dan
 *   menghitung total/kebutuhan dari size run yang diinput.
 * - `recalculate()`: menghitung ulang memakai NILAI SNAPSHOT yang tersimpan di
 *   `spk_msp_lines` (bukan dari BOM terbaru), sehingga BOM yang sudah diedit
 *   tidak bisa mengubah dokumen ini.
 */
class SpkMspService
{
    public function __construct(private readonly DocumentNumberService $numbers) {}

    /**
     * Buat dokumen SPK/MSP baru dari BOM.
     *
     * @param  array{bom_id:int, date:string, status?:string, notes?:string|null}  $data
     * @param  array<int, array{size_run_id:int|string, qty:int|string|float}>  $sizePayload
     */
    public function createFromBom(array $data, array $sizePayload): SpkMsp
    {
        return DB::transaction(function () use ($data, $sizePayload): SpkMsp {
            /** @var Bom $bom */
            $bom = Bom::query()
                ->with(['lines.sizeRanges'])
                ->findOrFail($data['bom_id']);

            $qtyBySize = self::qtyMap($sizePayload);
            $totalSizeRun = BomCalculator::totalSizeRun($qtyBySize);
            $date = Carbon::parse($data['date']);

            $spk = SpkMsp::create([
                'spk_msp_no' => $this->numbers->nextSpkMsp($date),
                'date' => $date->toDateString(),
                'bom_id' => $bom->id,
                'brand_id' => $bom->brand_id,
                'fg_item_id' => $bom->fg_item_id,
                'status' => $data['status'] ?? 'draft',
                'total_size_run' => $totalSizeRun,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $this->writeSizes($spk, $qtyBySize);
            $this->snapshotLines($spk, $bom, $qtyBySize, $totalSizeRun);

            return $spk;
        });
    }

    /**
     * Hitung ulang SPK/MSP dari nilai snapshot yang sudah tersimpan
     * (bukan membaca BOM terbaru).
     *
     * @param  array<int, array{size_run_id:int|string, qty:int|string|float}>  $sizePayload
     */
    public function recalculate(SpkMsp $spk, array $sizePayload): SpkMsp
    {
        return DB::transaction(function () use ($spk, $sizePayload): SpkMsp {
            $qtyBySize = self::qtyMap($sizePayload);
            $totalSizeRun = BomCalculator::totalSizeRun($qtyBySize);

            $spk->forceFill(['total_size_run' => $totalSizeRun])->save();
            $this->writeSizes($spk, $qtyBySize);

            foreach ($spk->lines()->get() as $line) {
                /** @var SpkMspLine $line */
                $totals = BomCalculator::lineTotals(
                    (float) $line->qty_spk_bom,
                    (float) $line->qty_msp_bom,
                    (float) $line->lost_pct,
                    BomCalculator::lineBasis($line->line_type, $qtyBySize, self::rangeIdsOf($line)),
                );

                $line->update($totals);
            }

            return $spk->refresh();
        });
    }

    /**
     * Preview hitungan (tanpa menyimpan dokumen) — dipakai UI untuk menampilkan
     * baris material sebelum SPK disimpan.
     *
     * @param  array<int, array{size_run_id:int|string, qty:int|string|float}>  $sizePayload
     * @return array{total_size_run: float, lines: array<int, array<string, mixed>>}
     */
    public function preview(Bom $bom, array $sizePayload): array
    {
        $bom->loadMissing(['lines.item.unit', 'lines.sizeRanges']);

        $qtyBySize = self::qtyMap($sizePayload);
        $totalSizeRun = BomCalculator::totalSizeRun($qtyBySize);

        $lines = [];
        foreach ($bom->lines as $line) {
            $rangeIds = $line->sizeRanges->pluck('id')->all();

            $lines[] = array_merge(BomCalculator::computeLine(
                (string) $line->line_type,
                (float) $line->qty_spk,
                (float) $line->qty_msp,
                (float) $line->lost_pct,
                $qtyBySize,
                $rangeIds,
                $totalSizeRun,
            ), [
                'item_id' => $line->item_id,
                'item_code' => $line->item->item_code ?? null,
                'item_description' => $line->item->description ?? null,
                'unit_code' => $line->item->unit->code ?? null,
                'department_id' => $line->department_id,
                'bsj_hfg' => $line->bsj_hfg,
                'note' => $line->note,
                'size_range' => self::rangeLabels($bom, $rangeIds),
            ]);
        }

        return ['total_size_run' => $totalSizeRun, 'lines' => $lines];
    }

    /**
     * Normalisasi payload size run menjadi [size_run_id => qty].
     *
     * @param  array<int, array{size_run_id:int|string, qty:int|string|float}>  $sizePayload
     * @return array<int, float>
     */
    public static function qtyMap(array $sizePayload): array
    {
        $map = [];
        foreach ($sizePayload as $row) {
            $sizeRunId = (int) ($row['size_run_id'] ?? 0);
            if ($sizeRunId <= 0) {
                continue;
            }
            $map[$sizeRunId] = (float) ($row['qty'] ?? 0);
        }

        return $map;
    }

    /**
     * id size_run yang masuk range material sizerun_khusus (dari snapshot).
     *
     * @return array<int, int>
     */
    public static function rangeIdsOf(SpkMspLine $line): array
    {
        return array_map('intval', $line->sizeRangeIds());
    }

    /**
     * Tulis ulang size run SPK (fisik, bukan soft delete: tabel tanpa deleted_at).
     *
     * @param  array<int, float>  $qtyBySize
     */
    private function writeSizes(SpkMsp $spk, array $qtyBySize): void
    {
        $spk->sizes()->delete();

        foreach ($qtyBySize as $sizeRunId => $qty) {
            $spk->sizes()->create([
                'size_run_id' => $sizeRunId,
                'qty' => $qty,
            ]);
        }
    }

    /**
     * FREEZE #1 — salin seluruh bom_lines ke spk_msp_lines + hitung D2.
     *
     * @param  array<int, float>  $qtyBySize
     */
    private function snapshotLines(SpkMsp $spk, Bom $bom, array $qtyBySize, float $totalSizeRun): void
    {
        foreach ($bom->lines as $line) {
            $rangeIds = $line->sizeRanges->pluck('id')->all();
            $totals = BomCalculator::lineTotals(
                (float) $line->qty_spk,
                (float) $line->qty_msp,
                (float) $line->lost_pct,
                BomCalculator::lineBasis((string) $line->line_type, $qtyBySize, $rangeIds),
            );

            $snapshot = null;
            if ($line->line_type === 'sizerun_khusus') {
                $snapshot = json_encode([
                    'size_run_ids' => array_values(array_map('intval', $rangeIds)),
                    'size_names' => $line->sizeRanges->pluck('size_name')->values()->all(),
                ], JSON_UNESCAPED_UNICODE) ?: null;
            }

            $spk->lines()->create(array_merge($totals, [
                'item_id' => $line->item_id,
                'department_id' => $line->department_id,
                'line_type' => $line->line_type,
                'qty_spk_bom' => $line->qty_spk,
                'qty_msp_bom' => $line->qty_msp,
                'lost_pct' => $line->lost_pct,
                'bsj_hfg' => $line->bsj_hfg,
                'note' => $line->note,
                'size_range_snapshot' => $snapshot,
            ]));
        }
    }

    /**
     * Label nama ukuran untuk sebuah daftar size_run id.
     *
     * @param  array<int, int>  $rangeIds
     * @return array<int, string>
     */
    private static function rangeLabels(Bom $bom, array $rangeIds): array
    {
        if ($rangeIds === []) {
            return [];
        }

        return $bom->brand->sizeRuns
            ->whereIn('id', $rangeIds)
            ->sortBy('order')
            ->pluck('size_name')
            ->values()
            ->all();
    }
}
