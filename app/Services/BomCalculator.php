<?php

namespace App\Services;

/**
 * D2 — Rumus perhitungan kebutuhan material SPK/MSP.
 *
 * - total_size_run = Σ qty per size (qty per size diinput di header SPK/MSP).
 * - Material normal:        total = qty_bom × total_size_run.
 * - Material sizerun_khusus: total = qty_bom × Σ qty size yang masuk range
 *   material (BUKAN total_size_run keseluruhan).
 * - lost_pct: kebutuhan = total × (1 + lost_pct/100).
 * - D3: `bsj_hfg` TIDAK masuk rumus.
 *
 * Semua hasil dibulatkan ke 3 desimal agar identik dengan kolom decimal(15,3).
 */
class BomCalculator
{
    /**
     * Σ qty per size.
     *
     * @param  array<int|string, mixed>  $qtyBySizeRunId  [size_run_id => qty]
     */
    public static function totalSizeRun(array $qtyBySizeRunId): float
    {
        $sum = 0.0;
        foreach ($qtyBySizeRunId as $qty) {
            $sum += (float) $qty;
        }

        return round($sum, 3);
    }

    /**
     * Basis pengali suatu baris: total_size_run keseluruhan untuk material
     * normal, atau Σ qty size dalam range untuk sizerun_khusus.
     *
     * @param  array<int|string, mixed>  $qtyBySizeRunId
     * @param  array<int|string, int|string>  $rangeSizeRunIds
     */
    public static function lineBasis(string $lineType, array $qtyBySizeRunId, array $rangeSizeRunIds): float
    {
        if ($lineType === 'sizerun_khusus') {
            $sum = 0.0;
            foreach ($rangeSizeRunIds as $sizeRunId) {
                $sum += (float) ($qtyBySizeRunId[$sizeRunId] ?? 0);
            }

            return round($sum, 3);
        }

        return self::totalSizeRun($qtyBySizeRunId);
    }

    /**
     * Hitung total & kebutuhan satu baris material.
     *
     * @return array{total_spk: float, total_msp: float, kebutuhan_spk: float, kebutuhan_msp: float}
     */
    public static function lineTotals(float $qtySpkBom, float $qtyMspBom, float $lostPct, float $basis): array
    {
        $totalSpk = round($qtySpkBom * $basis, 3);
        $totalMsp = round($qtyMspBom * $basis, 3);

        return [
            'total_spk' => $totalSpk,
            'total_msp' => $totalMsp,
            'kebutuhan_spk' => round($totalSpk * (1 + $lostPct / 100), 3),
            'kebutuhan_msp' => round($totalMsp * (1 + $lostPct / 100), 3),
        ];
    }

    /**
     * Payload baris hasil hitung (dipakai preview & snapshot SPK).
     *
     * @param  array<int|string, mixed>  $qtyBySizeRunId
     * @param  array<int|string, int|string>  $rangeSizeRunIds
     * @return array<string, mixed>
     */
    public static function computeLine(
        string $lineType,
        float $qtySpkBom,
        float $qtyMspBom,
        float $lostPct,
        array $qtyBySizeRunId,
        array $rangeSizeRunIds,
        float $totalSizeRun,
    ): array {
        $basis = self::lineBasis($lineType, $qtyBySizeRunId, $rangeSizeRunIds);

        return array_merge([
            'line_type' => $lineType,
            'qty_spk_bom' => $qtySpkBom,
            'qty_msp_bom' => $qtyMspBom,
            'lost_pct' => $lostPct,
            'total_size_run' => $totalSizeRun,
            'basis' => $basis,
        ], self::lineTotals($qtySpkBom, $qtyMspBom, $lostPct, $basis));
    }
}
