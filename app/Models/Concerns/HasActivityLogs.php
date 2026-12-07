<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat create/update/delete ke tabel `activity_logs` secara otomatis.
 *
 * Pakai di model: `use HasActivityLogs;` (boleh digabung dengan SoftDeletes).
 * Untuk update, hanya field yang benar-benar berubah yang disimpan (old + new).
 * Kolom sensitif di daftar $activityLogExcluded tidak pernah dicatat.
 *
 * @mixin Model
 */
trait HasActivityLogs
{
    public static function bootHasActivityLogs(): void
    {
        static::created(function (Model $model): void {
            /** @var Model&self $model */
            $model->logActivity('created', null, $model->only($model->loggableAttributes()));
        });

        static::updated(function (Model $model): void {
            /** @var Model&self $model */
            $changes = $model->getChanges();
            if ($changes === []) {
                return;
            }

            $old = array_intersect_key($model->getOriginal(), $changes);

            $model->logActivity('updated', $old, $changes);
        });

        static::deleted(function (Model $model): void {
            /** @var Model&self $model */
            $model->logActivity('deleted', null, $model->only($model->loggableAttributes()));
        });

        static::forceDeleted(function (Model $model): void {
            /** @var Model&self $model */
            $model->logActivity('force-deleted', null, $model->only($model->loggableAttributes()));
        });
    }

    /**
     * Kolom yang dicatat: semua atribut kecuali primary key, timestamp, dan kolom sensitif.
     *
     * @return array<int, string>
     */
    public function loggableAttributes(): array
    {
        $excluded = array_merge(
            [$this->getKeyName(), 'created_at', 'updated_at', 'deleted_at'],
            property_exists($this, 'activityLogExcluded') ? $this->activityLogExcluded : [],
        );

        return array_values(array_diff(array_keys($this->getAttributes()), $excluded));
    }

    /**
     * Menulis satu baris activity log untuk model ini.
     *
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    protected function logActivity(string $action, ?array $old, ?array $new): void
    {
        ActivityLog::create([
            'subject_type' => static::class,
            'subject_id' => $this->getKey(),
            'action' => $action,
            'changes' => self::serializeChanges($old, $new),
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * Ubah payload perubahan menjadi JSON text (portabel MySQL/SQLite).
     *
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    protected static function serializeChanges(?array $old, ?array $new): ?string
    {
        $payload = [];

        if ($old !== null && $old !== []) {
            $payload['old'] = $old;
        }

        if ($new !== null && $new !== []) {
            $payload['new'] = $new;
        }

        if ($payload === []) {
            return null;
        }

        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $encoded === false ? null : $encoded;
    }
}
