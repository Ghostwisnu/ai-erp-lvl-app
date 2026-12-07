<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Header Bill of Material (Dokumen Control).
 *
 * @property int $id
 * @property string $bom_no
 * @property Carbon $date
 * @property int $brand_id
 * @property int $fg_item_id
 * @property string|null $revision
 * @property string $status
 * @property string|null $notes
 * @property int|null $created_by
 */
class Bom extends Model
{
    use HasActivityLogs;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'status' => 'string',
    ];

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

    /** @return HasMany<BomLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(BomLine::class)->orderBy('id');
    }

    /** @return HasMany<SpkMsp, $this> */
    public function spkMsps(): HasMany
    {
        return $this->hasMany(SpkMsp::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
