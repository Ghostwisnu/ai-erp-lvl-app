<?php

use App\Services\BomCalculator;

/**
 * D2 — verifikasi rumus murni memakai contoh angka PRD-lite bagian 5.2
 * (FG "Kaos Polo Pria", size run S=10 M=15 L=12 XL=8 → total 45).
 */
it('menghitung total size run dari qty per size', function () {
    // Map key = size_run_id → qty; Σ qty = total_size_run.
    expect(BomCalculator::totalSizeRun([1 => 10, 2 => 15, 3 => 12, 4 => 8]))->toBe(45.0)
        ->and(BomCalculator::totalSizeRun([]))->toBe(0.0)
        ->and(BomCalculator::totalSizeRun([1 => '10', 2 => '15', 3 => '12', 4 => '8']))->toBe(45.0);
});

it('memakai total size run keseluruhan untuk material normal', function () {
    // Map key = size_run_id (1=S, 2=M, 3=L, 4=XL).
    $qty = [1 => 10, 2 => 15, 3 => 12, 4 => 8];

    expect(BomCalculator::lineBasis('normal', $qty, []))->toBe(45.0);
});

it('memakai jumlah qty size dalam range untuk material sizerun khusus', function () {
    // Map key = size_run_id (1=S, 2=M, 3=L, 4=XL).
    $qty = [1 => 10, 2 => 15, 3 => 12, 4 => 8];

    // Material 4: range M–L (id 2,3) → 15 + 12 = 27 (bukan 45).
    expect(BomCalculator::lineBasis('sizerun_khusus', $qty, [2, 3]))->toBe(27.0)
        // Material 5: range L–XL (id 3,4) → 12 + 8 = 20.
        ->and(BomCalculator::lineBasis('sizerun_khusus', $qty, [3, 4]))->toBe(20.0)
        // Size yang tidak ada di size run SPK dihitung 0.
        ->and(BomCalculator::lineBasis('sizerun_khusus', $qty, [3, 99]))->toBe(12.0);
});

it('menghitung total dan kebutuhan dengan lost persen (contoh PRD 5.2)', function (float $qtySpk, float $qtyMsp, float $lost, float $basis, array $expected) {
    expect(BomCalculator::lineTotals($qtySpk, $qtyMsp, $lost, $basis))->toBe($expected);
})->with([
    // Material 1 — Fabric Utama: 1,20 × 45 | 1,10 × 45 | lost 5%.
    [1.20, 1.10, 5.0, 45.0, ['total_spk' => 54.0, 'total_msp' => 49.5, 'kebutuhan_spk' => 56.7, 'kebutuhan_msp' => 51.975]],
    // Material 2 — Fabric Rib: 0,10 × 45 | 0,09 × 45 | lost 3%.
    [0.10, 0.09, 3.0, 45.0, ['total_spk' => 4.5, 'total_msp' => 4.05, 'kebutuhan_spk' => 4.635, 'kebutuhan_msp' => 4.172]],
    // Material 3 — Benang: 0,05 × 45 | 0,045 × 45 | lost 0%.
    [0.05, 0.045, 0.0, 45.0, ['total_spk' => 2.25, 'total_msp' => 2.025, 'kebutuhan_spk' => 2.25, 'kebutuhan_msp' => 2.025]],
    // Material 4 — Bordir (sizerun khusus M–L, basis 27): 1 × 27 | lost 0%.
    [1.0, 1.0, 0.0, 27.0, ['total_spk' => 27.0, 'total_msp' => 27.0, 'kebutuhan_spk' => 27.0, 'kebutuhan_msp' => 27.0]],
    // Material 5 — Kancing (sizerun khusus L–XL, basis 20): 2 × 20 | 1,80 × 20 | lost 2%.
    [2.0, 1.80, 2.0, 20.0, ['total_spk' => 40.0, 'total_msp' => 36.0, 'kebutuhan_spk' => 40.8, 'kebutuhan_msp' => 36.72]],
]);

it('tidak memasukkan bsj/hfg ke rumus (D3)', function () {
    // bsj_hfg hanya kolom tampilan; lineTotals tidak punya parameter bsj sama sekali.
    $totals = BomCalculator::lineTotals(2.0, 1.0, 10.0, 100.0);

    expect($totals)->toBe([
        'total_spk' => 200.0,
        'total_msp' => 100.0,
        'kebutuhan_spk' => 220.0,
        'kebutuhan_msp' => 110.0,
    ]);
});
