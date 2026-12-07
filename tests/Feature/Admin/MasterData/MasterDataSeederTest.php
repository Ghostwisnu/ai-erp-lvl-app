<?php

use App\Models\Currency;
use App\Models\Department;
use App\Models\ItemCategory;
use App\Models\Menu;
use App\Models\SubMenu;
use App\Models\User;
use Database\Seeders\MasterDataMenuSeeder;
use Database\Seeders\MasterDataPermissionSeeder;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

/** Permission milik 8 resource Master Data (tidak menghitung permission modul lain). */
function masterDataPermissionCount(): int
{
    return Permission::where(function ($query) {
        foreach (MasterDataPermissionSeeder::RESOURCES as $resource) {
            $query->orWhere('name', 'like', "{$resource}.%");
        }
    })->count();
}

it('seeder permission membuat 56 permission resource, role purchasing & viewer, dan super-admin memegang semua', function () {
    $this->seed(MasterDataPermissionSeeder::class);

    // 8 resource x 7 aksi = 56 permission.
    expect(masterDataPermissionCount())->toBe(56)
        ->and(Permission::where('name', 'manage-master-data')->exists())->toBeTrue()
        ->and(Role::where('name', 'purchasing')->exists())->toBeTrue()
        ->and(Role::where('name', 'viewer')->exists())->toBeTrue();

    $viewer = Role::findByName('viewer');
    expect($viewer->hasPermissionTo('items.index'))->toBeTrue()
        ->and($viewer->hasPermissionTo('items.destroy'))->toBeFalse();

    $purchasing = Role::findByName('purchasing');
    expect($purchasing->hasPermissionTo('items.destroy'))->toBeTrue();

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('super-admin');
    expect($superAdmin->hasPermissionTo('departments.update'))->toBeTrue();
});

it('seeder permission idempoten dan tidak menduplikasi permission', function () {
    $this->seed(MasterDataPermissionSeeder::class);
    $this->seed(MasterDataPermissionSeeder::class);

    expect(masterDataPermissionCount())->toBe(56);
});

it('seeder master data mengisi referensi tanpa duplikasi', function () {
    $this->seed(MasterDataSeeder::class);
    $this->seed(MasterDataSeeder::class);

    $this->assertDatabaseHas('item_categories', ['code' => 'MAT']);
    $this->assertDatabaseHas('departments', ['code' => 'CUT', 'name' => 'Cutting']);
    $this->assertDatabaseHas('currencies', ['code' => 'IDR', 'is_base' => true]);
    $this->assertDatabaseHas('purchase_types', ['name' => 'Lokal']);

    expect(ItemCategory::count())->toBe(4)
        ->and(Department::count())->toBe(5)
        ->and(Currency::count())->toBe(2);
});

it('seeder menu memasukkan 8 submenu Master Data ke tabel menus/sub_menus', function () {
    $this->seed(MasterDataPermissionSeeder::class);
    $this->seed(MasterDataMenuSeeder::class);

    $menu = Menu::where('name', 'MASTER DATA')->firstOrFail();
    $subMenus = SubMenu::where('menu_id', $menu->id)->orderBy('order')->get();

    expect($subMenus->count())->toBe(8)
        ->and($subMenus->pluck('route')->all())->toBe([
            '/admin/item-categories',
            '/admin/units',
            '/admin/items',
            '/admin/customers',
            '/admin/suppliers',
            '/admin/currencies',
            '/admin/purchase-types',
            '/admin/departments',
        ])
        ->and($subMenus->first()->permission_name)->toBe('item-categories.index');
});

it('seeder menu idempoten', function () {
    $this->seed(MasterDataMenuSeeder::class);
    $this->seed(MasterDataMenuSeeder::class);

    expect(SubMenu::where('route', 'like', '/admin/%')->count())->toBe(8);
});
