<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property string|null $notes
 */
class PurchaseType extends Model
{
    use HasActivityLogs;
    use SoftDeletes;

    protected $guarded = ['id'];
}
