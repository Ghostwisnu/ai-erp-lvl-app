<?php

use App\Models\ItemCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo(
        Permission::findOrCreate('item-categories.index', 'web'),
        Permission::findOrCreate('item-categories.create', 'web'),
        Permission::findOrCreate('item-categories.store', 'web'),
        Permission::findOrCreate('item-categories.show', 'web'),
        Permission::findOrCreate('item-categories.edit', 'web'),
        Permission::findOrCreate('item-categories.update', 'web'),
        Permission::findOrCreate('item-categories.destroy', 'web'),
    );
    $this->actingAs($this->admin);
});

it('menampilkan daftar kategori item', function () {
    ItemCategory::create(['code' => 'MAT', 'name' => 'Material']);

    $this->get(route('admin.item-categories.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/ItemCategories/Index')
            ->has('itemCategories.data', 1)
            ->where('itemCategories.data.0.code', 'MAT'));
});

it('membuat kategori item baru dan mencatat activity log', function () {
    $this->post(route('admin.item-categories.store'), [
        'code' => 'FG',
        'name' => 'Barang Jadi',
        'description' => 'Produk selesai',
    ])->assertRedirect(route('admin.item-categories.index'))
        ->assertSessionHas('success', 'Kategori item berhasil dibuat.');

    $this->assertDatabaseHas('item_categories', ['code' => 'FG', 'name' => 'Barang Jadi']);
    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => ItemCategory::class,
        'action' => 'created',
    ]);
});

it('menolak kode kategori duplikat', function () {
    ItemCategory::create(['code' => 'MAT', 'name' => 'Material']);

    $this->post(route('admin.item-categories.store'), ['code' => 'MAT', 'name' => 'Lain'])
        ->assertSessionHasErrors('code');

    expect(ItemCategory::where('code', 'MAT')->count())->toBe(1);
});

it('memperbarui dan menghapus (soft delete) kategori item', function () {
    $category = ItemCategory::create(['code' => 'MSN', 'name' => 'Mesin']);

    $this->put(route('admin.item-categories.update', $category), [
        'code' => 'MSN',
        'name' => 'Mesin Produksi',
    ])->assertRedirect(route('admin.item-categories.index'));

    expect($category->fresh()->name)->toBe('Mesin Produksi');

    $this->delete(route('admin.item-categories.destroy', $category))
        ->assertRedirect(route('admin.item-categories.index'));

    expect(ItemCategory::count())->toBe(0)->and(ItemCategory::withTrashed()->count())->toBe(1);
});
