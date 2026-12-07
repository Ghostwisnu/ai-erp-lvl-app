<?php

namespace App\Exports\Print;

use App\Models\Bom;
use App\Support\Print\PrintFormatter;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * BOM.xlsx — SPESIFIKASI-CETAK.md bagian 8.1.
 *
 * Sheet 1 "BOM Header": dua kolom label|nilai.
 * Sheet 2 "BOM Lines": 12 kolom, qty bertipe angka dengan format 0.###.
 */
class BomExport implements Export, WithMultipleSheets
{
    public function __construct(private readonly Bom $bom) {}

    /** @return array<int, ArraySheet> */
    public function sheets(): array
    {
        $bom = $this->bom->load([
            'brand.sizeRuns' => fn ($q) => $q->orderBy('order'),
            'fgItem.category',
            'fgItem.unit',
            'lines.item.category',
            'lines.item.unit',
            'lines.department',
            'lines.sizeRanges' => fn ($q) => $q->orderBy('order'),
            'creator:id,name',
        ]);

        $heading = $bom->bom_no.' — Bill of Material ('.PrintFormatter::dateLong($bom->date).')';

        $headerRows = [
            ['No. BOM', $bom->bom_no],
            ['Tanggal', $bom->date?->toDateString()],
            ['Brand', $bom->brand ? $bom->brand->name.' ('.$bom->brand->code.')' : ''],
            ['Item FG', $bom->fgItem?->item_code],
            ['Nama FG', $bom->fgItem?->description],
            ['Kategori FG', $bom->fgItem?->category?->name],
            ['Satuan Jual', $bom->fgItem?->unit?->code],
            ['Revisi', 'Rev. '.($bom->revision ?? '0')],
            ['Status', strtoupper($bom->status)],
            ['Disusun oleh', $bom->creator?->name ?? ''],
            ['Jumlah baris', $bom->lines->count()],
            ['Catatan', $bom->notes ?? ''],
        ];

        $lineRows = $bom->lines->values()->map(fn ($line, $i) => [
            $i + 1,
            $line->item?->item_code ?? '',
            $line->item?->description ?? '',
            $line->item?->category?->name ?? '',
            $line->item?->unit?->code ?? '',
            (float) $line->qty_spk,
            (float) $line->qty_msp,
            (float) $line->lost_pct,
            $line->sizeRanges->isNotEmpty() ? $line->sizeRanges->pluck('size_name')->implode('–') : '—',
            $line->bsj_hfg !== null ? (float) $line->bsj_hfg : '',
            $line->department?->name ?? '',
            $line->note ?? '',
        ])->all();

        return [
            new ArraySheet(
                title: 'BOM Header',
                heading: $heading,
                columns: ['Label', 'Nilai'],
                rows: $headerRows,
                formats: [],
                widths: ['A' => 22, 'B' => 46],
            ),
            new ArraySheet(
                title: 'BOM Lines',
                heading: $heading,
                columns: ['No', 'Item Code', 'Deskripsi', 'Kategori', 'Unit', 'Qty SPK', 'Qty MSP', 'Lost (%)', 'Range Sizerun', 'BSJ/HFG', 'Departement', 'Note'],
                rows: $lineRows,
                formats: ['A' => '0', 'F' => '0.###', 'G' => '0.###', 'H' => '0', 'J' => '0.###'],
                widths: ['A' => 5, 'B' => 14, 'C' => 42, 'D' => 14, 'E' => 8, 'F' => 11, 'G' => 11, 'H' => 9, 'I' => 14, 'J' => 10, 'K' => 16, 'L' => 34],
            ),
        ];
    }
}
