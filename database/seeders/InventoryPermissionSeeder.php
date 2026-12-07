<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * D15 — Permission spatie Fase 3: PO (Dokumen Control) + Inventory (GR, stok).
 *
 * Permission per resource-action (pola fase 1/2):
 * - `po.index|create|store|show|edit|update|destroy|approve`
 * - `gr.index|create|store|show|destroy`
 * - `stocks.index`
 *
 * Role:
 * - `purchasing`: penuh PO (+ approve D10) + lihat GR/stok.
 * - `gudang`: penuh GR + lihat PO + lihat stok.
 * - `admin`: penuh PO + GR + stok (approver D10).
 * - `viewer`: lihat PO/GR/stok.
 * - `super-admin`: semua permission.
 *
 * Idempoten (firstOrCreate + givePermissionTo, bukan syncPermissions).
 */
class InventoryPermissionSeeder extends Seeder
{
    public const PO_ACTIONS = ['index', 'create', 'store', 'show', 'edit', 'update', 'destroy', 'approve'];

    public const GR_ACTIONS = ['index', 'create', 'store', 'show', 'destroy'];

    public const STOCK_ACTIONS = ['index'];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = [];
        foreach (self::PO_ACTIONS as $action) {
            $all[] = "po.{$action}";
        }
        foreach (self::GR_ACTIONS as $action) {
            $all[] = "gr.{$action}";
        }
        foreach (self::STOCK_ACTIONS as $action) {
            $all[] = "stocks.{$action}";
        }

        foreach ($all as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        Permission::firstOrCreate(['name' => 'manage-inventory', 'guard_name' => 'web']);

        $poFull = array_map(fn ($a) => "po.{$a}", self::PO_ACTIONS);
        $poRead = ['po.index', 'po.show'];
        $grFull = array_map(fn ($a) => "gr.{$a}", self::GR_ACTIONS);
        $grRead = ['gr.index', 'gr.show'];
        $stockRead = ['stocks.index'];

        // Purchasing: kelola PO penuh + approve (D10), lihat GR & stok.
        $purchasing = Role::firstOrCreate(['name' => 'purchasing', 'guard_name' => 'web']);
        $purchasing->givePermissionTo(array_merge($poFull, $grRead, $stockRead, ['manage-inventory']));

        // Gudang: terima barang (GR) penuh, lihat PO & stok.
        $gudang = Role::firstOrCreate(['name' => 'gudang', 'guard_name' => 'web']);
        $gudang->givePermissionTo(array_merge($grFull, $poRead, $stockRead, ['manage-inventory']));

        // Admin: approver + semua modul inventory.
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->givePermissionTo(array_merge($poFull, $grFull, $stockRead, ['manage-inventory']));

        // Viewer: hanya lihat.
        $viewer = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);
        $viewer->givePermissionTo(array_merge($poRead, $grRead, $stockRead));

        // Super-admin selalu memegang semua permission.
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->givePermissionTo(Permission::all()->pluck('name')->all());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
