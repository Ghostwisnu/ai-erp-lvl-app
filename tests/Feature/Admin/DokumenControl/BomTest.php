<?php

use App\Models\Bom;
use App\Models\BomLine;
use Database\Seeders\DokumenControlMenuSeeder;
use Database\Seeders\DokumenControlPermissionSeeder;
use Spatie\Permission\Models\Role;
use Tests\Support\DokumenScenario as S;

beforeEach(function () {
    $this->admin = S::user([
        'bom.index', 'bom.create', 'bom.store', 'bom.show', 'bom.edit', 'bom.update', 'bom.destroy',
    ]);
    $this->actingAs($this->admin);
    $this->scenario = S::scenario();
});

it('menyimpan BOM dengan nomor otomatis, baris material, dan activity log', function () {
    $payload = S::bomPayload($this->scenario);

    $this->post(route('admin.bom.store'), $payload)
        ->assertRedirect()
        ->assertSessionHas('success');

    $bom = Bom::query()->where('bom_no', 'BOM/2612/0001')->firstOrFail();

    expect($bom->date->toDateString())->toBe('2026-12-07')
        ->and($bom->status)->toBe('active')
        ->and($bom->revision)->toBe('R1')
        ->and($bom->created_by)->toBe($this->admin->id)
        ->and($bom->lines()->count())->toBe(5);

    // Baris pertama tersimpan dengan qty per FG, bukan total.
    $first = $bom->lines()->first();
    expect((float) $first->qty_spk)->toBe(1.2)
        ->and((float) $first->qty_msp)->toBe(1.1)
        ->and((float) $first->lost_pct)->toBe(5.0);

    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => Bom::class,
        'subject_id' => $bom->id,
        'action' => 'created',
        'user_id' => $this->admin->id,
    ]);
});

it('menyimpan range sizerun khusus dan memvalidasi size milik brand lain', function () {
    $s = $this->scenario;

    $this->post(route('admin.bom.store'), S::bomPayload($s))
        ->assertRedirect();

    $bom = Bom::query()->where('bom_no', 'BOM/2612/0001')->firstOrFail();
    $bordir = BomLine::query()->where('bom_id', $bom->id)
        ->where('item_id', $s['materials']['bordir']->id)->firstOrFail();

    expect($bordir->line_type)->toBe('sizerun_khusus')
        ->and($bordir->sizeRanges->pluck('size_name')->all())->toBe(['M', 'L']);

    // Range milik brand lain ditolak (D4: size run milik brand BOM yang sama).
    $payload = S::bomPayload($s);
    $payload['lines'][3]['size_range_ids'] = [$s['other_size']->id];

    $this->post(route('admin.bom.store'), $payload)
        ->assertSessionHasErrors('lines.3.size_range_ids');
});

it('menolak BOM tanpa baris, item FG salah kategori, dan material salah kategori', function () {
    $s = $this->scenario;

    // Minimal 1 baris.
    $this->post(route('admin.bom.store'), S::bomPayload($s, ['lines' => []]))
        ->assertSessionHasErrors('lines');

    // Header harus item kategori FG.
    $this->post(route('admin.bom.store'), S::bomPayload($s, [
        'fg_item_id' => $s['materials']['fabric_utama']->id,
    ]))->assertSessionHasErrors('fg_item_id');

    // Baris harus material / HFG.
    $this->post(route('admin.bom.store'), S::bomPayload($s, [
        'lines' => [['item_id' => $s['fg']->id, 'qty_spk' => 1, 'qty_msp' => 1, 'line_type' => 'normal']],
    ]))->assertSessionHasErrors('lines.0.item_id');

    // Qty negatif ditolak.
    $this->post(route('admin.bom.store'), S::bomPayload($s, [
        'lines' => [['item_id' => $s['materials']['benang']->id, 'qty_spk' => -1, 'qty_msp' => 0, 'line_type' => 'normal']],
    ]))->assertSessionHasErrors('lines.0.qty_spk');
});

it('menerima baris item HFG selain material', function () {
    $s = $this->scenario;

    $this->post(route('admin.bom.store'), S::bomPayload($s, [
        'lines' => [['item_id' => $s['materials']['hfg']->id, 'qty_spk' => 2, 'qty_msp' => 2, 'line_type' => 'normal']],
    ]))->assertRedirect();

    $this->assertDatabaseHas('bom_lines', ['item_id' => $s['materials']['hfg']->id]);
});

