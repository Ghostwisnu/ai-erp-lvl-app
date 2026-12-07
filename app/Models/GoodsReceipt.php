<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Header Goods Receipt (Inventory).
 *
 * D7: `gr_no` unik `GR/YYMM/####`. D8: soft delete.
 * D13: GR parsial → update stocks + stock_movements + status PO.
 *
 * @property int $id
 * @property string $gr_no
 * @property Carbon $date
 * @property int $po_id
 * @property int $supplier_id
 * @property string|null $notes
 * @property int|null $created_by
 */
class GoodsReceipt extends Model
{
    use HasActivityLogs;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
    ];

    /** @return BelongsTo<PurchaseOrder, $this> */
    public function po(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return HasMany<GoodsReceiptLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(GoodsReceiptLine::class, 'gr_id')->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
