<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\PurchaseOrderRequest;
use App\Models\Currency;
use App\Models\Item;
use App\Models\PoLine;
use App\Models\PoLinePhoto;
use App\Models\PurchaseOrder;
use App\Models\SpkMsp;
use App\Models\Supplier;
use App\Models\Unit;
use App\Services\PurchaseOrderService;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Purchase Order (Dokumen Control) — multi-SPK (D10), qty dari MSP (D11),
 * kurs snapshot + total IDR (D12), foto per baris, approval berjenjang.
 *
 * Route name `admin.po.*` (bukan `spks.po_number` — R2).
 */
class PurchaseOrderController extends BaseAdminController
{
    public function __construct(private readonly PurchaseOrderService $service) {}

    /** @return Responsable|Response */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value() ?: null;
        $status = $request->string('status')->trim()->value() ?: null;
        $supplierId = $request->integer('supplier_id') ?: null;

        $orders = PurchaseOrder::query()
            ->with(['supplier:id,supplier_code,supplier_name', 'currency:id,code,symbol'])
            ->withCount('lines')
            ->when($search, fn ($query) => $query->where(fn ($q) => $q
                ->where('po_no', 'like', "%{$search}%")
                ->orWhereHas('supplier', fn ($sup) => $sup
                    ->where('supplier_name', 'like', "%{$search}%")
                    ->orWhere('supplier_code', 'like', "%{$search}%"))))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($supplierId, fn ($query) => $query->where('supplier_id', $supplierId))
            ->latest('date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return $this->renderAdminPage('Admin/PurchaseOrders/Index', [
            'purchase_orders' => $orders,
            'suppliers' => $this->supplierOptions(),
            'statuses' => $this->statusOptions(),
            'filters' => ['search' => $search, 'status' => $status, 'supplier_id' => $supplierId],
        ]);
    }

    /** @return Responsable|Response */
    public function create(Request $request)
    {
        $spkIds = array_map('intval', (array) $request->input('spk_msp_ids', []));

        return $this->renderAdminPage('Admin/PurchaseOrders/Create', [
            'suppliers' => $this->supplierOptions(),
            'currencies' => $this->currencyOptions(),
            'units' => $this->unitOptions(),
            'spk_msps' => $this->spkOptions(),
            'selected_spk_msp_ids' => $spkIds,
            'default_lines' => $this->service->defaultLinesFromSpks($spkIds),
            'spk_lines_by_spk' => $this->spkLinesForPicker(),
        ]);
    }

    /** @return Responsable|Response */
    public function store(PurchaseOrderRequest $request)
    {
        $data = $request->validated();
        $po = $this->service->create($data, $data['lines'], $request->photosByLineIndex());

        return redirect()->route('admin.po.show', $po)
            ->with('success', "PO {$po->po_no} berhasil dibuat.");
    }

    /** @return Responsable|Response */
    public function show(PurchaseOrder $po)
    {
        return $this->renderAdminPage('Admin/PurchaseOrders/Show', [
            'po' => $this->payload($po),
            'statuses' => $this->statusOptions(),
            'can_approve' => $this->canApprove(),
        ]);
    }

    /** @return Responsable|Response */
    public function edit(PurchaseOrder $po)
    {
        return $this->renderAdminPage('Admin/PurchaseOrders/Edit', [
            'po' => $this->payload($po),
            'suppliers' => $this->supplierOptions(),
            'currencies' => $this->currencyOptions(),
            'units' => $this->unitOptions(),
            'spk_msps' => $this->spkOptions(),
            'spk_lines_by_spk' => $this->spkLinesForPicker(),
        ]);
    }

    /** @return Responsable|Response */
    public function update(PurchaseOrderRequest $request, PurchaseOrder $po)
    {
        $data = $request->validated();
        $this->service->update($po, $data, $data['lines'], $request->photosByLineIndex());

        return redirect()->route('admin.po.show', $po)
            ->with('success', "PO {$po->po_no} berhasil diubah.");
    }

    /** @return Responsable|Response */
    public function destroy(PurchaseOrder $po)
    {
        $this->service->delete($po);

        return redirect()->route('admin.po.index')
            ->with('success', "PO {$po->po_no} berhasil dihapus.");
    }

    /**
     * Transisi status (D10). Approve/reject hanya untuk role approver (D15).
     *
     * @return Responsable|Response
     */
    public function transition(Request $request, PurchaseOrder $po)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(PurchaseOrder::TRANSITIONS))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $to = $validated['status'];

        if (in_array($to, [PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_REJECTED], true)
            && ! $this->canApprove()) {
            abort(403, 'Hanya role approver (purchasing/admin) yang boleh menyetujui atau menolak PO.');
        }

        $this->service->transition($po, $to, $validated['note'] ?? null);

        return redirect()->route('admin.po.show', $po)
            ->with('success', "Status PO {$po->po_no} diubah menjadi {$to}.");
    }

    /** Tambah foto ke satu baris PO (multipart). */
    public function storePhotos(Request $request, PurchaseOrder $po, PoLine $line): Response
    {
        abort_unless($line->po_id === $po->id, 404);

        $request->validate([
            'photos' => ['required', 'array', 'min:1'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'photos.*.mimes' => 'Foto harus berformat JPG atau PNG.',
            'photos.*.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $this->service->addPhotos($line, $request->file('photos'));

        return redirect()->route('admin.po.show', $po)
            ->with('success', 'Foto baris berhasil diunggah.');
    }

    /** Hapus satu foto baris PO. */
    public function destroyPhoto(PurchaseOrder $po, PoLinePhoto $photo): Response
    {
        abort_unless($photo->poLine?->po_id === $po->id, 404);

        $this->service->deletePhoto($photo);

        return redirect()->route('admin.po.show', $po)
            ->with('success', 'Foto baris berhasil dihapus.');
    }

    /**
     * JSON: baris default dari SPK/MSP terpilih (qty = kebutuhan_msp, D11).
     * Dipakai form create saat user menambah SPK ke picker.
     */
    public function previewLines(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'spk_msp_ids' => ['required', 'array', 'min:1'],
            'spk_msp_ids.*' => ['integer', Rule::exists('spk_msps', 'id')->whereNull('deleted_at')],
        ]);

        $lines = $this->service->defaultLinesFromSpks($validated['spk_msp_ids']);

        return response()->json([
            'lines' => $lines,
            'spk_count' => count(array_unique($validated['spk_msp_ids'])),
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(PurchaseOrder $po): array
    {
        $po->load([
            'supplier:id,supplier_code,supplier_name,address,phone,email,payment_term',
            'currency:id,code,name,symbol',
            'creator:id,name',
            'approver:id,name',
            'lines.item:id,item_code,description',
            'lines.unit:id,code,name',
            'lines.spkMsp:id,spk_msp_no',
            'lines.photos',
            'statusHistories.user:id,name',
            'goodsReceipts.lines',
        ]);

        return [
            'id' => $po->id,
            'po_no' => $po->po_no,
            'date' => $po->date?->toDateString(),
            'delivery_date' => $po->delivery_date?->toDateString(),
            'status' => $po->status,
            'payment_term' => $po->payment_term,
            'notes' => $po->notes,
            'currency_id' => $po->currency_id,
            'currency_code' => $po->currency?->code,
            'exchange_rate' => $po->exchange_rate,
            'tax_pct' => $po->tax_pct,
            'subtotal' => $po->subtotal,
            'tax_amount' => $po->tax_amount,
            'total' => $po->total,
            'total_idr' => $po->total_idr,
            'supplier_id' => $po->supplier_id,
            'supplier' => $po->supplier ? [
                'id' => $po->supplier->id,
                'supplier_code' => $po->supplier->supplier_code,
                'supplier_name' => $po->supplier->supplier_name,
                'address' => $po->supplier->address,
                'phone' => $po->supplier->phone,
                'email' => $po->supplier->email,
                'payment_term' => $po->supplier->payment_term,
            ] : null,
            'created_by_name' => $po->creator?->name,
            'approved_by_name' => $po->approver?->name,
            'approved_at' => $po->approved_at?->toDateTimeString(),
            'allowed_transitions' => PurchaseOrder::TRANSITIONS[$po->status] ?? [],
            'lines' => $po->lines->map(fn (PoLine $line) => [
                'id' => $line->id,
                'item_id' => $line->item_id,
                'item_code' => $line->item?->item_code,
                'description_snapshot' => $line->description_snapshot,
                'unit_id' => $line->unit_id,
                'unit_code' => $line->unit?->code,
                'qty' => $line->qty,
                'price' => $line->price,
                'subtotal' => $line->subtotal,
                'spk_msp_id' => $line->spk_msp_id,
                'spk_msp_no' => $line->spkMsp?->spk_msp_no,
                'spk_msp_line_id' => $line->spk_msp_line_id,
                'qty_received' => round($line->receivedQty(), 3),
                'qty_remaining' => max(0, round((float) $line->qty - $line->receivedQty(), 3)),
                'photos' => $line->photos->map(fn (PoLinePhoto $photo) => [
                    'id' => $photo->id,
                    'path' => $photo->path,
                    'url' => $photo->url(),
                    'original_name' => $photo->original_name,
                    'mime' => $photo->mime,
                    'size' => $photo->size,
                ])->values()->all(),
            ])->values()->all(),
            'status_histories' => $po->statusHistories->map(fn ($history) => [
                'id' => $history->id,
                'from_status' => $history->from_status,
                'to_status' => $history->to_status,
                'note' => $history->note,
                'user_name' => $history->user?->name,
                'created_at' => $history->created_at?->toDateTimeString(),
            ])->values()->all(),
            'goods_receipts' => $po->goodsReceipts->map(fn ($gr) => [
                'id' => $gr->id,
                'gr_no' => $gr->gr_no,
                'date' => $gr->date?->toDateString(),
                'lines_count' => $gr->lines->count(),
            ])->values()->all(),
        ];
    }

    /** True bila user boleh approve/reject (D10/D15): permission `po.approve` atau role approver. */
    private function canApprove(): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        return $user->can('po.approve') || $user->hasAnyRole(['super-admin', 'admin', 'purchasing']);
    }

    /** Daftar status PO untuk filter/badge (D10). @return array<int, array<string, mixed>> */
    private function statusOptions(): array
    {
        $labels = [
            PurchaseOrder::STATUS_DRAFT => 'Draft',
            PurchaseOrder::STATUS_SUBMITTED => 'Submitted',
            PurchaseOrder::STATUS_APPROVED => 'Approved',
            PurchaseOrder::STATUS_PARTIALLY_RECEIVED => 'Diterima Sebagian',
            PurchaseOrder::STATUS_RECEIVED => 'Diterima Penuh',
            PurchaseOrder::STATUS_CLOSED => 'Closed',
            PurchaseOrder::STATUS_REJECTED => 'Rejected',
        ];

        return array_map(
            fn (string $value, string $label) => ['value' => $value, 'label' => $label],
            array_keys($labels),
            $labels,
        );
    }

    /** @return array<int, array<string, mixed>> */
    private function supplierOptions(): array
    {
        return Supplier::query()
            ->orderBy('supplier_name')
            ->get(['id', 'supplier_code', 'supplier_name', 'payment_term'])
            ->map(fn (Supplier $supplier) => [
                'id' => $supplier->id,
                'supplier_code' => $supplier->supplier_code,
                'supplier_name' => $supplier->supplier_name,
                'payment_term' => $supplier->payment_term,
            ])->values()->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function currencyOptions(): array
    {
        return Currency::query()
            ->orderByDesc('is_base')
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'symbol', 'exchange_rate', 'is_base'])
            ->map(fn (Currency $currency) => [
                'id' => $currency->id,
                'code' => $currency->code,
                'name' => $currency->name,
                'symbol' => $currency->symbol,
                'exchange_rate' => $currency->exchange_rate,
                'is_base' => $currency->is_base,
            ])->values()->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function unitOptions(): array
    {
        return Unit::query()
            ->orderBy('code')
            ->get(['id', 'code', 'name'])
            ->map(fn (Unit $unit) => [
                'id' => $unit->id,
                'code' => $unit->code,
                'name' => $unit->name,
            ])->values()->all();
    }

    /** Pilihan SPK/MSP untuk picker multi-select. @return array<int, array<string, mixed>> */
    private function spkOptions(): array
    {
        return SpkMsp::query()
            ->with(['brand:id,code,name', 'fgItem:id,item_code,description'])
            ->withCount('lines')
            ->latest('date')
            ->latest('id')
            ->get()
            ->map(fn (SpkMsp $spk) => [
                'id' => $spk->id,
                'spk_msp_no' => $spk->spk_msp_no,
                'date' => $spk->date?->toDateString(),
                'status' => $spk->status,
                'brand_name' => $spk->brand?->name,
                'fg_item_code' => $spk->fgItem?->item_code,
                'fg_item_description' => $spk->fgItem?->description,
                'total_size_run' => $spk->total_size_run,
                'lines_count' => $spk->lines_count,
            ])->values()->all();
    }

    /**
     * Baris MSP per SPK (qty = kebutuhan_msp) untuk prefill tanpa round-trip.
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function spkLinesForPicker(): array
    {
        $ids = SpkMsp::query()->pluck('id')->all();

        $grouped = [];
        foreach ($this->service->defaultLinesFromSpks($ids) as $line) {
            $grouped[$line['spk_msp_id']][] = $line;
        }

        return $grouped;
    }
}
