<?php

use App\Models\PoLine;
use App\Models\PoLinePhoto;
use App\Models\PoStatusHistory;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

it('membuat PO dari 2 SPK/MSP dengan qty = nilai MSP dan nomor otomatis PO/YYMM/####', function () {
    $s = $this->scenario;
    $payload = S::poPayload($s, [$s['spk_a'], $s['spk_b']]);

    $this->post(route('admin.po.store'), $payload)
        ->assertRedirect()
        ->assertSessionHas('success');

    $po = PurchaseOrder::query()->where('po_no', 'PO/2612/0001')->firstOrFail();

    expect($po->status)->toBe('draft')
        ->and($po->supplier_id)->toBe($s['supplier']->id)
        ->and($po->created_by)->toBe($this->admin->id)
        ->and($po->lines()->count())->toBe(4); // 2 SPK × 2 baris

    // qty baris = kebutuhan_msp (bukan nilai SPK).
    $first = $po->lines()->orderBy('id')->first();
    expect((float) $first->qty)->toBe(10.0)
        ->and($first->spk_msp_id)->toBe($s['spk_a']->id);
});

it('menghitung subtotal/tax/total/total_idr server-side dan mengabaikan nilai klien', function () {
    $s = $this->scenario;
    $payload = S::poPayload($s, [$s['spk_a']]);

    // Coba suntik nominal palsu — harus diabaikan.
    $payload['subtotal'] = '99999999';
    $payload['total'] = '99999999';
    $payload['total_idr'] = '99999999';
    $payload['exchange_rate'] = '1';

    $this->post(route('admin.po.store'), $payload)->assertRedirect();

    $po = PurchaseOrder::query()->where('po_no', 'PO/2612/0001')->firstOrFail();

    // subtotal = 10×50000 + 2×40000 = 580000.
    expect((float) $po->subtotal)->toBe(580000.00)
        ->and((float) $po->tax_amount)->toBe(63800.00) // 580000 × 11%
        ->and((float) $po->total)->toBe(643800.00)
        ->and((float) $po->total_idr)->toBe(643800.00) // kurs IDR = 1
        ->and((float) $po->exchange_rate)->toBe(1.0);
});

it('menghitung total_idr dari kurs snapshot USD (D12)', function () {
    $s = $this->scenario;
    $payload = S::poPayload($s, [$s['spk_a']], ['currency_id' => $s['usd']->id]);

    $this->post(route('admin.po.store'), $payload)->assertRedirect();

    $po = PurchaseOrder::query()->where('po_no', 'PO/2612/0001')->firstOrFail();

    expect((float) $po->exchange_rate)->toBe(16000.0)
        ->and((float) $po->total)->toBe(643800.00)
        ->and((float) $po->total_idr)->toBe(10300800000.00); // 643800 × 16000
});

it('mencatat history status saat create dan transisi (D10)', function () {
    $s = $this->scenario;
    $this->post(route('admin.po.store'), S::poPayload($s, [$s['spk_a']]))->assertRedirect();

    $po = PurchaseOrder::query()->where('po_no', 'PO/2612/0001')->firstOrFail();

    // history create → draft.
    expect($po->statusHistories()->count())->toBeGreaterThanOrEqual(1);

    // draft → submitted.
    $this->post(route('admin.po.status', $po), ['status' => 'submitted'])
        ->assertRedirect();

    // submitted → approved (oleh admin/purchasing).
    $this->post(route('admin.po.status', $po), ['status' => 'approved', 'note' => 'Disetujui'])
        ->assertRedirect();

    $po->refresh();

    expect($po->status)->toBe('approved')
        ->and($po->approved_by)->toBe($this->admin->id)
        ->and($po->approved_at)->not->toBeNull();

    $histories = $po->statusHistories()->orderBy('id')->get();
    expect($histories->last()->to_status)->toBe('approved')
        ->and($histories->last()->note)->toBe('Disetujui');
});

it('menolak transisi status yang tidak sah', function () {
    $s = $this->scenario;
    $this->post(route('admin.po.store'), S::poPayload($s, [$s['spk_a']]))->assertRedirect();

    $po = PurchaseOrder::query()->where('po_no', 'PO/2612/0001')->firstOrFail();

    // draft → approved (loncati submitted) harus gagal.
    $this->post(route('admin.po.status', $po), ['status' => 'approved'])
        ->assertSessionHasErrors('status');
});

it('mengunggah foto per baris (jpg, tersimpan, path tercatat)', function () {
    Storage::fake('public');
    $s = $this->scenario;

    $payload = S::poPayload($s, [$s['spk_a']]);
    $payload['photos'] = [
        0 => [UploadedFile::fake()->image('material-a.jpg', 100, 80)],
    ];

    $this->post(route('admin.po.store'), $payload)->assertRedirect();

    $po = PurchaseOrder::query()->where('po_no', 'PO/2612/0001')->firstOrFail();
    $firstLine = $po->lines()->orderBy('id')->first();

    /** @var PoLinePhoto $photo */
    $photo = $firstLine->photos()->first();

    expect($photo)->not->toBeNull()
        ->and($photo->mime)->toBe('image/jpeg')
        ->and($photo->size)->toBeGreaterThan(0)
        ->and(Storage::disk('public')->exists($photo->path))->toBeTrue();
});

it('menolak foto selain jpg/png dan ukuran > 5 MB', function () {
    Storage::fake('public');
    $s = $this->scenario;

    $payload = S::poPayload($s, [$s['spk_a']]);
    $payload['photos'] = [
        0 => [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')],
    ];

    $this->post(route('admin.po.store'), $payload)
        ->assertSessionHasErrors('photos.0.0');
});

it('tidak bisa mengubah PO setelah submitted', function () {
    $s = $this->scenario;
    $this->post(route('admin.po.store'), S::poPayload($s, [$s['spk_a']]))->assertRedirect();

    $po = PurchaseOrder::query()->where('po_no', 'PO/2612/0001')->firstOrFail();
    $this->post(route('admin.po.status', $po), ['status' => 'submitted'])->assertRedirect();

    $payload = S::poPayload($s, [$s['spk_a']], ['notes' => 'diubah']);
    $this->put(route('admin.po.update', $po), $payload)
        ->assertSessionHasErrors('po');
});

it('menyimpan activity log saat create PO (D9)', function () {
    $s = $this->scenario;
    $this->post(route('admin.po.store'), S::poPayload($s, [$s['spk_a']]))->assertRedirect();

    $po = PurchaseOrder::query()->where('po_no', 'PO/2612/0001')->firstOrFail();

    $this->assertDatabaseHas('activity_logs', [
        'subject_type' => PurchaseOrder::class,
        'subject_id' => $po->id,
        'action' => 'created',
        'user_id' => $this->admin->id,
    ]);
});
