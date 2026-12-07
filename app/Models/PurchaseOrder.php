<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Header Purchase Order (Dokumen Control).
 *
 * D7: `po_no` unik `PO/YYMM/####`. D8: soft delete.
 * D10: status workflow draft→submitted→approved→partially_received→received→closed (+rejected).
 * D12: `exchange_rate` snapshot; `total_idr` = total × exchange_rate.
 *
 * @property int $id
 * @property string $po_no
 * @property Carbon $date
 * @property int $supplier_id
 * @property int $currency_id
 * @property string $exchange_rate
 * @property string|null $payment_term
 * @property Carbon|null $delivery_date
 * @property string $status
 * @property string|null $notes
 * @property string $tax_pct
 * @property string $subtotal
 * @property string $tax_amount
 * @property string $total
 * @property string $total_idr
 * @property int|null $created_by
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 */
class PurchaseOrder extends Model
{
    use HasActivityLogs;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'delivery_date' => 'date',
        'approved_at' => 'datetime',
        'exchange_rate' => 'decimal:6',
        'tax_pct' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'total_idr' => 'decimal:2',
        'status' => 'string',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PARTIALLY_RECEIVED = 'partially_received';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_REJECTED = 'rejected';

    /** Transisi yang diizinkan (D10). */
    public const TRANSITIONS = [
        'draft' => ['submitted', 'rejected'],
        'submitted' => ['approved', 'rejected'],
        'approved' => ['partially_received', 'received', 'closed'],
        'partially_received' => ['received', 'closed'],
        'received' => ['closed'],
        'rejected' => ['submitted'],
    ];

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<Currency, $this> */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /** @return HasMany<PoLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(PoLine::class, 'po_id')->orderBy('id');
    }

    /** @return HasMany<PoStatusHistory, $this> */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(PoStatusHistory::class, 'po_id')->orderBy('id');
    }

    /** @return HasMany<GoodsReceipt, $this> */
    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class, 'po_id')->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
