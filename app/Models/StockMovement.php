<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Pergerakan stok (kartu stok, Inventory).
 *
 * D13: setiap GR/penyesuaian menulis satu baris.
 * ref_type: gr|po|adjust.
 *
 * @property int $id
 * @property int $item_id
 * @property string|null $warehouse
 * @property string $ref_type
 * @property int|null $ref_id
 * @property string $qty_in
 * @property string $qty_out
 * @property string $balance_after
 * @property Carbon $movement_date
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class StockMovement extends Model
{
    public $timestamps = false; // hanya created_at (manual)

    protected $guarded = ['id'];

    protected $casts = [
        'movement_date' => 'date',
        'qty_in' => 'decimal:3',
        'qty_out' => 'decimal:3',
        'balance_after' => 'decimal:3',
        'created_at' => 'datetime',
    ];

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
