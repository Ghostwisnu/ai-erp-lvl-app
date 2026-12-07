<?php

namespace App\Exports\Print;

use App\Models\Item;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Support\Print\PrintFormatter;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * STOK.xlsx — SPESIFIKASI-CETAK.md bagian 8.4.
 *
 * Untuk satu item (kartu stok): sheet "Stok" (posisi stok saat ini) dan
 * "Movements" (mutasi pada rentang tanggal). Bila dipanggil tanpa item,
 * semua stok diekspor (dipakai halaman daftar stok).
 */
class StockExport implements Export, WithMultipleSheets
{
    public function __construct(
        private readonly ?Item $item = null,
        private readonly ?string $from = null,
        private readonly ?string $to = null,
    ) {}

    /** @return array<int, ArraySheet> */
    public function sheets(): array
    {
        $heading = $this->item
            ? $this->item->item_code.' — Kartu Stok'
            : 'Daftar Stok Seluruh Item';

        // ---- Sheet: Stok ----
        if ($this->item !== null) {
            $stock = Stock::query()->where('item_id', $this->item->id)->first();
            $stockRows = [[
                $this->item->item_code,
                $this->item->description,
                $this->item->unit?->code ?? '',
                (float) ($stock?->qty_on_hand ?? 0),
                (float) ($stock?->qty_reserved ?? 0),
                (float) $this->item->min_stock,
                (float) $this->item->min_stock,
                ((float) ($stock?->qty_on_hand ?? 0)) < ((float) $this->item->min_stock) ? 'Di bawah min' : 'Normal',
            ]];
        } else {
            $stockRows = Stock::query()
                ->with(['item:id,item_code,description,unit_id,min_stock', 'item.unit:id,code'])
                ->orderBy('item_id')
                ->get()
                ->map(fn (Stock $stock) => [
                    $stock->item?->item_code ?? '',
                    $stock->item?->description ?? '',
                    $stock->item?->unit?->code ?? '',
                    (float) $stock->qty_on_hand,
                    (float) $stock->qty_reserved,
                    (float) ($stock->item?->min_stock ?? 0),
                    (float) ($stock->item?->min_stock ?? 0),
                    ((float) $stock->qty_on_hand) < ((float) ($stock->item?->min_stock ?? 0)) ? 'Di bawah min' : 'Normal',
                ])->all();
        }

        // ---- Sheet: Movements ----
        $movementQuery = StockMovement::query()
            ->with(['item:id,item_code,description', 'creator:id,name'])
            ->when($this->item, fn ($q) => $q->where('item_id', $this->item->id))
            ->when($this->from, fn ($q) => $q->whereDate('movement_date', '>=', $this->from))
            ->when($this->to, fn ($q) => $q->whereDate('movement_date', '<=', $this->to))
            ->orderBy('movement_date')
            ->orderBy('id');

        $movementRows = $movementQuery->get()->map(fn (StockMovement $m) => [
            $m->movement_date?->format('d/m/Y') ?? '',
            $m->item?->item_code ?? '',
            $m->ref_type,
            (float) $m->qty_in,
            (float) $m->qty_out,
            (float) $m->balance_after,
            $m->ref_type,
            $m->ref_id ? (string) $m->ref_id : '',
            $m->creator?->name ?? '',
        ])->all();

        return [
            new ArraySheet(
                title: 'Stok',
                heading: $heading.($this->from || $this->to ? ' — periode '.$this->from.' s/d '.$this->to : ''),
                columns: ['Item Code', 'Deskripsi', 'Unit', 'On Hand', 'Reserved', 'Min Stock', 'Reorder Point', 'Status'],
                rows: $stockRows,
                formats: ['D' => '0.###', 'E' => '0.###', 'F' => '0.###', 'G' => '0.###'],
                widths: ['A' => 14, 'B' => 42, 'C' => 8, 'D' => 12, 'E' => 12, 'F' => 11, 'G' => 13, 'H' => 12],
            ),
            new ArraySheet(
                title: 'Movements',
                heading: $heading,
                columns: ['Tanggal', 'Item Code', 'Tipe', 'Qty In', 'Qty Out', 'Balance After', 'Ref Type', 'Ref No', 'Oleh'],
                rows: $movementRows,
                formats: ['D' => '0.###', 'E' => '0.###', 'F' => '0.###'],
                widths: ['A' => 12, 'B' => 14, 'C' => 12, 'D' => 11, 'E' => 11, 'F' => 13, 'G' => 10, 'H' => 16, 'I' => 16],
            ),
        ];
    }
}
