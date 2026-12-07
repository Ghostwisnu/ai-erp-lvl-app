<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Baris PO (Dokumen Control).
 *
 * D11: qty default = kebutuhan_msp dari spk_msp_lines.
 * `spk_msp_line_id` + `spk_msp_id` nullable (baris bisa tanpa asal SPK).
 *
 * @property int $id
 * @property int $po_id
 * @property int $item_id
 * @property string $description_snapshot
 * @property int $unit_id
 * @property string $qty
 * @property string $price
 * @property string $subtotal
 * @property int|null $spk_msp_line_id
 * @property int|null $spk_msp_id
 */
class PoLine extends Model
{
    use HasActivityLogs;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'qty' => 'decimal:3',
        'price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    /** @return BelongsTo<PurchaseOrder, $this> */
    public function po(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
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

    /** @return BelongsTo<SpkMsp, $this> */
    public function spkMsp(): BelongsTo
    {
        return $this->belongsTo(SpkMsp::class, 'spk_msp_id');
    }

    /** @return BelongsTo<SpkMspLine, $this> */
    public function spkMspLine(): BelongsTo
    {
        return $this->belongsTo(SpkMspLine::class, 'spk_msp_line_id');
    }

    /** @return HasMany<PoLinePhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(PoLinePhoto::class, 'po_line_id')->orderBy('id');
    }

    /** @return HasMany<GoodsReceiptLine, $this> */
    public function receiptLines(): HasMany
    {
        return $this->hasMany(GoodsReceiptLine::class, 'po_line_id');
    }

    /** Total qty sudah diterima (semua GR yang belum di-soft-delete). */
    public function receivedQty(): float
    {
        return (float) $this->receiptLines()
            ->whereHas('gr', fn ($q) => $q->whereNull('deleted_at'))
            ->sum('qty_received');
    }
}
