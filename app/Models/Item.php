<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Master item terpadu (FG & material).
 *
 * @property int $id
 * @property string $item_code
 * @property string $description
 * @property int $category_id
 * @property int $unit_id
 * @property string|null $specification
 * @property string|null $hs_code
 * @property string|null $price
 * @property int|null $currency_id
 * @property string|null $color
 * @property string|null $notes
 * @property string $net_weight
 * @property string $gross_weight
 * @property string|null $barcode D14: hanya skema kolom, UI menyusul
 * @property string $min_stock
 * @property bool $is_active
 */
class Item extends Model
{
    use HasActivityLogs;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'price' => 'decimal:2',
        'net_weight' => 'decimal:3',
        'gross_weight' => 'decimal:3',
        'min_stock' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    /** @return BelongsTo<ItemCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'category_id');
    }

    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    /** @return BelongsTo<Currency, $this> */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }
}
