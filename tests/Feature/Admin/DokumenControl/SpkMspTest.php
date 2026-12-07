<?php

use App\Models\Bom;
use App\Models\SpkMsp;
use App\Models\SpkMspLine;
use Tests\Support\DokumenScenario as S;

beforeEach(function () {
    $this->admin = S::user([
        'bom.index', 'bom.create', 'bom.store', 'bom.show', 'bom.edit', 'bom.update', 'bom.destroy',
        'spk-msp.index', 'spk-msp.create', 'spk-msp.store', 'spk-msp.show', 'spk-msp.edit',
        'spk-msp.update', 'spk-msp.destroy',
    ]);
    $this->actingAs($this->admin);
    $this->scenario = S::scenario();

    // BOM siap pakai (5 material, 2 di antaranya sizerun khusus).
    $this->post(route('admin.bom.store'), S::bomPayload($this->scenario))->assertRedirect();
    $this->bom = Bom::query()->where('bom_no', 'BOM/2612/0001')->firstOrFail();
});

/**
 * Simpan SPK/MSP dari BOM dengan size run S=10 M=15 L=12 XL=8.
 *
 * @param  array<string, mixed>  $scenario
 */
function createSpkFromBom(Bom $bom, array $scenario): SpkMsp
{
    test()->post(route('admin.spk-msp.store'), [
        'bom_id' => $bom->id,
        'date' => '2026-12-07',
        'status' => 'draft',
        'sizes' => S::sizePayload($scenario),
    ])->assertRedirect();

    return SpkMsp::query()->where('bom_id', $bom->id)->firstOrFail();
}

it('membuat SPK/MSP dari BOM dan menghitung total sesuai PRD 5.2', function () {
    $s = $this->scenario;
    $m = $s['materials'];

    $this->post(route('admin.spk-msp.store'), [
        'bom_id' => $this->bom->id,
        'date' => '2026-12-07',
        'status' => 'draft',
        'notes' => 'SPK uji PRD 5.2',
        'sizes' => S::sizePayload($s),
    ])->assertRedirect();

    $spk = SpkMsp::query()->where('bom_id', $this->bom->id)->firstOrFail();

    expect($spk->spk_msp_no)->toBe('SPK/2612/0001')
        ->and((float) $spk->total_size_run)->toBe(45.0)
        ->and($spk->sizes()->count())->toBe(4)
        ->and($spk->lines()->count())->toBe(5);

    // Nilai akhir per material — angka persis contoh PRD-lite 5.2.
    $line = fn (string $key) => SpkMspLine::query()
        ->where('spk_msp_id', $spk->id)
        ->where('item_id', $m[$key]->id)
        ->firstOrFail();

    // 1) Fabric Utama: 1,20 × 45 = 54,00 | 1,10 × 45 = 49,50 | lost 5% → 56,70 / 51,975.
    $fabric = $line('fabric_utama');
    expect((float) $fabric->total_spk)->toBe(54.0)
        ->and((float) $fabric->total_msp)->toBe(49.5)
        ->and((float) $fabric->kebutuhan_spk)->toBe(56.7)
        ->and((float) $fabric->kebutuhan_msp)->toBe(51.975);

    // 2) Fabric Rib: 0,10 × 45 = 4,50 | 0,09 × 45 = 4,05 | lost 3% → 4,635.
    $rib = $line('fabric_rib');
    expect((float) $rib->total_spk)->toBe(4.5)
        ->and((float) $rib->total_msp)->toBe(4.05)
        ->and((float) $rib->kebutuhan_spk)->toBe(4.635);

    // 3) Benang: 0,05 × 45 = 2,25 | 0,045 × 45 = 2,025 | lost 0%.
    $benang = $line('benang');
    expect((float) $benang->total_spk)->toBe(2.25)
        ->and((float) $benang->total_msp)->toBe(2.025)
        ->and((float) $benang->kebutuhan_spk)->toBe(2.25)
        ->and((float) $benang->kebutuhan_msp)->toBe(2.025);

    // 4) Bordir (sizerun khusus M–L → 15+12=27): 1 × 27 = 27 (BUKAN 45).
    $bordir = $line('bordir');
    expect((float) $bordir->total_spk)->toBe(27.0)
        ->and((float) $bordir->total_msp)->toBe(27.0)
        ->and($bordir->sizeRangeIds())->toBe([$s['sizes']['M']->id, $s['sizes']['L']->id]);

    // 5) Kancing (sizerun khusus L–XL → 12+8=20): 2 × 20 = 40 | 1,80 × 20 = 36 | lost 2%.
    $kancing = $line('kancing');
    expect((float) $kancing->total_spk)->toBe(40.0)
        ->and((float) $kancing->total_msp)->toBe(36.0)
        ->and((float) $kancing->kebutuhan_spk)->toBe(40.8)
        ->and((float) $kancing->kebutuhan_msp)->toBe(36.72);

    // Snapshot input BOM ikut disimpan; bsj_hfg tampil apa adanya (D3).
    expect((float) $benang->bsj_hfg)->toBe(12.5)
        ->and($benang->line_type)->toBe('normal');

    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => SpkMsp::class,
        'subject_id' => $spk->id,
        'action' => 'created',
    ]);
});

