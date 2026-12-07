<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $symbol
 * @property string $exchange_rate
 * @property bool $is_base
 * @property Carbon|null $effective_date
 */
class Currency extends Model
{
    use HasActivityLogs;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'exchange_rate' => 'decimal:6',
        'is_base' => 'boolean',
        'effective_date' => 'date',
    ];

    /** @return HasMany<CurrencyRate, $this> */
    public function rates(): HasMany
    {
        return $this->hasMany(CurrencyRate::class, 'currency_id');
    }

    /** Mata uang dasar (IDR base) tunggal. */
    public static function base(): ?self
    {
        return static::where('is_base', true)->first();
    }
}
