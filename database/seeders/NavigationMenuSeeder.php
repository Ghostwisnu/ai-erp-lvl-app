<?php

namespace Database\Seeders;

use App\Models\NavigationMenu;
use App\Models\NavigationSubMenu;
use Illuminate\Database\Seeder;

class NavigationMenuSeeder extends Seeder
{
    /**
     * Run the database seed.
     */
    public function run(): void
    {
        $this->syncMenu();
    }

    /**
     * Sync navigation menus idempotently.
     */
    private function syncMenu(): void
    {
        $menus = [
            [
                'name' => 'Dashboard',
                'route' => '/',
                'icon' => 'home',
                'order' => 0,
                'permission_name' => null,
            ],
            [
                'name' => 'Data User',
                'route' => '/admin/users',
                'icon' => 'users',
                'order' => 1,
                'permission_name' => 'manage-users',
            ],
            [
                'name' => 'My Profile',
                'route' => '/settings/profile',
                'icon' => 'user',
                'order' => 2,
                'permission_name' => 'view-profile',
            ],
            [
                'name' => 'Data Role',
                'route' => '/admin/roles',
                'icon' => 'shield',
                'order' => 3,
                'permission_name' => 'manage-roles',
            ],
            [
                'name' => 'Data Menu',
                'route' => 'admin/menus',
                'icon' => 'menu',
                'order' => 40,
                'permission_name' => 'manage-menus',
            ],
            [
                'name' => 'Data Sub Menu',
                'route' => 'admin/submenus',
                'icon' => 'sub-menu',
                'order' => 50,
                'permission_name' => 'manage-submenus',
            ],
            [
                'name' => 'Inventory Aset',
                'route' => 'admin/assets',
                'icon' => 'box',
                'order' => 60,
                'permission_name' => 'manage-assets',
            ],
            [
                'name' => 'Payroll',
                'route' => 'admin/payroll',
                'icon' => 'dollar-sign',
                'order' => 70,
                'permission_name' => 'manage-payroll',
            ],
            [
                'name' => 'Produksi',
                'route' => null,
                'icon' => 'factory',
                'order' => 80,
                'permission_name' => 'manage-produksi',
            ],
        ];

        foreach ($menus as $menuData) {
            $menu = NavigationMenu::firstOrNew(['name' => $menuData['name']]);
            $menu->fill($menuData)->save();

            // Sync submenus
            $this->syncSubMenu($menu, $menuData['name']);
        }
    }

    /**
     * Sync submenus for a given menu.
     */
    private function syncSubMenu(NavigationMenu $menu, string $menuName): void
    {
        $subMenus = [];

        if ($menuName === 'Data User') {
            $subMenus = [
                ['name' => 'Tambah User', 'route' => 'admin/users/create', 'order' => 1, 'permission_name' => 'create-users'],
                ['name' => 'Daftar User', 'route' => 'admin/users', 'order' => 2, 'permission_name' => 'view-users'],
            ];
        } elseif ($menuName === 'Inventory Aset') {
            $subMenus = [
                ['name' => 'Semua Aset', 'route' => 'admin/assets', 'order' => 1, 'permission_name' => 'view-assets'],
                ['name' => 'Tambah Aset', 'route' => 'admin/assets/create', 'order' => 2, 'permission_name' => 'create-assets'],
                ['name' => 'Laporan Aset', 'route' => 'admin/assets/reports', 'order' => 3, 'permission_name' => 'view-asset-reports'],
            ];
        } elseif ($menuName === 'Produksi') {
            $subMenus = [
                ['name' => 'SPK', 'route' => 'admin/spks', 'order' => 1, 'permission_name' => 'view-spks'],
                ['name' => 'Monitoring', 'route' => 'admin/production/monitoring', 'order' => 2, 'permission_name' => 'view-production-monitoring'],
            ];
        }

        foreach ($subMenus as $subMenuData) {
            $subMenu = NavigationSubMenu::firstOrNew([
                'navigation_menu_id' => $menu->id,
                'name' => $subMenuData['name'],
            ]);
            $subMenu->fill($subMenuData)->save();
        }
    }
}