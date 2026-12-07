<?php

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
        $this->admin->givePermissionTo(Permission::findOrCreate("units.{$action}", 'web'));
    }
    $this->actingAs($this->admin);
});

it('menampilkan daftar satuan', function () {
    Unit::create(['code' => 'PCS', 'name' => 'Pieces']);

    $this->get(route('admin.units.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Units/Index')
            ->has('units.data', 1));
});

it('menyimpan satuan baru dengan flag allow_decimal', function () {
    $this->post(route('admin.units.store'), [
        'code' => 'YD',
        'name' => 'Yard',
        'allow_decimal' => true,
    ])->assertRedirect(route('admin.units.index'));

    $this->assertDatabaseHas('units', ['code' => 'YD', 'allow_decimal' => 1]);
    $this->assertDatabaseHas('activity_logs', ['subject_type' => Unit::class, 'action' => 'created']);
});

it('memperbarui dan menghapus satuan', function () {
    $unit = Unit::create(['code' => 'KG', 'name' => 'Kilo']);

    $this->put(route('admin.units.update', $unit), ['code' => 'KG', 'name' => 'Kilogram'])
        ->assertRedirect(route('admin.units.index'));
    expect($unit->fresh()->name)->toBe('Kilogram');

    $this->delete(route('admin.units.destroy', $unit))
        ->assertRedirect(route('admin.units.index'));
    expect(Unit::withTrashed()->find($unit->id)->deleted_at)->not->toBeNull();
});
