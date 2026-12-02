<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NavigationSubMenu extends Model
{
    /** @use HasFactory */
    use HasFactory;

    protected $fillable = [
        'navigation_menu_id',
        'name',
        'route',
        'order',
        'permission_name',
    ];

    /**
     * Relasi: satu NavigationSubMenu milik satu NavigationMenu.
     */
    public function navigationMenu(): BelongsTo
    {
        return $this->belongsTo(NavigationMenu::class, 'navigation_menu_id');
    }
}