<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $subject_type
 * @property int $subject_id
 * @property string $action
 * @property string|null $changes
 * @property int|null $user_id
 * @property string|null $ip
 * @property Carbon|null $created_at
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'user_id' => 'integer',
        'subject_id' => 'integer',
    ];

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Decode JSON changes ke array (amand bila gagal). */
    /** @return array{old?: array<string, mixed>, new?: array<string, mixed>} */
    public function decodedChanges(): array
    {
        if (empty($this->changes)) {
            return [];
        }

        return json_decode($this->changes, true) ?? [];
    }
}
