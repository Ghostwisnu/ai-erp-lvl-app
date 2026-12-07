<?php

namespace App\Services;

/**
 * Kalkulator PO murni (tanpa DB) — mudah diuji.
 *
 * Semua nominal dibulatkan 2 desimal (kolom decimal(15,2)).
 */
class PoCalculator
{
    /**
     * Subtotal baris = qty × price (dibulatkan 2 desimal).
     */
    public static function lineSubtotal(float|string $qty, float|string $price): string
    {
        return number_format(round((float) $qty * (float) $price, 2), 2, '.', '');
    }

    /**
     * Total PO (mata uang PO) + konversi IDR dari kurs snapshot (D12).
     *
     * @return array{subtotal: string, tax_amount: string, total: string, total_idr: string}
     */
    public static function totals(float|string $subtotal, float|string $taxPct, float|string $exchangeRate): array
    {
        $subtotal = round((float) $subtotal, 2);
        $taxAmount = round($subtotal * (float) $taxPct / 100, 2);
        $total = round($subtotal + $taxAmount, 2);
        $totalIdr = round($total * (float) $exchangeRate, 2);

        return [
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'tax_amount' => number_format($taxAmount, 2, '.', ''),
            'total' => number_format($total, 2, '.', ''),
            'total_idr' => number_format($totalIdr, 2, '.', ''),
        ];
    }

    /**
     * Apakah transisi status diizinkan (D10)?
     */
    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, \App\Models\PurchaseOrder::TRANSITIONS[$from] ?? [], true);
    }
}
