<?php

use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\Stock;
use App\Models\StockMovement;
use Tests\Support\InventoryScenario as S;

beforeEach(function () {
    $this->admin = S::user([
        'po.index', 'po.create', 'po.store', 'po.show', 'po.edit', 'po.update', 'po.destroy', 'po.approve',
        'gr.index', 'gr.create', 'gr.store', 'gr.show',
        'stocks.index',
    ]);
    $this->actingAs($this->admin);
    $this->scenario = S::scenario();
});

/**
 * Helper: buat PO (2 baris dari 1 SPK) lalu setujui → status approved.
 */
function approvedPo(array $s): PurchaseOrder
{
    test()->post(route('admin.po.store'), S::poPayload($s, [$s['spk_a']]))->assertRedirect();

    $po = PurchaseOrder::query()->where('po_no', 'PO/2612/0001')->firstOrFail();
    test()->post(route('admin.po.status', $po), ['status' => 'submitted'])->assertRedirect();
    test()->post(route('admin.po.status', $po), ['status' => 'approved'])->assertRedirect();

    return $po->refresh();
}

it('posting GR parsial menambah stocks + stock_movements dan set status partially_received', function () {
    $s = $this->scenario;
    $po = approvedPo($s);

    $line = $po->lines()->orderBy('id')->first();  // fabric utama qty 10

    // Sebelum: belum ada stok.
    expect(Stock::query()->where('item_id', $line->item_id)->exists())->toBeFalse();

    $this->post(route('admin.gr.store'), [
        'date' => '2026-12-08',
        'po_id' => $po->id,
        'notes' => 'Terima sebagian',
        'lines' => [
            ['po_line_id' => $line->id, 'qty_received' => 4],
        ],
    ])->assertRedirect()->assertSessionHas('success');

    // Stok bertambah 4.
    $stock = Stock::query()->where('item_id', $line->item_id)->where('warehouse', 'utama')->firstOrFail();
    expect((float) $stock->qty_on_hand)->toBe(4.0);

    // Movement tercatat.
    $movement = StockMovement::query()->where('item_id', $line->item_id)->firstOrFail();
    expect($movement->ref_type)->toBe('gr')
        ->and((float) $movement->qty_in)->toBe(4.0)
        ->and((float) $movement->qty_out)->toBe(0.0)
        ->and((float) $movement->balance_after)->toBe(4.0);

    // PO jadi partially_received.
    expect($po->refresh()->status)->toBe('partially_received');

    // Nomor GR otomatis.
    $gr = GoodsReceipt::query()->firstOrFail();
    expect($gr->gr_no)->toBe('GR/2612/0001');
});

it('posting sisa qty membuat status PO received dan stok bertambah kumulatif', function () {
    $s = $this->scenario;
    $po = approvedPo($s);

    $line = $po->lines()->orderBy('id')->first(); // qty 10

    // GR pertama: 4.
    $this->post(route('admin.gr.store'), [
        'date' => '2026-12-08',
        'po_id' => $po->id,
        'lines' => [['po_line_id' => $line->id, 'qty_received' => 4]],
    ])->assertRedirect();

    // GR kedua: sisa 6 (baris kedua PO juga harus penuh agar status received).
    $otherLine = $po->lines()->orderBy('id')->skip(1)->first(); // fabric rib qty 2

    $this->post(route('admin.gr.store'), [
        'date' => '2026-12-09',
        'po_id' => $po->id,
        'lines' => [
            ['po_line_id' => $line->id, 'qty_received' => 6],
            ['po_line_id' => $otherLine->id, 'qty_received' => 2],
        ],
    ])->assertRedirect();

    $stock = Stock::query()->where('item_id', $line->item_id)->firstOrFail();
    expect((float) $stock->qty_on_hand)->toBe(10.0)
        ->and($po->refresh()->status)->toBe('received');

    // Dua movement untuk item tersebut.
    expect(StockMovement::query()->where('item_id', $line->item_id)->count())->toBe(2);
});

