<?php

namespace App\Exports\Print;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithFreezePane;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Satu sheet Excel yang disusun manual (Fase 4).
 *
 * Tata letak mengikuti SPESIFIKASI-CETAK.md bagian 8:
 *   baris 1 = judul dokumen, baris 2 = header kolom, baris 3 = freeze pane,
 *   baris 3+ = data dengan format sel angka (bukan teks berformat).
 *
 * Kelas ini generik supaya semua dokumen (BOM/SPK/PO/GR/stok/master) memakai
 * aturan visual yang sama dan tidak ada format yang berbeda-beda per ekspor.
 */
class ArraySheet implements FromArray, WithColumnFormatting, WithColumnWidths, WithEvents, WithFreezePane, WithTitle
{
    /**
     * @param  string  $title  Judul sheet (maks 31 karakter, tanpa karakter terlarang)
     * @param  string  $heading  Baris 1: judul dokumen, mis. "BOM/2612/0001 — BILL OF MATERIAL"
     * @param  array<int, string>  $columns  Baris 2: header kolom
     * @param  array<int, array<int, mixed>>  $rows  Baris data (nilai angka tetap float/int)
     * @param  array<string, string>  $formats  Format per kolom, mis. ['F' => '0.###']
     * @param  array<string, float|int>  $widths  Lebar per kolom, mis. ['A' => 5]
     */
    public function __construct(
        private readonly string $title,
        private readonly string $heading,
        private readonly array $columns,
        private readonly array $rows,
        private readonly array $formats = [],
        private readonly array $widths = [],
    ) {
        $this->lastDataRow = count($rows) + 2; // baris 1 judul + baris 2 header
    }

    private readonly int $lastDataRow;

    /** @var array<int, array{0: string, 1: string, 2: string}> kolom rumus: target, faktor kiri, faktor kanan */
    private array $formulas = [];

    /**
     * Tulis kolom sebagai rumus perkalian antar dua kolom (mis. subtotal = qty × harga).
     * Rumus dipakai agar nilai dapat diaudit di Excel, bukan hasil tempelan.
     */
    public function setFormulaColumn(string $targetColumn, string $leftColumn, string $rightColumn): static
    {
        $this->formulas[] = [$targetColumn, $leftColumn, $rightColumn];

        return $this;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function array(): array
    {
        $rows = [];

        // Baris 1: judul dokumen (boleh kosong → header tetap di baris 2).
        $rows[] = array_merge([$this->heading], array_fill(0, max(0, count($this->columns) - 1), ''));

        // Baris 2: header kolom.
        $rows[] = $this->columns;

        // Baris 3+: data.
        foreach ($this->rows as $row) {
            $rows[] = array_values($row);
        }

        return $rows;
    }

    /** Freeze di baris 3 supaya judul + header tetap terlihat saat digulir. */
    public function freezePane(): string
    {
        return 'A3';
    }

    /** @return array<string, string> */
    public function columnFormats(): array
    {
        return $this->formats;
    }

    /** @return array<string, float|int> */
    public function columnWidths(): array
    {
        return $this->widths;
    }

    /** @return array<string, callable> */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastColumn = $sheet->getHighestColumn();
                $lastRow = $sheet->getHighestRow();

                // Judul: tebal, 11pt, merge selebar tabel.
                $sheet->mergeCells("A1:{$lastColumn}1");
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(11);
                $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                // Header kolom: latar abu, tebal, garis penuh (tetap terbaca saat dicetak hitam-putih).
                $sheet->getStyle("A2:{$lastColumn}2")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DFE3E7']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);

                $sheet->getStyle("A2:{$lastColumn}{$lastRow}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '4A4A4A']]],
                ]);

                // Kolom rumus (mis. subtotal = qty × harga) — ditulis per baris data.
                foreach ($this->formulas as [$target, $left, $right]) {
                    for ($row = 3; $row <= $this->lastDataRow; $row++) {
                        $sheet->setCellValue("{$target}{$row}", "={$left}{$row}*{$right}{$row}");
                    }
                }

                // Print titles: ulang baris 1-2 di setiap halaman cetak.
                $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 2);
            },
        ];
    }
}
