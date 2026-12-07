<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\SubMenu;
use Illuminate\Database\Seeder;

/**
 * Menu DB-driven (tabel `menus` + `sub_menus`) Fase 3:
 * - "Dokumen Control" → submenu "PO"
 * - "INVENTORY" (baru) → submenu "Barang Datang (GR)", "Stok", "Kartu Stok"
 *
 * Idempoten: updateOrCreate berdasarkan (menu_id, name) / nama menu.
 */
class InventoryMenuSeeder extends Seeder
{
    public function run(): void
    {
        // --- PO masuk ke menu DOKUMEN CONTROL yang sudah ada (Fase 2) ---
        $dokumen = Menu::updateOrCreate(
            ['name' => 'DOKUMEN CONTROL'],
            [
                'route' => null,
                'icon' => 'file-text',
                'order' => 4,
                'permission_name' => 'manage-dokumen-control',
            ],
        );

        SubMenu::updateOrCreate(
            ['menu_id' => $dokumen->id, 'name' => 'PO'],
            [
                'route' => '/admin/po',
                'order' => 20,
                'permission_name' => 'po.index',
            ],
        );

        // --- Menu INVENTORY (baru) ---
        $inventory = Menu::updateOrCreate(
            ['name' => 'INVENTORY'],
            [
                'route' => null,
                'icon' => 'boxes',
                'order' => 5,
                'permission_name' => 'manage-inventory',
            ],
        );

        $subMenus = [
            ['name' => 'Barang Datang (GR)', 'route' => '/admin/gr', 'order' => 21, 'permission' => 'gr.index'],
            ['name' => 'Stok', 'route' => '/admin/stocks', 'order' => 22, 'permission' => 'stocks.index'],
            ['name' => 'Kartu Stok', 'route' => '/admin/stocks/kartu-stok', 'order' => 23, 'permission' => 'stocks.index'],
        ];

        foreach ($subMenus as $row) {
            SubMenu::updateOrCreate(
                ['menu_id' => $inventory->id, 'name' => $row['name']],
                [
                    'route' => $row['route'],
                    'order' => $row['order'],
                    'permission_name' => $row['permission'],
                ],
            );
        }
    }
}