it('snapshot SPK tidak berubah saat BOM diedit setelahnya', function () {
    $s = $this->scenario;
    $m = $s['materials'];

    $this->post(route('admin.spk-msp.store'), [
        'bom_id' => $this->bom->id,
        'date' => '2026-12-07',
        'status' => 'draft',
        'sizes' => S::sizePayload($s),
    ])->assertRedirect();

    $spk = SpkMsp::query()->where('bom_id', $this->bom->id)->firstOrFail();
    $before = SpkMspLine::query()->where('spk_msp_id', $spk->id)
        ->orderBy('id')->get()->map(fn ($l) => [
            'item_id' => $l->item_id,
            'total_spk' => $l->total_spk,
            'total_msp' => $l->total_msp,
            'kebutuhan_spk' => $l->kebutuhan_spk,
        ])->all();

    // Edit BOM: qty fabric utama 1,20 → 9,00 dan kancing dihapus.
    $this->put(route('admin.bom.update', $this->bom), S::bomPayload($s, [
        'revision' => 'R2',
        'lines' => [
            ['item_id' => $m['fabric_utama']->id, 'qty_spk' => 9.0, 'qty_msp' => 9.0, 'lost_pct' => 5, 'line_type' => 'normal'],
            ['item_id' => $m['benang']->id, 'qty_spk' => 0.05, 'qty_msp' => 0.045, 'lost_pct' => 0, 'line_type' => 'normal'],
        ],
    ]))->assertRedirect();

    expect($this->bom->fresh()->lines()->count())->toBe(2);

    // SPK lama TIDAK berubah: masih 5 baris dengan angka semula.
    $after = SpkMspLine::query()->where('spk_msp_id', $spk->id)
        ->orderBy('id')->get()->map(fn ($l) => [
            'item_id' => $l->item_id,
            'total_spk' => $l->total_spk,
            'total_msp' => $l->total_msp,
            'kebutuhan_spk' => $l->kebutuhan_spk,
        ])->all();

    expect($after)->toBe($before)
        ->and((float) SpkMspLine::query()->where('spk_msp_id', $spk->id)
            ->where('item_id', $m['fabric_utama']->id)->value('total_spk'))->toBe(54.0);
});

it('mengedit SPK menghitung ulang dari nilai snapshot, bukan BOM terbaru', function () {
    $s = $this->scenario;
    $m = $s['materials'];

    $this->post(route('admin.spk-msp.store'), [
        'bom_id' => $this->bom->id,
        'date' => '2026-12-07',
        'status' => 'draft',
        'sizes' => S::sizePayload($s),
    ])->assertRedirect();
    $spk = SpkMsp::query()->where('bom_id', $this->bom->id)->firstOrFail();

    // BOM berubah drastis setelah SPK dibuat.
    $this->put(route('admin.bom.update', $this->bom), S::bomPayload($s, [
        'lines' => [
            ['item_id' => $m['fabric_utama']->id, 'qty_spk' => 99.0, 'qty_msp' => 99.0, 'lost_pct' => 50, 'line_type' => 'normal'],
        ],
    ]))->assertRedirect();

    // Qty per size SPK diubah: M 15 → 30 (total 45 → 60).
    $this->put(route('admin.spk-msp.update', $spk), [
        'bom_id' => $this->bom->id,
        'date' => '2026-12-07',
        'status' => 'approved',
        'sizes' => [
            ['size_run_id' => $s['sizes']['S']->id, 'qty' => 10],
            ['size_run_id' => $s['sizes']['M']->id, 'qty' => 30],
            ['size_run_id' => $s['sizes']['L']->id, 'qty' => 12],
            ['size_run_id' => $s['sizes']['XL']->id, 'qty' => 8],
        ],
    ])->assertRedirect();

    $spk->refresh();
    expect((float) $spk->total_size_run)->toBe(60.0)
        ->and($spk->status)->toBe('approved');

    // 1,20 × 60 = 72,00 (memakai qty_spk_bom snapshot 1,20, bukan 99 dari BOM baru).
    $line = SpkMspLine::query()->where('spk_msp_id', $spk->id)
        ->where('item_id', $m['fabric_utama']->id)->firstOrFail();

    expect((float) $line->qty_spk_bom)->toBe(1.2)
        ->and((float) $line->total_spk)->toBe(72.0)
        ->and((float) $line->kebutuhan_spk)->toBe(75.6); // 72 × 1,05 (lost snapshot 5%)
});

