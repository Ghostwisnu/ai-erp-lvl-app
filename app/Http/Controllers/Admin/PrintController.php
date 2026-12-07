<?php

namespace App\Http\Controllers\Admin;

use App\Models\Bom;
use App\Models\GoodsReceipt;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\SpkMsp;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Support\Print\PrintFormatter;
use App\Support\Print\PrintService;
use Illuminate\Http\Request;

/**
 * Fase 4 — Cetak PDF semua dokumen (Blade murni + dompdf, bukan Inertia).
 *
 * Route diarahkan ke sini dari routes/web.php; permission diberlakukan
 * per-route lewat middleware permission: (mengikuti pola fase 1-3).
 */
class PrintController
{
    /** Cetak BOM (A4 landscape, 12 kolom — SPESIFIKASI-CETAK §5.1). */
    public function bom(Bom $bom)
    {
        $bom->load([
            'brand.sizeRuns' => fn ($q) => $q->orderBy('order'),
            'fgItem.category',
            'fgItem.unit',
            'lines.item.category',
            'lines.item.unit',
            'lines.department',
            'lines.sizeRanges' => fn ($q) => $q->orderBy('order'),
            'creator:id,name',
            'spkMsps:id,bom_id,spk_msp_no,date,status,total_size_run',
            'spkMsps.sizes.sizeRun',
        ]);

        $pdf = PrintService::pdf('print.bom', ['bom' => $bom], PrintService::LANDSCAPE, 'AI ERP · '.$bom->bom_no);

        return $pdf->stream(PrintService::filename($bom->bom_no));
    }

    /**
     * Cetak SPK/MSP — dua rute (D1) memakai SATU view dengan variabel $nilai
     * supaya rumus tidak bercabang (SPESIFIKASI-CETAK §14 butir 1).
     */
    public function spk(Request $request, SpkMsp $spk_msp)
    {
        $nilai = $request->route('nilai');

        abort_if(! in_array($nilai, ['spk', 'msp'], true), 404);

        $spk_msp->load([
            'brand.sizeRuns' => fn ($q) => $q->orderBy('order'),
            'fgItem.category',
            'fgItem.unit',
            'bom:id,bom_no,revision,status,date',
            'sizes.sizeRun',
            'lines.item.category',
            'lines.item.unit',
            'lines.item.currency',
            'lines.department',
            'creator:id,name',
        ]);

        $pdf = PrintService::pdf(
            'print.spk',
            ['spk' => $spk_msp, 'nilai' => $nilai],
            PrintService::LANDSCAPE,
            'AI ERP · '.$spk_msp->spk_msp_no.' · versi nilai '.strtoupper($nilai),
        );

        return $pdf->stream(PrintService::filename($spk_msp->spk_msp_no, 'nilai-'.$nilai));
    }

    /** Cetak Purchase Order (A4 portrait, foto material ter-embed). */
    public function po(PurchaseOrder $po)
    {
        $po->load([
            'supplier:id,supplier_code,supplier_name,address,phone,email,payment_term',
            'currency:id,code,name,symbol',
            'creator:id,name',
            'lines.item:id,item_code,description',
            'lines.unit:id,code,name',
            'lines.spkMsp:id,spk_msp_no',
            'lines.photos',
        ]);

        $pdf = PrintService::pdf('print.po', ['po' => $po], PrintService::PORTRAIT, 'AI ERP · '.$po->po_no);

        return $pdf->stream(PrintService::filename($po->po_no));
    }

    /** Cetak satu Goods Receipt. */
    public function gr(GoodsReceipt $gr)
    {
        $gr->load([
            'po:id,po_no,status',
            'supplier:id,supplier_code,supplier_name',
            'creator:id,name',
            'lines.item:id,item_code,description',
            'lines.unit:id,code',
            'lines.poLine:id,qty',
        ]);

        $pdf = PrintService::pdf('print.gr', ['gr' => $gr], PrintService::PORTRAIT, 'AI ERP · '.$gr->gr_no);

        return $pdf->stream(PrintService::filename($gr->gr_no));
    }

