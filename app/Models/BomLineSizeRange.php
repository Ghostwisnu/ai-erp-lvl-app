<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pivot range sizerun khusus per baris BOM (multi-range, D4).
 *
 * @property int $id
 * @property int $bom_line_id
 * @property int $size_run_id
 */
class BomLineSizeRange extends Model
{
    protected $guarded = ['id'];

    /** @return BelongsTo<BomLine, $this> */
    public function bomLine(): BelongsTo
    {
        return $this->belongsTo(BomLine::class);
    }

    /** @return BelongsTo<SizeRun, $this> */
    public function sizeRun(): BelongsTo
    {
        return $this->belongsTo(SizeRun::class);
    }
}
