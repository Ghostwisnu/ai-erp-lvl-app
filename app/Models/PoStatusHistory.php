<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Riwayat transisi status PO (D10).
 *
 * @property int $id
 * @property int $po_id
 * @property string|null $from_status
 * @property string $to_status
 * @property int|null $user_id
 * @property string|null $note
 * @property Carbon|null $created_at
 */
class PoStatusHistory extends Model
{
    public $timestamps = false; // hanya created_at (manual)

    protected $guarded = ['id'];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /** @return BelongsTo<PurchaseOrder, $this> */
    public function po(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