    /**
     * Cetak kartu stok satu item (D18: qty tidak dijumlah lintas satuan).
     * Query saldo awal + mutasi mengikuti StockController::card() agar angka
     * di layar dan di kertas identik.
     */
    public function stockCard(Request $request, Item $item)
    {
        $from = $request->string('from')->trim()->value() ?: null;
        $to = $request->string('to')->trim()->value() ?: null;

        $baseQuery = StockMovement::query()->where('item_id', $item->id);

        $openingBalance = 0.0;
        if ($from !== null) {
            $openingBalance = (float) ((clone $baseQuery)
                ->whereDate('movement_date', '<', $from)
                ->orderByDesc('movement_date')
                ->orderByDesc('id')
                ->value('balance_after') ?? 0);
        }

        $movements = (clone $baseQuery)
            ->with(['creator:id,name'])
            ->when($from, fn ($q) => $q->whereDate('movement_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('movement_date', '<=', $to))
            ->orderBy('movement_date')
            ->orderBy('id')
            ->get()
            ->map(fn ($movement) => [
                'movement_date' => $movement->movement_date?->toDateString(),
                'ref_type' => $movement->ref_type,
                'ref_id' => $movement->ref_id,
                'qty_in' => $movement->qty_in,
                'qty_out' => $movement->qty_out,
                'balance_after' => $movement->balance_after,
                'notes' => $movement->notes,
                'created_by_name' => $movement->creator?->name,
            ]);

        $item->load('unit:id,code,name');
        $stock = Stock::query()->where('item_id', $item->id)->first();

        $pdf = PrintService::pdf('print.stock_card', [
            'item' => $item,
            'stock' => $stock,
            'openingBalance' => $openingBalance,
            'movements' => $movements,
            'filters' => ['from' => $from, 'to' => $to],
        ], PrintService::LANDSCAPE, 'AI ERP · Kartu Stok · '.$item->item_code);

        return $pdf->stream(PrintService::filename($item->item_code, 'kartu-stok'));
    }

    /**
     * Cetak daftar master data (8 entitas fase 1) — daftar atau satu baris.
     * Definisi kolom dari config('print.master') supaya PDF & Excel konsisten.
     */
    public function masterList(Request $request)
    {
        $entity = (string) $request->route('entity');

        $spec = config("print.master.{$entity}");
        abort_if($spec === null, 404);

        $query = $spec['model']::query()->with($spec['with'] ?? []);
        foreach ($spec['order'] ?? [] as $column => $direction) {
            $query->orderBy($column, $direction);
        }

        $search = $request->string('search')->trim()->value();
        if ($search !== '' && $search !== null) {
            $query->where(function ($q) use ($spec, $search) {
                foreach ($spec['columns'] as [, $key, $type]) {
                    if ($type === 'text' && ! str_contains($key, '.')) {
                        $q->orWhere($key, 'like', "%{$search}%");
                    }
                }
            });
        }

        $rows = $query->get();

        $pdf = PrintService::pdf('print.master_list', [
            'label' => $spec['label'],
            'columns' => $spec['columns'],
            'rows' => $rows,
        ], PrintService::LANDSCAPE, 'AI ERP · Daftar '.$spec['label']);

        return $pdf->stream(PrintService::filename('daftar-'.$entity));
    }

    /**
     * Cetak satu baris master data (detail).
     *
     * Parameter diambil eksplisit dari route: Laravel mengisi parameter URI
     * ({id}) lebih dulu daripada defaults (entity), sehingga injeksi posisional
     * akan menukar keduanya.
     */
    public function masterDetail(Request $request)
    {
        $entity = (string) $request->route('entity');
        $id = (int) $request->route('id');

        $spec = config("print.master.{$entity}");
        abort_if($spec === null, 404);

        $record = $spec['model']::query()->with($spec['with'] ?? [])->findOrFail($id);

        $pdf = PrintService::pdf('print.master_detail', [
            'label' => $spec['label'],
            'columns' => $spec['columns'],
            'record' => $record,
        ], PrintService::PORTRAIT, 'AI ERP · '.$spec['label'].' · Detail');

        return $pdf->stream(PrintService::filename($spec['label'].'-'.$id, 'detail'));
    }
}
