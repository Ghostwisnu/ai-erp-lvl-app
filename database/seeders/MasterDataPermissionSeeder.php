<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * D15 — Permission per resource-action untuk 8 menu Master Data baru
 * + role `purchasing` (penuh) dan `viewer` (hanya index & show).
 *
 * Idempoten: pakai firstOrCreate, aman dijalankan berulang.
 */
class MasterDataPermissionSeeder extends Seeder
{
    /** @var array<int, string> */
    public const RESOURCES = [
        'item-categories',
        'units',
        'items',
        'customers',
        'suppliers',
        'currencies',
        'purchase-types',
        'departments',
    ];

    /** @var array<int, string> */
    public const ACTIONS = ['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = [];
        foreach (self::RESOURCES as $resource) {
            foreach (self::ACTIONS as $action) {
                $all[] = "{$resource}.{$action}";
            }
        }

        foreach ($all as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // Permission menu induk bisa saja belum ada bila seeder ini dijalankan sendiri.
        Permission::firstOrCreate(['name' => 'manage-master-data', 'guard_name' => 'web']);

        $readOnly = [];
        foreach (self::RESOURCES as $resource) {
            $readOnly[] = "{$resource}.index";
            $readOnly[] = "{$resource}.show";
        }

        // purchasing: penuh di semua resource master
        $purchasing = Role::firstOrCreate(['name' => 'purchasing', 'guard_name' => 'web']);
        $purchasing->syncPermissions(array_merge($all, ['manage-master-data']));

        // viewer: hanya baca daftar & detail
        $viewer = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);
        $viewer->syncPermissions(array_merge($readOnly, ['manage-master-data']));

        // super-admin selalu memegang semua permission
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions(Permission::all());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
