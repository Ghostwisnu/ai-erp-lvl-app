<?php

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->admin = User::factory()->create();
    foreach (['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'] as $action) {
        $this->admin->givePermissionTo(Permission::findOrCreate("suppliers.{$action}", 'web'));
    }
    $this->actingAs($this->admin);
});

it('menampilkan daftar supplier', function () {
    Supplier::create(['supplier_code' => 'SUP-001', 'supplier_name' => 'PT Tekstil Maju']);

    $this->get(route('admin.suppliers.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Suppliers/Index')
            ->has('suppliers.data', 1));
});

it('menyimpan supplier dengan rekening bank dan lead time', function () {
    $this->post(route('admin.suppliers.store'), [
        'supplier_code' => 'SUP-002',
        'supplier_name' => 'CV Benang',
        'bank_account' => 'BCA 1234567890',
        'lead_time_days' => 7,
    ])->assertRedirect(route('admin.suppliers.index'));

    $this->assertDatabaseHas('suppliers', [
        'supplier_code' => 'SUP-002',
        'bank_account' => 'BCA 1234567890',
        'lead_time_days' => 7,
    ]);
});

it('menolak lead_time_days negatif', function () {
    $this->post(route('admin.suppliers.store'), [
        'supplier_code' => 'SUP-003',
        'supplier_name' => 'Minus',
        'lead_time_days' => -1,
    ])->assertSessionHasErrors('lead_time_days');
});

it('menghapus supplier secara soft delete dan mencatat log', function () {
    $supplier = Supplier::create(['supplier_code' => 'SUP-004', 'supplier_name' => 'Hapus']);

    $this->delete(route('admin.suppliers.destroy', $supplier))
        ->assertRedirect(route('admin.suppliers.index'));

    expect(Supplier::count())->toBe(0)
        ->and(Supplier::withTrashed()->count())->toBe(1);
    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => Supplier::class,
        'action' => 'deleted',
    ]);
});
