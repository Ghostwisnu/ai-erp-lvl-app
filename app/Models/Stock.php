<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Saldo stok per item per gudang (Inventory).
 *
 * D13: `qty_on_hand` diupdate saat posting GR. `min_stock` dari `items.min_stock`.
 *
 * @property int $id
 * @property int $item_id
 * @property string $warehouse
 * @property string $qty_on_hand
 * @property string $qty_reserved
 */
class Stock extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'qty_on_hand' => 'decimal:3',
        'qty_reserved' => 'decimal:3',
    ];

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
