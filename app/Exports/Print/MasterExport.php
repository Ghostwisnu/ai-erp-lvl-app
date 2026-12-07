<?php

namespace App\Exports\Print;

use App\Support\Print\PrintFormatter;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Ekspor daftar data master generik (8 entitas fase 1).
 *
 * Kolom diambil dari config('print.master.{key}.columns') supaya PDF dan Excel
 * selalu memakai definisi kolom yang sama (satu sumber kebenaran).
 */
class MasterExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $columns
     * @param  iterable<Model>  $rows
     */
    public function __construct(
        private readonly string $label,
        private readonly array $columns,
        private readonly iterable $rows,
    ) {}

    /** @return array<int, ArraySheet> */
    public function sheets(): array
    {
        $rows = [];
        $index = 1;

        foreach ($this->rows as $row) {
            $line = [$index++];

            foreach ($this->columns as [$colLabel, $key, $type]) {
                $raw = data_get($row, $key);

                $line[] = match ($type) {
                    'bool' => $raw ? 'Ya' : 'Tidak',
                    'money' => (float) $raw,
                    'qty' => (float) $raw,
                    'date' => $raw ? PrintFormatter::dateLong($raw) : '',
                    default => (string) ($raw ?? ''),
                };
            }

            $rows[] = $line;
        }

        // Format kolom mengikuti tipe pada config.
        $formats = [];
        $widths = ['A' => 5];
        $columnIndex = 'B';

        foreach ($this->columns as [$colLabel, $key, $type]) {
            $formats[$columnIndex] = match ($type) {
                'money' => '#,##0.00',
                'qty' => '0.###',
                default => '@',
            };
            $widths[$columnIndex] = match ($type) {
                'money' => 16,
                'qty' => 12,
                'bool' => 9,
                default => min(42, max(14, mb_strlen($colLabel) + 6)),
            };
            $columnIndex++;
        }

        $headers = array_merge(['No'], array_map(fn ($c) => $c[0], $this->columns));

        return [
            new ArraySheet(
                title: mb_substr($this->label, 0, 31),
                heading: 'Daftar '.$this->label.' — dicetak '.PrintFormatter::dateLong(now()),
                columns: $headers,
                rows: $rows,
                formats: $formats,
                widths: $widths,
            ),
        ];
    }
}
