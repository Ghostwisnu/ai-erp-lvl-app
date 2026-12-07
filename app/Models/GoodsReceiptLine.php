<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris Goods Receipt (Inventory).
 *
 * D13: qty_received parsial (qty ≤ sisa PO per baris).
 * Audit (D9) dicatat di header `GoodsReceipt`, bukan per baris.
 *
 * @property int $id
 * @property int $gr_id
 * @property int $po_line_id
 * @property int $item_id
 * @property string $qty_received
 * @property int $unit_id
 * @property string|null $notes
 */
class GoodsReceiptLine extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'qty_received' => 'decimal:3',
    ];

    /** @return BelongsTo<GoodsReceipt, $this> */
    public function gr(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'gr_id');
    }

    /** @return BelongsTo<PoLine, $this> */
    public function poLine(): BelongsTo
    {
        return $this->belongsTo(PoLine::class, 'po_line_id');
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
