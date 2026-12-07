<?php

namespace App\Exports\Print;

use App\Models\GoodsReceipt;
use App\Support\Print\PrintFormatter;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * GR.xlsx — SPESIFIKASI-CETAK.md bagian 8.4.
 *
 * Sheet "GR Header": identitas label|nilai.
 * Sheet "GR Lines": No, Item Code, Deskripsi, Unit, Qty Pesan, Qty Diterima,
 * Selisih, Kondisi, Catatan (kolom Kondisi diisi "—" karena data kondisi
 * belum tersedia di fase 3 — dicatat sebagai risiko).
 */
class GoodsReceiptExport implements Export, WithMultipleSheets
{
    public function __construct(private readonly GoodsReceipt $gr) {}

    /** @return array<int, ArraySheet> */
    public function sheets(): array
    {
        $gr = $this->gr->load([
            'po:id,po_no,status',
            'supplier:id,supplier_code,supplier_name',
            'creator:id,name',
            'lines.item:id,item_code,description',
            'lines.unit:id,code',
            'lines.poLine:id,qty',
        ]);

        $heading = $gr->gr_no.' — Goods Receipt ('.PrintFormatter::dateLong($gr->date).')';

        $headerRows = [
            ['No. GR', $gr->gr_no],
            ['Tanggal', $gr->date?->toDateString()],
            ['PO Dirujuk', $gr->po?->po_no ?? ''],
            ['Status PO', strtoupper((string) $gr->po?->status)],
            ['Supplier', $gr->supplier?->supplier_name ?? ''],
            ['Kode Supplier', $gr->supplier?->supplier_code ?? ''],
            ['Diterima Oleh', $gr->creator?->name ?? ''],
            ['Jumlah Baris', $gr->lines->count()],
            ['Catatan', $gr->notes ?? ''],
        ];

        $lineRows = $gr->lines->values()->map(fn ($line, $i) => [
            $i + 1,
            $line->item?->item_code ?? '',
            $line->item?->description ?? '',
            $line->unit?->code ?? '',
            (float) ($line->poLine?->qty ?? 0),
            (float) $line->qty_received,
            round((float) $line->qty_received - (float) ($line->poLine?->qty ?? 0), 3),
            '—',
            $line->notes ?? '',
        ])->all();

        return [
            new ArraySheet(
                title: 'GR Header',
                heading: $heading,
                columns: ['Label', 'Nilai'],
                rows: $headerRows,
                widths: ['A' => 22, 'B' => 46],
            ),
            new ArraySheet(
                title: 'GR Lines',
                heading: $heading,
                columns: ['No', 'Item Code', 'Deskripsi', 'Unit', 'Qty Pesan', 'Qty Diterima', 'Selisih', 'Kondisi', 'Catatan'],
                rows: $lineRows,
                formats: ['A' => '0', 'E' => '0.###', 'F' => '0.###', 'G' => '0.###'],
                widths: ['A' => 5, 'B' => 14, 'C' => 42, 'D' => 8, 'E' => 12, 'F' => 13, 'G' => 11, 'H' => 14, 'I' => 30],
            ),
        ];
    }
}
