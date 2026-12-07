<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Baris material pada BOM.
 *
 * D2: `qty_spk`/`qty_msp` = qty per 1 unit FG (bukan total).
 * `line_type=normal`: total dihitung dari `total_size_run` keseluruhan.
 * `line_type=sizerun_khusus`: total dihitung dari Σ qty size yang masuk range
 * (`sizeRanges()`), bukan total_size_run keseluruhan.
 *
 * @property int $id
 * @property int $bom_id
 * @property int $item_id
 * @property string $qty_spk
 * @property string $qty_msp
 * @property string $lost_pct
 * @property string|null $bsj_hfg D3: tampil apa adanya, tidak masuk rumus
 * @property string|null $note
 * @property int|null $department_id
 * @property string $line_type
 */
class BomLine extends Model
{
    use HasActivityLogs;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'qty_spk' => 'decimal:3',
        'qty_msp' => 'decimal:3',
        'lost_pct' => 'decimal:2',
        'bsj_hfg' => 'decimal:3',
        'line_type' => 'string',
    ];

    /** @return BelongsTo<Bom, $this> */
    public function bom(): BelongsTo
    {
        return $this->belongsTo(Bom::class);
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** Range size_run milik brand BOM (multi-range, D4). @return BelongsToMany<SizeRun, $this> */
    public function sizeRanges(): BelongsToMany
    {
        return $this->belongsToMany(SizeRun::class, 'bom_line_size_ranges', 'bom_line_id', 'size_run_id')
            ->withTimestamps();
    }

    /** @return HasMany<BomLineSizeRange, $this> */
    public function sizeRangeLinks(): HasMany
    {
        return $this->hasMany(BomLineSizeRange::class);
    }
}
