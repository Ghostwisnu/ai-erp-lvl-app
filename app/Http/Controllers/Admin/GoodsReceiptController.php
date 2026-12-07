<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\GoodsReceiptRequest;
use App\Models\GoodsReceipt;
use App\Models\PoLine;
use App\Models\PurchaseOrder;
use App\Services\GoodsReceiptService;
use App\Services\PoCalculator;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Goods Receipt / Barang Datang (Inventory, D13).
 *
 * Pilih PO approved/partially_received → input qty diterima per baris
 * (parsial boleh) → posting: stocks + stock_movements + status PO.
 */
class GoodsReceiptController extends BaseAdminController
{
    public function __construct(private readonly GoodsReceiptService $service) {}

    /** @return Responsable|Response */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value() ?: null;

        $receipts = GoodsReceipt::query()
            ->with(['po:id,po_no,status', 'supplier:id,supplier_code,supplier_name'])
            ->withCount('lines')
            ->when($search, fn ($query) => $query->where(fn ($q) => $q
                ->where('gr_no', 'like', "%{$search}%")
                ->orWhereHas('po', fn ($po) => $po->where('po_no', 'like', "%{$search}%"))))
            ->latest('date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return $this->renderAdminPage('Admin/GoodsReceipts/Index', [
            'goods_receipts' => $receipts,
            'filters' => ['search' => $search],
        ]);
    }

    /** @return Responsable|Response */
    public function create(Request $request)
    {
        $poId = $request->integer('po_id') ?: null;

        return $this->renderAdminPage('Admin/GoodsReceipts/Create', [
            'purchase_orders' => $this->eligiblePoOptions(),
            'selected_po_id' => $poId,
            'selected_po' => $poId ? $this->poLinesPayload($poId) : null,
        ]);
    }

    /** @return Responsable|Response */
    public function store(GoodsReceiptRequest $request)
    {
        $data = $request->validated();
        $gr = $this->service->post($data, $request->receiptLines());

        return redirect()->route('admin.gr.show', $gr)
            ->with('success', "Barang datang {$gr->gr_no} berhasil diposting.");
    }

    /** @return Responsable|Response */
    public function show(GoodsReceipt $gr)
    {
        $gr->load([
            'po:id,po_no,status,currency_id,total,total_idr',
            'supplier:id,supplier_code,supplier_name',
            'creator:id,name',
            'lines.item:id,item_code,description',
            'lines.unit:id,code,name',
            'lines.poLine:id,po_id,qty',
        ]);

        return $this->renderAdminPage('Admin/GoodsReceipts/Show', [
            'gr' => [
                'id' => $gr->id,
                'gr_no' => $gr->gr_no,
                'date' => $gr->date?->toDateString(),
                'notes' => $gr->notes,
                'po_id' => $gr->po_id,
                'po_no' => $gr->po?->po_no,
                'po_status' => $gr->po?->status,
                'supplier' => $gr->supplier ? [
                    'id' => $gr->supplier->id,
                    'supplier_code' => $gr->supplier->supplier_code,
                    'supplier_name' => $gr->supplier->supplier_name,
                ] : null,
                'created_by_name' => $gr->creator?->name,
                'created_at' => $gr->created_at?->toDateTimeString(),
                'lines' => $gr->lines->map(fn ($line) => [
                    'id' => $line->id,
                    'po_line_id' => $line->po_line_id,
                    'item_id' => $line->item_id,
                    'item_code' => $line->item?->item_code,
                    'description' => $line->item?->description,
                    'unit_code' => $line->unit?->code,
                    'qty_received' => $line->qty_received,
                    'notes' => $line->notes,
                ])->values()->all(),
            ],
        ]);
    }

    /** @return Responsable|Response */
    public function destroy(GoodsReceipt $gr)
    {
        abort(403, 'Barang datang yang sudah diposting tidak dapat dihapus (D13: jejak stok permanen).');
    }

    /**
     * JSON: baris PO dengan sisa qty, untuk form GR (dipanggil saat pilih PO).
     */
    public function poLines(PurchaseOrder $po)
    {
        abort_unless(
            in_array($po->status, [PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED], true),
            422,
            'PO harus berstatus approved atau partially_received.',
        );

        return response()->json($this->poLinesPayload($po->id));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function poLinesPayload(int $poId): ?array
    {
        $po = PurchaseOrder::query()
            ->with(['supplier:id,supplier_code,supplier_name', 'currency:id,code', 'lines.item:id,item_code,description', 'lines.unit:id,code'])
            ->find($poId);

        if ($po === null) {
            return null;
        }

        return [
            'id' => $po->id,
            'po_no' => $po->po_no,
            'status' => $po->status,
            'date' => $po->date?->toDateString(),
            'supplier_name' => $po->supplier?->supplier_name,
            'currency_code' => $po->currency?->code,
            'tax_pct' => $po->tax_pct,
            'subtotal' => $po->subtotal,
            'tax_amount' => $po->tax_amount,
            'total' => $po->total,
            'total_idr' => $po->total_idr,
            'lines' => $po->lines->map(function (PoLine $line): array {
                $received = $line->receivedQty();

                return [
                    'id' => $line->id,
                    'item_id' => $line->item_id,
                    'item_code' => $line->item?->item_code,
                    'description' => $line->description_snapshot,
                    'unit_id' => $line->unit_id,
                    'unit_code' => $line->unit?->code,
                    'qty' => $line->qty,
                    'price' => $line->price,
                    'subtotal' => $line->subtotal,
                    'qty_received' => round($received, 3),
                    'qty_remaining' => max(0, round((float) $line->qty - $received, 3)),
                ];
            })->values()->all(),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function eligiblePoOptions(): array
    {
        return PurchaseOrder::query()
            ->with(['supplier:id,supplier_code,supplier_name'])
            ->whereIn('status', [PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED])
            ->latest('date')
            ->latest('id')
            ->get()
            ->map(fn (PurchaseOrder $po) => [
                'id' => $po->id,
                'po_no' => $po->po_no,
                'date' => $po->date?->toDateString(),
                'status' => $po->status,
                'supplier_name' => $po->supplier?->supplier_name,
                'total' => $po->total,
                'total_idr' => $po->total_idr,
            ])->values()->all();
    }
}