it('mengedit BOM mengganti baris tanpa menyentuh nomor dokumen', function () {
    $s = $this->scenario;

    $this->post(route('admin.bom.store'), S::bomPayload($s))->assertRedirect();
    $bom = Bom::query()->where('bom_no', 'BOM/2612/0001')->firstOrFail();

    $this->put(route('admin.bom.update', $bom), S::bomPayload($s, [
        'revision' => 'R2',
        'lines' => [
            ['item_id' => $s['materials']['benang']->id, 'qty_spk' => 9, 'qty_msp' => 9, 'lost_pct' => 0, 'line_type' => 'normal'],
        ],
    ]))->assertRedirect();

    expect($bom->fresh()->revision)->toBe('R2')
        ->and($bom->fresh()->lines()->count())->toBe(1)
        ->and((float) $bom->fresh()->lines()->first()->qty_spk)->toBe(9.0)
        // Nomor dokumen tidak berubah saat edit (D7).
        ->and($bom->fresh()->bom_no)->toBe('BOM/2612/0001');

    // Baris lama hanya soft delete (D8).
    expect(BomLine::withTrashed()->where('bom_id', $bom->id)->count())->toBe(6)
        ->and(BomLine::onlyTrashed()->where('bom_id', $bom->id)->count())->toBe(5);

    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => Bom::class,
        'subject_id' => $bom->id,
        'action' => 'updated',
    ]);
});

it('menghapus BOM secara soft delete', function () {
    $this->post(route('admin.bom.store'), S::bomPayload($this->scenario))->assertRedirect();
    $bom = Bom::query()->where('bom_no', 'BOM/2612/0001')->firstOrFail();

    $this->delete(route('admin.bom.destroy', $bom))->assertRedirect(route('admin.bom.index'));

    expect(Bom::count())->toBe(0)
        ->and(Bom::withTrashed()->count())->toBe(1);

    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => Bom::class,
        'subject_id' => $bom->id,
        'action' => 'deleted',
    ]);
});

it('menampilkan daftar BOM dan halaman show dengan properti lengkap', function () {
    $this->post(route('admin.bom.store'), S::bomPayload($this->scenario))->assertRedirect();
    $bom = Bom::query()->where('bom_no', 'BOM/2612/0001')->firstOrFail();

    // Halaman React dibuat oleh card frontend (t_f85c90bf), jadi di sini props
    // Inertia dibaca langsung dari payload — bukan assertInertia (yang menuntut
    // file komponen .tsx sudah ada).
    $index = $this->get(route('admin.bom.index'))->assertOk()->viewData('page');
    expect($index['component'])->toBe('Admin/Boms/Index')
        ->and($index['props']['boms']['data'])->toHaveCount(1)
        ->and($index['props']['boms']['data'][0]['bom_no'])->toBe('BOM/2612/0001')
        ->and($index['props']['boms']['data'][0]['lines_count'])->toBe(5)
        ->and($index['props']['brands'])->toHaveCount(2);

    $show = $this->get(route('admin.bom.show', $bom))->assertOk()->viewData('page');
    expect($show['component'])->toBe('Admin/Boms/Show')
        ->and($show['props']['bom']['bom_no'])->toBe('BOM/2612/0001')
        ->and($show['props']['bom']['lines'])->toHaveCount(5)
        ->and($show['props']['bom']['lines'][3]['line_type'])->toBe('sizerun_khusus')
        ->and($show['props']['bom']['lines'][3]['size_range_names'])->toBe(['M', 'L'])
        ->and($show['props']['bom']['size_runs'])->toHaveCount(4);

    $create = $this->get(route('admin.bom.create'))->assertOk()->viewData('page');
    expect($create['props']['fg_items'])->toHaveCount(1)
        ->and($create['props']['material_items'])->toHaveCount(6)
        ->and($create['props']['departments'])->toHaveCount(1);

    $this->get(route('admin.bom.edit', $bom))->assertOk();
});

it('menomori BOM berurutan per periode D7', function () {
    $this->post(route('admin.bom.store'), S::bomPayload($this->scenario))->assertRedirect();
    $this->post(route('admin.bom.store'), S::bomPayload($this->scenario))->assertRedirect();

    expect(Bom::query()->orderBy('id')->pluck('bom_no')->all())
        ->toBe(['BOM/2612/0001', 'BOM/2612/0002']);

    // Periode berbeda (tahun depan) mulai dari 0001 lagi.
    $this->post(route('admin.bom.store'), S::bomPayload($this->scenario, ['date' => '2027-01-05']))
        ->assertRedirect();

    $this->assertDatabaseHas('boms', ['bom_no' => 'BOM/2701/0001']);
});

it('memuat seeder permission dan menu dokumen control', function () {
    $this->seed(DokumenControlPermissionSeeder::class);
    $this->seed(DokumenControlMenuSeeder::class);

    $this->assertDatabaseHas('permissions', ['name' => 'bom.index', 'guard_name' => 'web']);
    $this->assertDatabaseHas('permissions', ['name' => 'spk-msp.index', 'guard_name' => 'web']);
    $this->assertDatabaseHas('menus', ['name' => 'DOKUMEN CONTROL']);
    $this->assertDatabaseHas('sub_menus', ['name' => 'BOM', 'route' => '/admin/bom']);
    $this->assertDatabaseHas('sub_menus', ['name' => 'SPK / MSP', 'route' => '/admin/spk-msp']);

    // Role purchasing hanya melihat (index/show) — D15.
    $purchasing = Role::findByName('purchasing', 'web');
    expect($purchasing->hasPermissionTo('spk-msp.show'))->toBeTrue()
        ->and($purchasing->hasPermissionTo('bom.index'))->toBeTrue()
        ->and($purchasing->hasPermissionTo('bom.store'))->toBeFalse();
});
