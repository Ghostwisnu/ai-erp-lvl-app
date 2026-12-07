<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\SubMenu;
use Illuminate\Database\Seeder;

/**
 * Menambahkan menu induk "Master Data" + 8 submenu ke tabel `menus`/`sub_menus`
 * (BUKAN `navigation_menus` — risiko R6).
 *
 * Idempoten: `updateOrCreate` berdasarkan (menu_id, route).
 */
class MasterDataMenuSeeder extends Seeder
{
    public function run(): void
    {
        $menu = Menu::updateOrCreate(
            ['name' => 'MASTER DATA'],
            [
                'route' => null,
                'icon' => 'database',
                'order' => 3,
                'permission_name' => 'manage-master-data',
            ],
        );

        $subMenus = [
            ['name' => 'Kategori Item', 'route' => '/admin/item-categories', 'order' => 10],
            ['name' => 'Satuan', 'route' => '/admin/units', 'order' => 11],
            ['name' => 'Item', 'route' => '/admin/items', 'order' => 12],
            ['name' => 'Customer', 'route' => '/admin/customers', 'order' => 13],
            ['name' => 'Supplier', 'route' => '/admin/suppliers', 'order' => 14],
            ['name' => 'Currency', 'route' => '/admin/currencies', 'order' => 15],
            ['name' => 'Jenis Pembelian', 'route' => '/admin/purchase-types', 'order' => 16],
            ['name' => 'Departement', 'route' => '/admin/departments', 'order' => 17],
        ];

        foreach ($subMenus as $row) {
            SubMenu::updateOrCreate(
                ['menu_id' => $menu->id, 'route' => $row['route']],
                [
                    'name' => $row['name'],
                    'order' => $row['order'],
                    'permission_name' => $this->permissionFor($row['route']),
                ],
            );
        }
    }

    /** Permission submenu = {resource}.index agar viewer juga melihat menunya. */
    private function permissionFor(string $route): string
    {
        return basename($route).'.index';
    }
}
