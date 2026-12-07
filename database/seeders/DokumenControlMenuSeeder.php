<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\SubMenu;
use Illuminate\Database\Seeder;

/**
 * Menu DB-driven (tabel `menus` + `sub_menus`, BUKAN `navigation_*` — risiko R6)
 * untuk Dokumen Control: menu induk "DOKUMEN CONTROL" + submenu BOM & SPK / MSP.
 *
 * Idempoten: updateOrCreate berdasarkan (menu_id, route).
 */
class DokumenControlMenuSeeder extends Seeder
{
    public function run(): void
    {
        $menu = Menu::updateOrCreate(
            ['name' => 'DOKUMEN CONTROL'],
            [
                'route' => null,
                'icon' => 'file-text',
                'order' => 4,
                'permission_name' => 'manage-dokumen-control',
            ],
        );

        $subMenus = [
            ['name' => 'BOM', 'route' => '/admin/bom', 'order' => 18, 'permission' => 'bom.index'],
            ['name' => 'SPK / MSP', 'route' => '/admin/spk-msp', 'order' => 19, 'permission' => 'spk-msp.index'],
        ];

        foreach ($subMenus as $row) {
            SubMenu::updateOrCreate(
                ['menu_id' => $menu->id, 'route' => $row['route']],
                [
                    'name' => $row['name'],
                    'order' => $row['order'],
                    'permission_name' => $row['permission'],
                ],
            );
        }
    }
}
