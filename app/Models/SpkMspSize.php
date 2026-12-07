<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Qty per size pada size run SPK/MSP.
 *
 * @property int $id
 * @property int $spk_msp_id
 * @property int $size_run_id
 * @property string $qty
 */
class SpkMspSize extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'qty' => 'decimal:3',
    ];

    /** @return BelongsTo<SpkMsp, $this> */
    public function spkMsp(): BelongsTo
    {
        return $this->belongsTo(SpkMsp::class);
    }

    /** @return BelongsTo<SizeRun, $this> */
    public function sizeRun(): BelongsTo
    {
        return $this->belongsTo(SizeRun::class);
    }
}