it('menolak qty diterima melebihi sisa PO', function () {
    $s = $this->scenario;
    $po = approvedPo($s);

    $line = $po->lines()->orderBy('id')->first(); // qty 10

    $this->post(route('admin.gr.store'), [
        'date' => '2026-12-08',
        'po_id' => $po->id,
        'lines' => [['po_line_id' => $line->id, 'qty_received' => 11]],
    ])->assertSessionHasErrors();

    expect(Stock::query()->count())->toBe(0)
        ->and(GoodsReceipt::query()->count())->toBe(0);
});

it('menolak GR untuk PO yang belum approved', function () {
    $s = $this->scenario;
    $this->post(route('admin.po.store'), S::poPayload($s, [$s['spk_a']]))->assertRedirect();

    $po = PurchaseOrder::query()->where('po_no', 'PO/2612/0001')->firstOrFail();
    $line = $po->lines()->orderBy('id')->first();

    $this->post(route('admin.gr.store'), [
        'date' => '2026-12-08',
        'po_id' => $po->id,
        'lines' => [['po_line_id' => $line->id, 'qty_received' => 1]],
    ])->assertSessionHasErrors('po_id');
});

it('menampilkan alert min stock di halaman stok (D13)', function () {
    $s = $this->scenario;
    $po = approvedPo($s);
    $line = $po->lines()->orderBy('id')->first(); // qty 10, item fabric utama

    // min_stock dinaikkan di atas qty yang akan diterima.
    $line->item->update(['min_stock' => 100]);

    $this->post(route('admin.gr.store'), [
        'date' => '2026-12-08',
        'po_id' => $po->id,
        'lines' => [['po_line_id' => $line->id, 'qty_received' => 4]],
    ])->assertRedirect();

    $response = $this->get(route('admin.stocks.index'))->assertOk();

    // Halaman React dibuat card frontend t_608dc7af — props dibaca langsung.
    $page = $response->viewData('page');
    expect($page['component'])->toBe('Admin/Stocks/Index')
        ->and($page['props']['summary']['low_count'])->toBe(1);

    $row = collect($page['props']['stocks'])->firstWhere('item_id', $line->item_id);

    expect($row)->not->toBeNull()
        ->and($row['is_low'])->toBeTrue()
        ->and($row['qty_on_hand'])->toBe(4.0)
        ->and($row['min_stock'])->toBe(100.0);
});

it('menampilkan kartu stok item dengan movement berurutan + saldo', function () {
    $s = $this->scenario;
    $po = approvedPo($s);
    $line = $po->lines()->orderBy('id')->first();

    $this->post(route('admin.gr.store'), [
        'date' => '2026-12-08',
        'po_id' => $po->id,
        'lines' => [['po_line_id' => $line->id, 'qty_received' => 4]],
    ])->assertRedirect();

    $response = $this->get(route('admin.stocks.card', ['item_id' => $line->item_id]))->assertOk();

    // Halaman React dibuat card frontend t_608dc7af — props dibaca langsung.
    $page = $response->viewData('page');
    $props = $page['props'];

    expect($page['component'])->toBe('Admin/Stocks/Card')
        ->and($props['movements'])->toHaveCount(1)
        ->and($props['movements'][0]['qty_in'])->toBe('4.000')
        ->and($props['movements'][0]['balance_after'])->toBe('4.000')
        ->and($props['selected_item']['qty_on_hand'])->toBe(4.0);
});

it('menyimpan activity log saat posting GR (D9)', function () {
    $s = $this->scenario;
    $po = approvedPo($s);
    $line = $po->lines()->orderBy('id')->first();

    $this->post(route('admin.gr.store'), [
        'date' => '2026-12-08',
        'po_id' => $po->id,
        'lines' => [['po_line_id' => $line->id, 'qty_received' => 2]],
    ])->assertRedirect();

    $gr = GoodsReceipt::query()->firstOrFail();

    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => GoodsReceipt::class,
        'subject_id' => $gr->id,
        'action' => 'created',
        'user_id' => $this->admin->id,
    ]);
});
