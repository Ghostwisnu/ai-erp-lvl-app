<?php

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->admin = User::factory()->create();
    foreach (['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'] as $action) {
        $this->admin->givePermissionTo(Permission::findOrCreate("departments.{$action}", 'web'));
    }
    $this->actingAs($this->admin);
});

it('menampilkan daftar departemen', function () {
    Department::create(['code' => 'CUT', 'name' => 'Cutting']);

    $this->get(route('admin.departments.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Departments/Index')
            ->has('departments.data', 1));
});

it('menyimpan departemen baru', function () {
    $this->post(route('admin.departments.store'), [
        'code' => 'SEW',
        'name' => 'Sewing',
        'notes' => 'Jahit',
    ])->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('success', 'Departemen berhasil dibuat.');

    $this->assertDatabaseHas('departments', ['code' => 'SEW']);
});

it('menghapus departemen secara soft delete', function () {
    $department = Department::create(['code' => 'QC', 'name' => 'QC']);

    $this->delete(route('admin.departments.destroy', $department))
        ->assertRedirect(route('admin.departments.index'));

    expect(Department::count())->toBe(0)
        ->and(Department::withTrashed()->count())->toBe(1);
});
