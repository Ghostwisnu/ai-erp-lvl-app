<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Header dokumen SPK / MSP (Dokumen Control).
 *
 * Nama model/tabel TIDAK bentrok dengan Spk (SPK produksi lama, R2).
 *
 * @property int $id
 * @property string $spk_msp_no
 * @property Carbon $date
 * @property int $bom_id
 * @property int $brand_id
 * @property int $fg_item_id
 * @property string $status
 * @property string $total_size_run
 * @property string|null $notes
 * @property int|null $created_by
 */
class SpkMsp extends Model
{
    use HasActivityLogs;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'total_size_run' => 'decimal:3',
        'status' => 'string',
    ];

    /** @return BelongsTo<Bom, $this> */
    public function bom(): BelongsTo
    {
        return $this->belongsTo(Bom::class);
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<Item, $this> */
    public function fgItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'fg_item_id');
    }

    /** @return HasMany<SpkMspSize, $this> */
    public function sizes(): HasMany
    {
        return $this->hasMany(SpkMspSize::class);
    }

    /** @return HasMany<SpkMspLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(SpkMspLine::class)->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
