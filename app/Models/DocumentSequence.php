<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Counter nomor dokumen transaksional (D7) — `DOC/YYMM/####`.
 *
 * @property int $id
 * @property string $doc_type
 * @property string $period
 * @property int $last_number
 */
class DocumentSequence extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'last_number' => 'integer',
    ];
}
