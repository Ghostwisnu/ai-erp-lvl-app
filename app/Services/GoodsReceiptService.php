<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptLine;
use App\Models\PurchaseOrder;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Goods Receipt (D13): posting GR parsial → update stocks.qty_on_hand,
 * tulis stock_movements (qty_in + balance_after), dan geser status PO ke
 * partially_received / received.
 *
 * nominal uang tidak disentuh di sini (D18: uang hanya di PO/GR header).
 */
class GoodsReceiptService
{
    public const WAREHOUSE = 'utama';

    public function __construct(private readonly DocumentNumberService $numbers, private readonly PurchaseOrderService $poService) {}

    /**
     * Posting GR.
     *
     * @param  array<string, mixed>  $data  {date, po_id, notes?}
     * @param  array<int, array{po_line_id:int, qty_received:float|string, notes?:string|null}>  $lines
     *
     * @throws ValidationException bila PO tidak eligible atau qty melebihi sisa
     */
    public function post(array $data, array $lines): GoodsReceipt
    {
        return DB::transaction(function () use ($data, $lines): GoodsReceipt {
            /** @var PurchaseOrder $po */
            $po = PurchaseOrder::query()->lockForUpdate()->findOrFail((int) $data['po_id']);
            $date = Carbon::parse($data['date']);

            $this->assertEligible($po);

            /** @var GoodsReceipt $gr */
            $gr = GoodsReceipt::create([
                'gr_no' => $this->numbers->next('GR', $date),
                'date' => $date->toDateString(),
                'po_id' => $po->id,
                'supplier_id' => $po->supplier_id,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $poLines = $po->lines()->get()->keyBy('id');
            $receivedByLine = []; // po_line_id => total received setelah GR ini

            foreach ($poLines as $poLine) {
                $receivedByLine[$poLine->id] = $poLine->receivedQty();
            }

            foreach ($lines as $input) {
                $poLineId = (int) $input['po_line_id'];
                /** @var \App\Models\PoLine|null $poLine */
                $poLine = $poLines->get($poLineId);

                if ($poLine === null) {
                    throw ValidationException::withMessages([
                        'lines' => 'Baris PO tidak ditemukan pada PO ini.',
                    ]);
                }

                $qty = (float) $input['qty_received'];

                if ($qty <= 0) {
                    throw ValidationException::withMessages([
                        "lines.{$poLineId}.qty_received" => 'Qty diterima harus lebih dari 0.',
                    ]);
                }

                $remaining = (float) $poLine->qty - $receivedByLine[$poLineId];

                if ($qty > $remaining + 0.0005) {
                    throw ValidationException::withMessages([
                        "lines.{$poLineId}.qty_received" => sprintf(
                            'Qty diterima (%s) melebihi sisa (%s) untuk item %s.',
                            $qty, rtrim(rtrim(number_format($remaining, 3, '.', ''), '0'), '.'),
                            $poLine->description_snapshot,
                        ),
                    ]);
                }

                GoodsReceiptLine::create([
                    'gr_id' => $gr->id,
                    'po_line_id' => $poLine->id,
                    'item_id' => $poLine->item_id,
                    'qty_received' => $qty,
                    'unit_id' => $poLine->unit_id,
                    'notes' => $input['notes'] ?? null,
                ]);

                $receivedByLine[$poLineId] += $qty;

                $this->applyStockIn($poLine->item_id, $qty, $date, $gr, $poLine->description_snapshot);
            }

            $this->refreshPoStatus($po, $receivedByLine, $poLines);

            return $gr->refresh();
        });
    }

    /**
     * Tambah qty_on_hand + tulis stock_movement (qty_in, balance_after).
     *
     * @param  float  $qty
     */
    private function applyStockIn(int $itemId, float $qty, Carbon $date, GoodsReceipt $gr, string $description): void
    {
        /** @var Stock $stock */
        $stock = Stock::query()
            ->where('item_id', $itemId)
            ->where('warehouse', self::WAREHOUSE)
            ->lockForUpdate()
            ->first();

        if ($stock === null) {
            $stock = Stock::create([
                'item_id' => $itemId,
                'warehouse' => self::WAREHOUSE,
                'qty_on_hand' => 0,
                'qty_reserved' => 0,
            ]);
        }

        $stock->qty_on_hand = round((float) $stock->qty_on_hand + $qty, 3);
        $stock->save();

        StockMovement::create([
            'item_id' => $itemId,
            'warehouse' => self::WAREHOUSE,
            'ref_type' => 'gr',
            'ref_id' => $gr->id,
            'qty_in' => $qty,
            'qty_out' => 0,
            'balance_after' => $stock->qty_on_hand,
            'movement_date' => $date->toDateString(),
            'notes' => sprintf('GR %s — %s', $gr->gr_no, $description),
            'created_by' => auth()->id(),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<int, float>  $receivedByLine
     * @param  \Illuminate\Database\Eloquent\Collection<int, \App\Models\PoLine>  $poLines
     */
    private function refreshPoStatus(PurchaseOrder $po, array $receivedByLine, $poLines): void
    {
        $allFulfilled = true;

        foreach ($poLines as $poLine) {
            if (($receivedByLine[$poLine->id] ?? 0) + 0.0005 < (float) $poLine->qty) {
                $allFulfilled = false;
                break;
            }
        }

        $to = $allFulfilled ? PurchaseOrder::STATUS_RECEIVED : PurchaseOrder::STATUS_PARTIALLY_RECEIVED;

        $this->poService->transition(
            $po,
            $to,
            $allFulfilled ? 'Semua baris PO telah diterima.' : 'GR parsial diterima.',
        );
    }

    private function assertEligible(PurchaseOrder $po): void
    {
        if (! in_array($po->status, [PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED], true)) {
            throw ValidationException::withMessages([
                'po_id' => 'PO harus berstatus approved atau partially_received untuk diterima (status saat ini: '.$po->status.').',
            ]);
        }
    }
}
