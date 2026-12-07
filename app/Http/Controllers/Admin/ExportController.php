<?php

namespace App\Http\Controllers\Admin;

use App\Exports\Print\BomExport;
use App\Exports\Print\GoodsReceiptExport;
use App\Exports\Print\MasterExport;
use App\Exports\Print\PurchaseOrderExport;
use App\Exports\Print\SpkExport;
use App\Exports\Print\StockExport;
use App\Models\Bom;
use App\Models\GoodsReceipt;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\SpkMsp;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Fase 4 — Ekspor Excel semua entitas.
 *
 * Aturan: sel angka bertipe angka (format #,##0.00 / 0.###), bukan teks
 * berformat (SPESIFIKASI-CETAK §10 butir 3). Setiap buku kerja punya baris
 * judul + header kolom + freeze pane, lihat ArraySheet.
 */
class ExportController
{
    public function bom(Bom $bom)
    {
        return Excel::download(new BomExport($bom), $this->name($bom->bom_no));
    }

    /** SPK/MSP: $nilai = spk|msp|both (route memisahkan mana yang diunduh). */
    public function spk(Request $request, SpkMsp $spk_msp)
    {
        $nilai = $request->route('nilai') ?: 'both';
        abort_unless(in_array($nilai, ['spk', 'msp', 'both'], true), 404);

        return Excel::download(new SpkExport($spk_msp, $nilai), $this->name($spk_msp->spk_msp_no, $nilai === 'both' ? null : 'nilai-'.$nilai));
    }

    public function po(PurchaseOrder $po)
    {
        return Excel::download(new PurchaseOrderExport($po), $this->name($po->po_no));
    }

    public function gr(GoodsReceipt $gr)
    {
        return Excel::download(new GoodsReceiptExport($gr), $this->name($gr->gr_no));
    }

    public function stockCard(Request $request, Item $item)
    {
        $item->load('unit:id,code,name');
        $from = $request->string('from')->trim()->value() ?: null;
        $to = $request->string('to')->trim()->value() ?: null;

        return Excel::download(new StockExport($item, $from, $to), $this->name($item->item_code, 'kartu-stok'));
    }

    /** Stok seluruh item (dipakai tombol ekspor di halaman daftar stok). */
    public function stocks()
    {
        return Excel::download(new StockExport(), $this->name('stok-semua-item'));
    }

    public function masterList(Request $request)
    {
        $entity = (string) $request->route('entity');

        $spec = config("print.master.{$entity}");
        abort_if($spec === null, 404);

        $query = $spec['model']::query()->with($spec['with'] ?? []);
        foreach ($spec['order'] ?? [] as $column => $direction) {
            $query->orderBy($column, $direction);
        }

        return Excel::download(
            new MasterExport($spec['label'], $spec['columns'], $query->get()),
            $this->name('daftar-'.$entity),
        );
    }

    /** Nama berkas aman: `PO-2612-0001.xlsx`. */
    private function name(string $documentNo, ?string $suffix = null): string
    {
        $base = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $documentNo) ?? $documentNo, '-');

        return ($suffix ? "{$base}-{$suffix}" : $base).'.xlsx';
    }
}
