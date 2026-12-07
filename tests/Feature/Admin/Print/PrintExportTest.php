<?php

use App\Models\Bom;
use App\Models\GoodsReceipt;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\SpkMsp;
use Tests\Support\InventoryScenario as S;

/**
 * Fase 4 — test semua route cetak PDF dan ekspor Excel.
 *
 * Yang diuji (DoD butir 1 & 3):
 * - setiap route cetak/ekspor terdaftar dan merespons 200;
 * - Content-Type sesuai (application/pdf vs spreadsheetml.sheet);
 * - badan respons benar-benar berkas: header `%PDF` untuk PDF, magic `PK`
 *   untuk XLSX, dan ukuran > 1 KB (bukan halaman error yang kebetulan 200);
 * - permission tetap berlaku (user tanpa izin ditolak).
 */
beforeEach(function () {
    $this->admin = S::user([
        'bom.index', 'bom.show',
        'spk-msp.index', 'spk-msp.show',
        'po.index', 'po.show', 'po.create', 'po.store', 'po.update', 'po.approve',
        'gr.index', 'gr.show', 'gr.create', 'gr.store',
        'stocks.index',
        'items.index', 'items.show',
        'item-categories.index', 'item-categories.show',
        'units.index', 'units.show',
        'customers.index', 'customers.show',
        'suppliers.index', 'suppliers.show',
        'currencies.index', 'currencies.show',
        'purchase-types.index', 'purchase-types.show',
        'departments.index', 'departments.show',
    ]);
    $this->actingAs($this->admin);
    $this->scenario = S::scenario();
});

/** Ambil BOM pertama hasil skenario (dibuat oleh InventoryScenario::spk()). */
function firstBom(): Bom
{
    return Bom::query()->orderBy('id')->firstOrFail();
}

function firstSpk(): SpkMsp
{
    return SpkMsp::query()->orderBy('id')->firstOrFail();
}

/** Buat PO approved supaya GR bisa diposting dan stok terisi. */
function poForPrint(array $s): PurchaseOrder
{
    test()->post(route('admin.po.store'), S::poPayload($s, [$s['spk_a']]))->assertRedirect();
    $po = PurchaseOrder::query()->orderBy('id')->firstOrFail();
    test()->post(route('admin.po.status', $po), ['status' => 'submitted'])->assertRedirect();
    test()->post(route('admin.po.status', $po), ['status' => 'approved'])->assertRedirect();

    return $po->refresh();
}

/** Assert respons adalah PDF sah (dompdf mengembalikan Response biasa). */
function assertPdf(\Illuminate\Testing\TestResponse $response): string
{
    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');

    $body = $response->getContent();
    expect(strlen($body))->toBeGreaterThan(1024)
        ->and(substr($body, 0, 4))->toBe('%PDF');

    return $body;
}

/** Assert respons adalah XLSX sah (unduhan file, bukan stream). */
function assertXlsx(\Illuminate\Testing\TestResponse $response): void
{
    $response->assertOk();
    expect($response->headers->get('content-type'))
        ->toContain('spreadsheetml.sheet');

    $file = $response->baseResponse->getFile();
    expect($file)->not->toBeNull();

    $path = $file->getPathname();
    expect(filesize($path))->toBeGreaterThan(1024)
        ->and(file_get_contents($path, false, null, 0, 2))->toBe('PK');
}

it('mencetak BOM sebagai PDF dan mengekspornya sebagai XLSX', function () {
    $bom = firstBom();

    assertPdf($this->get(route('admin.bom.print-pdf', $bom)));
    assertXlsx($this->get(route('admin.bom.export-excel', $bom)));
});

it('mencetak SPK dan MSP lewat dua route terpisah (D1)', function () {
    $spk = firstSpk();

    // Dua route berbeda menghasilkan dokumen berbeda (nilai SPK vs nilai MSP).
    $spkBody = assertPdf($this->get(route('admin.spk-msp.print-pdf.spk', $spk)));
    $mspBody = assertPdf($this->get(route('admin.spk-msp.print-pdf.msp', $spk)));

    // Isi PDF tidak identik: versi MSP memuat blok nilai pembelian.
    expect($spkBody)->not->toBe($mspBody);

    assertXlsx($this->get(route('admin.spk-msp.export-excel.spk', $spk)));
    assertXlsx($this->get(route('admin.spk-msp.export-excel.msp', $spk)));
    assertXlsx($this->get(route('admin.spk-msp.export-excel', $spk)));
});

it('mencetak Purchase Order dan mengekspornya', function () {
    $po = poForPrint($this->scenario);

    $body = assertPdf($this->get(route('admin.po.print-pdf', $po)));

    // Foto per baris masuk PDF sebagai objek gambar bila ada lampirannya.
    // (Skenario uji tidak mengunggah foto, jadi cukup pastikan dokumen sah.)
    expect(substr_count($body, '%PDF'))->toBeGreaterThan(0);

    assertXlsx($this->get(route('admin.po.export-excel', $po)));
});

it('mencetak Goods Receipt dan kartu stok setelah stok terisi', function () {
    $s = $this->scenario;
    $po = poForPrint($s);
    $line = $po->lines()->orderBy('id')->firstOrFail();

    $this->post(route('admin.gr.store'), [
        'date' => '2026-12-08',
        'po_id' => $po->id,
        'lines' => [['po_line_id' => $line->id, 'qty_received' => 4]],
    ])->assertRedirect();

    $gr = GoodsReceipt::query()->firstOrFail();
    assertPdf($this->get(route('admin.gr.print-pdf', $gr)));
    assertXlsx($this->get(route('admin.gr.export-excel', $gr)));

    // Kartu stok memakai parameter route {item}, bukan query string.
    $item = Item::query()->findOrFail($line->item_id);
    assertPdf($this->get(route('admin.stocks.card.print-pdf', $item)));
    assertXlsx($this->get(route('admin.stocks.card.export-excel', $item)));

    // Ekspor seluruh stok.
    assertXlsx($this->get(route('admin.stocks.export-excel')));
});

it('mencetak dan mengekspor 8 entitas master data', function () {
    $entities = [
        'item-categories', 'units', 'items', 'customers',
        'suppliers', 'currencies', 'purchase-types', 'departments',
    ];

    foreach ($entities as $entity) {
        assertPdf($this->get(route("admin.{$entity}.print-pdf")));
        assertXlsx($this->get(route("admin.{$entity}.export-excel")));
    }

    // Detail satu baris untuk entitas yang datanya ada.
    $item = Item::query()->orderBy('id')->firstOrFail();
    assertPdf($this->get(route('admin.items.print-pdf.detail', $item)));
});

it('menolak akses cetak tanpa permission', function () {
    $bom = firstBom();

    $nobody = S::user([]);
    $this->actingAs($nobody);

    $this->get(route('admin.bom.print-pdf', $bom))->assertForbidden();
    $this->get(route('admin.items.print-pdf'))->assertForbidden();
});
