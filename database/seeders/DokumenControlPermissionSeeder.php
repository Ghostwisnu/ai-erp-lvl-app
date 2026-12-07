<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * D15 — Permission spatie untuk Dokumen Control (BOM + SPK/MSP).
 *
 * Permission per resource-action: {resource}.{action} (pola fase 1).
 * - Role `produksi`: penuh BOM + SPK/MSP (manage-dokumen-control).
 * - Role `purchasing`: lihat (index/show) BOM + SPK/MSP (lihat MSP dasar PO).
 * - Role `viewer`: lihat (index/show) BOM + SPK/MSP.
 * - Role `super-admin`: semua permission.
 *
 * Idempoten (firstOrCreate / givePermissionTo, bukan syncPermissions untuk role
 * yang sudah ada agar tidak menghapus permission fase 1).
 */
class DokumenControlPermissionSeeder extends Seeder
{
    public const RESOURCES = ['bom', 'spk-msp'];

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

        Permission::firstOrCreate(['name' => 'manage-dokumen-control', 'guard_name' => 'web']);

        $readOnly = [];
        foreach (self::RESOURCES as $resource) {
            $readOnly[] = "{$resource}.index";
            $readOnly[] = "{$resource}.show";
        }

        // Produksi: penuh dokumen control.
        $produksi = Role::firstOrCreate(['name' => 'produksi', 'guard_name' => 'web']);
        $produksi->givePermissionTo(array_merge($all, ['manage-dokumen-control']));

        // Purchasing: lihat BOM + SPK/MSP (untuk dasar PO dari nilai MSP).
        $purchasing = Role::firstOrCreate(['name' => 'purchasing', 'guard_name' => 'web']);
        $purchasing->givePermissionTo(array_merge($readOnly, ['manage-dokumen-control']));

        // Viewer: lihat.
        $viewer = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);
        $viewer->givePermissionTo(array_merge($readOnly, ['manage-dokumen-control']));

        // Super-admin selalu memegang semua permission.
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->givePermissionTo(Permission::all()->pluck('name')->all());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