it('menolak size run milik brand lain dan qty negatif', function () {
    $s = $this->scenario;

    $this->post(route('admin.spk-msp.store'), [
        'bom_id' => $this->bom->id,
        'date' => '2026-12-07',
        'status' => 'draft',
        'sizes' => [['size_run_id' => $s['other_size']->id, 'qty' => 10]],
    ])->assertSessionHasErrors('sizes');

    $this->post(route('admin.spk-msp.store'), [
        'bom_id' => $this->bom->id,
        'date' => '2026-12-07',
        'status' => 'draft',
        'sizes' => [['size_run_id' => $s['sizes']['S']->id, 'qty' => -5]],
    ])->assertSessionHasErrors('sizes.0.qty');

    $this->post(route('admin.spk-msp.store'), [
        'bom_id' => 999999,
        'date' => '2026-12-07',
        'status' => 'draft',
        'sizes' => S::sizePayload($s),
    ])->assertSessionHasErrors('bom_id');
});

it('preview mengembalikan hitungan JSON tanpa menyimpan dokumen', function () {
    $s = $this->scenario;

    $response = $this->postJson(route('admin.spk-msp.preview'), [
        'bom_id' => $this->bom->id,
        'sizes' => S::sizePayload($s),
    ]);

    $response->assertOk()->assertJsonCount(5, 'lines');

    $payload = $response->json();
    $lines = collect($payload['lines']);
    $bordir = $lines->firstWhere('item_id', $s['materials']['bordir']->id);

    expect((float) $payload['total_size_run'])->toBe(45.0)
        ->and((float) $bordir['total_spk'])->toBe(27.0)
        ->and((float) $bordir['basis'])->toBe(27.0)
        ->and($bordir['size_range'])->toBe(['M', 'L'])
        // Tidak ada dokumen tersimpan.
        ->and(SpkMsp::count())->toBe(0);
});

it('menampilkan daftar dan detail SPK/MSP lengkap dengan nilai hitungan', function () {
    $s = $this->scenario;

    $this->post(route('admin.spk-msp.store'), [
        'bom_id' => $this->bom->id,
        'date' => '2026-12-07',
        'status' => 'draft',
        'sizes' => S::sizePayload($s),
    ])->assertRedirect();

    $spk = SpkMsp::query()->firstOrFail();

    // Halaman React dibuat card frontend (t_f85c90bf) → props dibaca langsung.
    $index = $this->get(route('admin.spk-msp.index'))->assertOk()->viewData('page');
    expect($index['component'])->toBe('Admin/SpkMsp/Index')
        ->and($index['props']['spk_msps']['data'])->toHaveCount(1)
        ->and($index['props']['spk_msps']['data'][0]['spk_msp_no'])->toBe('SPK/2612/0001')
        ->and($index['props']['spk_msps']['data'][0]['lines_count'])->toBe(5);

    $show = $this->get(route('admin.spk-msp.show', $spk))->assertOk()->viewData('page');
    expect($show['component'])->toBe('Admin/SpkMsp/Show')
        ->and($show['props']['spk_msp']['spk_msp_no'])->toBe('SPK/2612/0001')
        ->and((float) $show['props']['spk_msp']['total_size_run'])->toBe(45.0)
        ->and($show['props']['spk_msp']['sizes'])->toHaveCount(4)
        ->and($show['props']['spk_msp']['lines'])->toHaveCount(5)
        ->and((float) $show['props']['spk_msp']['lines'][0]['total_spk'])->toBe(54.0)
        ->and((float) $show['props']['spk_msp']['lines'][0]['kebutuhan_spk'])->toBe(56.7);

    $this->get(route('admin.spk-msp.create'))->assertOk();
    $this->get(route('admin.spk-msp.edit', $spk))->assertOk();
});

it('menghapus SPK/MSP secara soft delete', function () {
    $s = $this->scenario;

    $this->post(route('admin.spk-msp.store'), [
        'bom_id' => $this->bom->id,
        'date' => '2026-12-07',
        'status' => 'draft',
        'sizes' => S::sizePayload($s),
    ])->assertRedirect();

    $spk = SpkMsp::query()->firstOrFail();

    $this->delete(route('admin.spk-msp.destroy', $spk))->assertRedirect(route('admin.spk-msp.index'));

    expect(SpkMsp::count())->toBe(0)
        ->and(SpkMsp::withTrashed()->count())->toBe(1);

    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => SpkMsp::class,
        'subject_id' => $spk->id,
        'action' => 'deleted',
    ]);
});
