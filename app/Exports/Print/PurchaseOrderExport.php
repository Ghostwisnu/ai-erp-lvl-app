<?php

namespace App\Exports\Print;

use App\Models\PurchaseOrder;
use App\Support\Print\PrintFormatter;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * PO.xlsx — SPESIFIKASI-CETAK.md bagian 8.3.
 *
 * Sheet 1 "PO": identitas + ringkasan nilai (label|nilai).
 * Sheet 2 "PO Items": 9 kolom, angka dengan format 0.### / #,##0.00; subtotal
 * dihitung dengan rumus (=E*F) supaya dapat diaudit, bukan nilai tempelan
 * (§8.3 ketentuan).
 */
class PurchaseOrderExport implements Export, WithMultipleSheets
{
    public function __construct(private readonly PurchaseOrder $po) {}

    /** @return array<int, ArraySheet> */
    public function sheets(): array
    {
        $po = $this->po->load([
            'supplier:id,supplier_code,supplier_name,address,phone,email,payment_term',
            'currency:id,code,name,symbol',
            'creator:id,name',
            'lines.item:id,item_code,description',
            'lines.unit:id,code,name',
            'lines.spkMsp:id,spk_msp_no',
            'lines.photos',
        ]);

        $currencyCode = $po->currency?->code ?? 'IDR';
        $heading = $po->po_no.' — Purchase Order ('.PrintFormatter::dateLong($po->date).')';

        $headerRows = [
            ['No. PO', $po->po_no],
            ['Tanggal', $po->date?->toDateString()],
            ['Supplier', $po->supplier?->supplier_name],
            ['Kode Supplier', $po->supplier?->supplier_code],
            ['Mata Uang', $currencyCode.' — '.($po->currency?->name ?? '')],
            ['Exchange Rate', (float) $po->exchange_rate],
            ['Terms of Payment', $po->payment_term ?: ($po->supplier?->payment_term ?: '')],
            ['Delivery Date', $po->delivery_date?->toDateString()],
            ['Status', strtoupper($po->status)],
            ['Subtotal', (float) $po->subtotal],
            ['PPN '.$po->tax_pct.'%', (float) $po->tax_amount],
            ['Total', (float) $po->total],
            ['Total (IDR)', (float) $po->total_idr],
            ['Terbilang', PrintFormatter::terbilang($po->total)],
            ['Dibuat oleh', $po->creator?->name ?? ''],
        ];

        // Subtotal per SPK (per §8.3 ringkasan).
        $perSpk = [];
        foreach ($po->lines as $line) {
            $key = $line->spkMsp?->spk_msp_no ?? 'Tanpa SPK';
            $perSpk[$key] = ($perSpk[$key] ?? 0) + (float) $line->subtotal;
        }
        foreach ($perSpk as $no => $sub) {
            $headerRows[] = ['Subtotal — '.$no, $sub];
        }

        $lineRows = $po->lines->values()->map(function ($line, $i) {
            return [
                $i + 1,
                $line->item?->item_code ?? '',
                $line->description_snapshot ?: ($line->item?->description ?? ''),
                $line->unit?->code ?? '',
                (float) $line->qty,
                (float) $line->price,
                null, // subtotal sebagai rumus =E{r}*F{r}, diisi lewat event
                $line->spkMsp?->spk_msp_no ?? '',
                $line->photos->isNotEmpty() ? $line->photos->pluck('original_name')->implode(', ') : '',
                $line->description_snapshot ?: '',
            ];
        })->all();

        $itemsSheet = new ArraySheet(
            title: 'PO Items',
            heading: $heading,
            columns: ['No', 'Item Code', 'Deskripsi', 'Unit', 'Qty MSP', 'Harga ('.$currencyCode.')', 'Subtotal ('.$currencyCode.')', 'SPK Asal', 'Foto / Material Ref', 'Delivery Note'],
            rows: $lineRows,
            formats: ['A' => '0', 'E' => '0.###', 'F' => '#,##0.00', 'G' => '#,##0.00'],
            widths: ['A' => 5, 'B' => 14, 'C' => 42, 'D' => 8, 'E' => 11, 'F' => 14, 'G' => 16, 'H' => 16, 'I' => 24, 'J' => 26],
        );

        // Rumus subtotal per baris (=E{r}*F{r}) — diisi setelah data ditulis.
        $itemsSheet->setFormulaColumn('G', 'E', 'F');

        return [
            new ArraySheet(
                title: 'PO',
                heading: $heading,
                columns: ['Label', 'Nilai'],
                rows: $headerRows,
                formats: ['B' => '#,##0.00'],
                widths: ['A' => 24, 'B' => 48],
            ),
            $itemsSheet,
        ];
    }
}
