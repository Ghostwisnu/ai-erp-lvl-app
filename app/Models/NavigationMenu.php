<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NavigationMenu extends Model
{
    /** @use HasFactory */
    use HasFactory;

    protected $fillable = [
        'name',
        'route',
        'icon',
        'order',
        'permission_name',
    ];

    /**
     * Relasi: satu NavigationMenu punya banyak NavigationSubMenu.
     */
    public function subMenus(): HasMany
    {
        return $this->hasMany(NavigationSubMenu::class, 'navigation_menu_id')->orderBy('order');
    }
}