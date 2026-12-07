<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->admin = User::factory()->create();
    foreach (['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'] as $action) {
        $this->admin->givePermissionTo(Permission::findOrCreate("customers.{$action}", 'web'));
    }
    $this->actingAs($this->admin);
});

it('menampilkan daftar customer', function () {
    Customer::create(['customer_code' => 'CUS-001', 'customer_name' => 'PT Maju']);

    $this->get(route('admin.customers.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Customers/Index')
            ->has('customers.data', 1)
            ->where('customers.data.0.customer_code', 'CUS-001'));
});

it('menyimpan customer baru lengkap', function () {
    $this->post(route('admin.customers.store'), [
        'customer_code' => 'CUS-002',
        'customer_name' => 'CV Sejahtera',
        'city' => 'Bandung',
        'phone' => '022123456',
        'email' => 'sales@sejahtera.test',
        'credit_limit' => 5000000,
    ])->assertRedirect(route('admin.customers.index'));

    $this->assertDatabaseHas('customers', [
        'customer_code' => 'CUS-002',
        'city' => 'Bandung',
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => Customer::class,
        'action' => 'created',
    ]);
});

it('memvalidasi email customer dan kode unik', function () {
    Customer::create(['customer_code' => 'CUS-001', 'customer_name' => 'PT Maju']);

    $this->post(route('admin.customers.store'), [
        'customer_code' => 'CUS-001',
        'customer_name' => 'Duplikat',
        'email' => 'bukan-email',
    ])->assertSessionHasErrors(['customer_code', 'email']);
});

it('memperbarui customer', function () {
    $customer = Customer::create(['customer_code' => 'CUS-003', 'customer_name' => 'Lama']);

    $this->put(route('admin.customers.update', $customer), [
        'customer_code' => 'CUS-003',
        'customer_name' => 'Baru',
    ])->assertRedirect(route('admin.customers.index'));

    expect($customer->fresh()->customer_name)->toBe('Baru');
});
