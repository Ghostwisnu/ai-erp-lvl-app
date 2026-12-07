<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Foto per baris PO (multipart, jpg/png max 5 MB).
 * `path` relatif terhadap disk `public`.
 *
 * @property int $id
 * @property int $po_line_id
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property int $size
 */
class PoLinePhoto extends Model
{
    protected $guarded = ['id'];

    public $timestamps = true;

    /** URL publik untuk ditampilkan di UI. */
    public function url(): string
    {
        return asset('storage/'.$this->path);
    }

    /** @return BelongsTo<PoLine, $this> */
    public function poLine(): BelongsTo
    {
        return $this->belongsTo(PoLine::class, 'po_line_id');
    }
}
