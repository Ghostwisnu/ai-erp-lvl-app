<?php

namespace App\Http\Controllers\Admin;

use App\Models\Item;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Inventory: daftar stok + kartu stok (D13).
 *
 * - `index()`: qty_on_hand, qty_reserved, min_stock (dari items.min_stock) +
 *   alert bila on hand < min stock. Qty TIDAK dijumlah lintas satuan (D18).
 * - `card()`: kartu stok per item = daftar stock_movements berurutan + saldo.
 */
class StockController extends BaseAdminController
{
    /** @return Responsable|Response */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value() ?: null;
        $onlyLow = $request->boolean('low');

        $stocks = Stock::query()
            ->with(['item:id,item_code,description,unit_id,min_stock,is_active', 'item.unit:id,code,name'])
            ->when($search, fn ($query) => $query->whereHas('item', fn ($item) => $item
                ->where('item_code', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->orderBy('item_id')
            ->get()
            ->map(fn (Stock $stock) => $this->stockRow($stock))
            ->when($onlyLow, fn ($rows) => $rows->filter(fn ($row) => $row['is_low'])->values())
            ->values();

        return $this->renderAdminPage('Admin/Stocks/Index', [
            'stocks' => $stocks->all(),
            'summary' => [
                'total_items' => $stocks->count(),
                'low_count' => $stocks->where('is_low', true)->count(),
            ],
            'filters' => ['search' => $search, 'low' => $onlyLow],
        ]);
    }

    /**
     * Kartu stok per item (opsional filter tanggal).
     *
     * @return Responsable|Response
     */
    public function card(Request $request)
    {
        $itemId = $request->integer('item_id') ?: null;
        $from = $request->string('from')->trim()->value() ?: null;
        $to = $request->string('to')->trim()->value() ?: null;

        $item = $itemId
            ? Item::query()->with(['unit:id,code,name'])->find($itemId)
            : null;

        $movements = [];
        $openingBalance = 0.0;

        if ($item !== null) {
            $baseQuery = StockMovement::query()->where('item_id', $item->id);

            // Saldo awal = saldo sebelum `from` (dari movement terakhir sebelum rentang).
            if ($from !== null) {
                $openingBalance = (float) (clone $baseQuery)
                    ->whereDate('movement_date', '<', $from)
                    ->orderByDesc('movement_date')
                    ->orderByDesc('id')
                    ->value('balance_after') ?? 0;
            }

            $movements = (clone $baseQuery)
                ->with(['creator:id,name'])
                ->when($from, fn ($q) => $q->whereDate('movement_date', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('movement_date', '<=', $to))
                ->orderBy('movement_date')
                ->orderBy('id')
                ->get()
                ->map(fn (StockMovement $movement) => [
                    'id' => $movement->id,
                    'movement_date' => $movement->movement_date?->toDateString(),
                    'ref_type' => $movement->ref_type,
                    'ref_id' => $movement->ref_id,
                    'qty_in' => $movement->qty_in,
                    'qty_out' => $movement->qty_out,
                    'balance_after' => $movement->balance_after,
                    'notes' => $movement->notes,
                    'created_by_name' => $movement->creator?->name,
                ])->all();
        }

        return $this->renderAdminPage('Admin/Stocks/Card', [
            'items' => $this->itemOptions(),
            'selected_item_id' => $itemId,
            'selected_item' => $item ? [
                'id' => $item->id,
                'item_code' => $item->item_code,
                'description' => $item->description,
                'unit_code' => $item->unit?->code,
                'min_stock' => $item->min_stock,
                'qty_on_hand' => (float) (Stock::query()->where('item_id', $item->id)->value('qty_on_hand') ?? 0),
            ] : null,
            'opening_balance' => $openingBalance,
            'movements' => $movements,
            'filters' => ['from' => $from, 'to' => $to],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function stockRow(Stock $stock): array
    {
        $onHand = (float) $stock->qty_on_hand;
        $minStock = (float) ($stock->item?->min_stock ?? 0);

        return [
            'id' => $stock->id,
            'item_id' => $stock->item_id,
            'item_code' => $stock->item?->item_code,
            'description' => $stock->item?->description,
            'unit_code' => $stock->item?->unit?->code,
            'warehouse' => $stock->warehouse,
            'qty_on_hand' => round($onHand, 3),
            'qty_reserved' => round((float) $stock->qty_reserved, 3),
            'min_stock' => round($minStock, 3),
            'is_low' => $minStock > 0 && $onHand < $minStock,
            'updated_at' => $stock->updated_at?->toDateTimeString(),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function itemOptions(): array
    {
        return Item::query()
            ->with('unit:id,code')
            ->orderBy('item_code')
            ->get(['id', 'item_code', 'description', 'unit_id'])
            ->map(fn (Item $item) => [
                'id' => $item->id,
                'item_code' => $item->item_code,
                'description' => $item->description,
                'unit_code' => $item->unit?->code,
            ])->values()->all();
    }
}
