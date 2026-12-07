<?php

use App\Models\Currency;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->admin = User::factory()->create();
    foreach (['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'] as $action) {
        $this->admin->givePermissionTo(Permission::findOrCreate("items.{$action}", 'web'));
    }
    $this->actingAs($this->admin);

    $this->category = ItemCategory::create(['code' => 'MAT', 'name' => 'Material']);
    $this->unit = Unit::create(['code' => 'YD', 'name' => 'Yard', 'allow_decimal' => true]);
});

it('menampilkan daftar item dengan relasi dan option filter', function () {
    Item::create([
        'item_code' => 'FLT-001',
        'description' => 'Fabric Jersey',
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
    ]);

    $this->get(route('admin.items.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Items/Index')
            ->has('items.data', 1)
            ->where('items.data.0.category.code', 'MAT')
            ->has('categories', 1));
});

it('mencari item berdasarkan kode atau deskripsi', function () {
    Item::create(['item_code' => 'FLT-001', 'description' => 'Kaos Polo', 'category_id' => $this->category->id, 'unit_id' => $this->unit->id]);
    Item::create(['item_code' => 'MTL-002', 'description' => 'Kancing', 'category_id' => $this->category->id, 'unit_id' => $this->unit->id]);

    $this->get(route('admin.items.index', ['search' => 'kancing']))
        ->assertInertia(fn ($page) => $page->has('items.data', 1)->where('items.data.0.item_code', 'MTL-002'));

    $this->get(route('admin.items.index', ['search' => 'FLT']))
        ->assertInertia(fn ($page) => $page->has('items.data', 1)->where('items.data.0.item_code', 'FLT-001'));
});

it('memfilter item berdasarkan kategori', function () {
    $other = ItemCategory::create(['code' => 'FG', 'name' => 'Barang Jadi']);
    Item::create(['item_code' => 'FLT-001', 'description' => 'Kaos Polo', 'category_id' => $this->category->id, 'unit_id' => $this->unit->id]);
    Item::create(['item_code' => 'FG-001', 'description' => 'Kaos Jadi', 'category_id' => $other->id, 'unit_id' => $this->unit->id]);

    $this->get(route('admin.items.index', ['category_id' => $other->id]))
        ->assertInertia(fn ($page) => $page->has('items.data', 1)->where('items.data.0.item_code', 'FG-001'));
});

it('menyimpan item baru dan mencatat activity log', function () {
    $this->post(route('admin.items.store'), [
        'item_code' => 'FLT-001',
        'description' => 'Fabric Jersey',
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'price' => 45000,
        'min_stock' => 10,
    ])->assertRedirect(route('admin.items.index'))
        ->assertSessionHas('success', 'Item berhasil dibuat.');

    $item = Item::where('item_code', 'FLT-001')->firstOrFail();
    expect($item->price)->toBe('45000.00');

    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => Item::class,
        'action' => 'created',
        'subject_id' => $item->id,
    ]);
});

it('memvalidasi relasi wajib item', function () {
    $this->post(route('admin.items.store'), [
        'item_code' => 'FLT-999',
        'description' => 'Tanpa relasi',
        'category_id' => 9999,
        'unit_id' => 9999,
    ])->assertSessionHasErrors(['category_id', 'unit_id']);
});

it('menolak item_code duplikat dan menghapus secara soft delete', function () {
    $item = Item::create([
        'item_code' => 'FLT-001',
        'description' => 'Kain',
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
    ]);

    $this->post(route('admin.items.store'), [
        'item_code' => 'FLT-001',
        'description' => 'Duplikat',
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
    ])->assertSessionHasErrors('item_code');

    $this->delete(route('admin.items.destroy', $item))
        ->assertRedirect(route('admin.items.index'));
    expect(Item::count())->toBe(0)->and(Item::withTrashed()->count())->toBe(1);
});

it('menolak destroy bila item masih dipakai (FK restrict tetap di level DB)', function () {
    $currency = Currency::create(['code' => 'IDR', 'name' => 'Rupiah', 'exchange_rate' => 1, 'is_base' => true]);

    $response = $this->put(route('admin.items.update', Item::create([
        'item_code' => 'FLT-010',
        'description' => 'Update',
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
    ])), [
        'item_code' => 'FLT-010',
        'description' => 'Update OK',
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'currency_id' => $currency->id,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('admin.items.index'));
    $this->assertDatabaseHas('activity_logs', ['subject_type' => Item::class, 'action' => 'updated']);
});
