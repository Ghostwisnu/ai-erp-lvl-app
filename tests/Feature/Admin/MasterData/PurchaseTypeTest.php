<?php

use App\Models\PurchaseType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->admin = User::factory()->create();
    foreach (['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'] as $action) {
        $this->admin->givePermissionTo(Permission::findOrCreate("purchase-types.{$action}", 'web'));
    }
    $this->actingAs($this->admin);
});

it('menampilkan daftar jenis pembelian', function () {
    PurchaseType::create(['name' => 'Lokal']);

    $this->get(route('admin.purchase-types.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/PurchaseTypes/Index')
            ->has('purchaseTypes.data', 1));
});

it('menyimpan jenis pembelian baru', function () {
    $this->post(route('admin.purchase-types.store'), ['name' => 'Import'])
        ->assertRedirect(route('admin.purchase-types.index'));

    $this->assertDatabaseHas('purchase_types', ['name' => 'Import']);
});

it('menolak nama jenis pembelian duplikat', function () {
    PurchaseType::create(['name' => 'Lokal']);

    $this->post(route('admin.purchase-types.store'), ['name' => 'Lokal'])
        ->assertSessionHasErrors('name');
});
