<?php

namespace App\Exports\Print;

use App\Models\SpkMsp;
use App\Support\Print\PrintFormatter;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * SPK.xlsx — SPESIFIKASI-CETAK.md bagian 8.2.
 *
 * Satu kelas untuk kedua nilai (D1): sheet yang dibuat mengikuti $nilai.
 *   'spk'  → SPK Header, Size Run, Material SPK, Ringkasan
 *   'msp'  → SPK Header, Size Run, Material MSP, Ringkasan
 *   'both' → kelima sheet sekaligus (bentuk berkas pada spesifikasi §8.2)
 *
 * Semua qty dan nilai uang ditulis sebagai angka (float), bukan teks — aturan
 * §10 butir 3 dan §8.2 ketentuan header kolom wajib memuat mata uang.
 */
class SpkExport implements Export, WithMultipleSheets
{
    public function __construct(
        private readonly SpkMsp $spk,
        private readonly string $nilai = 'both',
    ) {}

    /** @return array<int, ArraySheet> */
    public function sheets(): array
    {
        $spk = $this->spk->load([
            'brand.sizeRuns' => fn ($q) => $q->orderBy('order'),
            'fgItem.category',
            'fgItem.unit',
            'bom:id,bom_no,revision,status,date',
            'sizes.sizeRun',
            'lines.item.category',
            'lines.item.unit',
            'lines.item.currency',
            'lines.department',
            'creator:id,name',
        ]);

        $heading = $spk->spk_msp_no.' — Surat Perintah Kerja ('.PrintFormatter::dateLong($spk->date).')';
        $sheets = [];

        // ---- Sheet: SPK Header ----
        $sheets[] = new ArraySheet(
            title: 'SPK Header',
            heading: $heading,
            columns: ['Label', 'Nilai'],
            rows: [
                ['No. SPK', $spk->spk_msp_no],
                ['Tanggal', $spk->date?->toDateString()],
                ['Brand', $spk->brand ? $spk->brand->name.' ('.$spk->brand->code.')' : ''],
                ['Item FG', $spk->fgItem?->item_code],
                ['Nama FG', $spk->fgItem?->description],
                ['BOM Dirujuk', $spk->bom?->bom_no],
                ['Revisi BOM', $spk->bom?->revision],
                ['Status', strtoupper($spk->status)],
                ['Total Size Run', (float) $spk->total_size_run],
                ['Jumlah baris material', $spk->lines->count()],
                ['Penyusun', $spk->creator?->name ?? ''],
                ['Catatan', $spk->notes ?? ''],
            ],
            formats: ['B' => '0.###'],
            widths: ['A' => 22, 'B' => 46],
        );

        // ---- Sheet: Size Run ----
        $sizeRows = $spk->sizes->values()->map(fn ($size) => [
            $size->sizeRun?->size_name ?? '',
            (float) $size->qty,
        ])->all();
        $sizeRows[] = ['Total Size Run', (float) $spk->total_size_run];

        $sheets[] = new ArraySheet(
            title: 'Size Run',
            heading: $heading,
            columns: ['Ukuran', 'Qty'],
            rows: $sizeRows,
            formats: ['B' => '0.###'],
            widths: ['A' => 10, 'B' => 12],
        );

        // ---- Sheet: Material SPK ----
        if (in_array($this->nilai, ['spk', 'both'], true)) {
            $rows = $spk->lines->values()->map(fn ($line, $i) => [
                $i + 1,
                $line->item?->item_code ?? '',
                $line->item?->description ?? '',
                $line->item?->category?->name ?? '',
                $line->item?->unit?->code ?? '',
                (float) $line->qty_spk_bom,
                empty($line->sizeRangeNames()) ? 'Semua ukuran' : implode('–', $line->sizeRangeNames()),
                (float) $line->lost_pct,
                (float) $line->total_spk,
                (float) $line->kebutuhan_spk,
            ])->all();

            $sheets[] = new ArraySheet(
                title: 'Material SPK',
                heading: $heading.' — nilai produksi',
                columns: ['No', 'Item Code', 'Deskripsi', 'Kategori', 'Unit', 'Qty/FG', 'Range Sizerun', 'Lost (%)', 'Total SPK', 'Kebutuhan (+lost)'],
                rows: $rows,
                formats: ['A' => '0', 'F' => '0.###', 'H' => '0', 'I' => '0.###', 'J' => '0.###'],
                widths: ['A' => 5, 'B' => 14, 'C' => 42, 'D' => 14, 'E' => 8, 'F' => 11, 'G' => 14, 'H' => 9, 'I' => 12, 'J' => 14],
            );
        }

        // ---- Sheet: Material MSP ----
        if (in_array($this->nilai, ['msp', 'both'], true)) {
            $currencyCode = 'IDR';
            $rows = $spk->lines->values()->map(function ($line, $i) use (&$currencyCode) {
                $price = (float) ($line->item?->price ?? 0);
                $currencyCode = $line->item?->currency?->code ?? $currencyCode;

                return [
                    $i + 1,
                    $line->item?->item_code ?? '',
                    $line->item?->description ?? '',
                    $line->item?->category?->name ?? '',
                    $line->item?->unit?->code ?? '',
                    (float) $line->qty_msp_bom,
                    empty($line->sizeRangeNames()) ? 'Semua ukuran' : implode('–', $line->sizeRangeNames()),
                    (float) $line->lost_pct,
                    (float) $line->total_msp,
                    $price,
                    round((float) $line->total_msp * $price, 2),
                    $currencyCode,
                ];
            })->all();

            $sheets[] = new ArraySheet(
                title: 'Material MSP',
                heading: $heading.' — nilai pembelian',
                columns: ['No', 'Item Code', 'Deskripsi', 'Kategori', 'Unit', 'Qty/FG MSP', 'Range Sizerun', 'Lost (%)', 'Total MSP', 'Harga Satuan ('.$currencyCode.')', 'Total Nilai ('.$currencyCode.')', 'Mata Uang'],
                rows: $rows,
                formats: ['A' => '0', 'F' => '0.###', 'H' => '0', 'I' => '0.###', 'J' => '#,##0.00', 'K' => '#,##0.00'],
                widths: ['A' => 5, 'B' => 14, 'C' => 42, 'D' => 14, 'E' => 8, 'F' => 12, 'G' => 14, 'H' => 9, 'I' => 12, 'J' => 14, 'K' => 16, 'L' => 10],
            );
        }

        // ---- Sheet: Ringkasan ----
        $currencyCode = 'IDR';
        $summaryRows = $spk->lines->values()->map(function ($line, $i) use (&$currencyCode) {
            $price = (float) ($line->item?->price ?? 0);
            $currencyCode = $line->item?->currency?->code ?? $currencyCode;
            $totalMsp = (float) $line->total_msp;

            return [
                $i + 1,
                $line->item?->item_code ?? '',
                $line->item?->description ?? '',
                (float) $line->total_spk,
                $totalMsp,
                round((float) $line->total_spk - $totalMsp, 3),
                round($totalMsp * $price, 2),
            ];
        })->all();

        $sheets[] = new ArraySheet(
            title: 'Ringkasan',
            heading: $heading.' — ringkasan SPK vs MSP',
            columns: ['No', 'Item Code', 'Deskripsi', 'Total SPK', 'Total MSP', 'Selisih', 'Total Nilai ('.$currencyCode.')'],
            rows: $summaryRows,
            formats: ['A' => '0', 'D' => '0.###', 'E' => '0.###', 'F' => '0.###', 'G' => '#,##0.00'],
            widths: ['A' => 5, 'B' => 14, 'C' => 42, 'D' => 12, 'E' => 12, 'F' => 12, 'G' => 16],
        );

        return $sheets;
    }
}
