<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\SpkMspRequest;
use App\Models\Bom;
use App\Models\Brand;
use App\Models\SpkMsp;
use App\Services\SpkMspService;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CRUD Dokumen Control → SPK / MSP.
 *
 * BUKAN `produksi.spks` (SPK produksi lama, R2). Route name `admin.spk-msp.*`.
 * Snapshot `bom_lines` → `spk_msp_lines` + hitung D2 lewat SpkMspService.
 */
class SpkMspController extends BaseAdminController
{
    public function __construct(private readonly SpkMspService $service) {}

    /** @return Responsable|Response */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value() ?: null;
        $brandId = $request->integer('brand_id') ?: null;
        $status = $request->string('status')->trim()->value() ?: null;

        $spkMsps = SpkMsp::query()
            ->with(['brand:id,code,name', 'fgItem:id,item_code,description', 'bom:id,bom_no,revision'])
            ->withCount('lines')
            ->when($search, fn ($query) => $query->where(fn ($q) => $q
                ->where('spk_msp_no', 'like', "%{$search}%")
                ->orWhereHas('bom', fn ($bom) => $bom->where('bom_no', 'like', "%{$search}%"))
                ->orWhereHas('fgItem', fn ($item) => $item
                    ->where('item_code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%"))))
            ->when($brandId, fn ($query) => $query->where('brand_id', $brandId))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('date')
            ->paginate(15)
            ->withQueryString();

        return $this->renderAdminPage('Admin/SpkMsp/Index', [
            'spk_msps' => $spkMsps,
            'brands' => Brand::orderBy('name')->get(['id', 'code', 'name']),
            'filters' => ['search' => $search, 'brand_id' => $brandId, 'status' => $status],
        ]);
    }

    /** @return Responsable|Response */
    public function create(Request $request)
    {
        $bomId = $request->integer('bom_id') ?: null;

        return $this->renderAdminPage('Admin/SpkMsp/Create', [
            'boms' => $this->bomOptions(),
            'selected_bom_id' => $bomId,
            'selected_bom' => $bomId ? $this->bomPayload($bomId) : null,
        ]);
    }

    /** @return Responsable|Response */
    public function store(SpkMspRequest $request)
    {
        $spk = $this->service->createFromBom($request->validated(), $request->validated()['sizes']);

        return redirect()->route('admin.spk-msp.show', $spk)
            ->with('success', "SPK/MSP {$spk->spk_msp_no} berhasil dibuat.");
    }

    /** @return Responsable|Response */
    public function show(SpkMsp $spkMsp)
    {
        return $this->renderAdminPage('Admin/SpkMsp/Show', [
            'spk_msp' => $this->payload($spkMsp),
        ]);
    }

    /** @return Responsable|Response */
    public function edit(SpkMsp $spkMsp)
    {
        return $this->renderAdminPage('Admin/SpkMsp/Edit', [
            'spk_msp' => $this->payload($spkMsp),
            'boms' => $this->bomOptions(),
        ]);
    }

    /** @return Responsable|Response */
    public function update(SpkMspRequest $request, SpkMsp $spkMsp)
    {
        $data = $request->validated();

        $spkMsp->update([
            'date' => $data['date'],
            'status' => $data['status'],
            'notes' => $data['notes'] ?? null,
        ]);

        $this->service->recalculate($spkMsp, $data['sizes']);

        return redirect()->route('admin.spk-msp.show', $spkMsp)
            ->with('success', "SPK/MSP {$spkMsp->spk_msp_no} berhasil diubah.");
    }

    /** @return Responsable|Response */
    public function destroy(SpkMsp $spkMsp)
    {
        $spkMsp->delete();

        return redirect()->route('admin.spk-msp.index')
            ->with('success', "SPK/MSP {$spkMsp->spk_msp_no} berhasil dihapus.");
    }

    /**
     * Preview hitungan tanpa menyimpan (dipakai UI untuk menampilkan baris
     * material sebelum dokumen disimpan). JSON, bukan halaman Inertia.
     */
    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bom_id' => ['required', 'integer', 'exists:boms,id'],
            'sizes' => ['array'],
            'sizes.*.size_run_id' => ['integer'],
            'sizes.*.qty' => ['numeric', 'min:0'],
        ]);

        $bom = Bom::query()->findOrFail($validated['bom_id']);
        $result = $this->service->preview($bom, $validated['sizes'] ?? []);

        return response()->json($result);
    }

    /**
     * Shape Inertia untuk halaman detail/edit SPK-MSP.
     *
     * @return array<string, mixed>
     */
    private function payload(SpkMsp $spk): array
    {
        $spk->load([
            'brand.sizeRuns' => fn ($query) => $query->orderBy('order'),
            'fgItem.category',
            'fgItem.unit',
            'bom:id,bom_no,revision,status,date',
            'sizes.sizeRun',
            'lines.item.unit',
            'lines.department',
            'creator:id,name',
        ]);

        return [
            'id' => $spk->id,
            'spk_msp_no' => $spk->spk_msp_no,
            'date' => $spk->date?->toDateString(),
            'status' => $spk->status,
            'notes' => $spk->notes,
            'total_size_run' => $spk->total_size_run,
            'bom_id' => $spk->bom_id,
            'bom_no' => $spk->bom?->bom_no,
            'bom_revision' => $spk->bom?->revision,
            'brand_id' => $spk->brand_id,
            'brand' => $spk->brand ? ['id' => $spk->brand->id, 'code' => $spk->brand->code, 'name' => $spk->brand->name] : null,
            'fg_item_id' => $spk->fg_item_id,
            'fg_item' => $spk->fgItem ? [
                'id' => $spk->fgItem->id,
                'item_code' => $spk->fgItem->item_code,
                'description' => $spk->fgItem->description,
                'unit_code' => $spk->fgItem->unit?->code,
            ] : null,
            'created_by_name' => $spk->creator?->name,
            'size_runs' => $spk->brand
                ? $spk->brand->sizeRuns->map(fn ($size) => [
                    'id' => $size->id, 'size_name' => $size->size_name, 'order' => $size->order,
                ])->values()->all()
                : [],
            'sizes' => $spk->sizes->map(fn ($size) => [
                'id' => $size->id,
                'size_run_id' => $size->size_run_id,
                'size_name' => $size->sizeRun?->size_name,
                'qty' => $size->qty,
            ])->values()->all(),
            'lines' => $spk->lines->map(fn ($line) => [
                'id' => $line->id,
                'item_id' => $line->item_id,
                'item_code' => $line->item?->item_code,
                'item_description' => $line->item?->description,
                'unit_code' => $line->item?->unit?->code,
                'department_id' => $line->department_id,
                'department_name' => $line->department?->name,
                'line_type' => $line->line_type,
                'qty_spk_bom' => $line->qty_spk_bom,
                'qty_msp_bom' => $line->qty_msp_bom,
                'lost_pct' => $line->lost_pct,
                'bsj_hfg' => $line->bsj_hfg,
                'note' => $line->note,
                'size_range_ids' => $line->sizeRangeIds(),
                'size_range_names' => $line->sizeRangeNames(),
                'total_spk' => $line->total_spk,
                'total_msp' => $line->total_msp,
                'kebutuhan_spk' => $line->kebutuhan_spk,
                'kebutuhan_msp' => $line->kebutuhan_msp,
            ])->values()->all(),
        ];
    }

    /**
     * Ringkasan BOM untuk dropdown pemilihan BOM.
     *
     * @return array<int, array<string, mixed>>
     */
    private function bomOptions(): array
    {
        return Bom::query()
            ->with(['brand:id,code,name', 'fgItem:id,item_code,description'])
            ->withCount('lines')
            ->latest('date')
            ->get()
            ->map(fn (Bom $bom) => [
                'id' => $bom->id,
                'bom_no' => $bom->bom_no,
                'date' => $bom->date?->toDateString(),
                'revision' => $bom->revision,
                'status' => $bom->status,
                'brand_id' => $bom->brand_id,
                'brand_name' => $bom->brand?->name,
                'fg_item_id' => $bom->fg_item_id,
                'fg_item_code' => $bom->fgItem?->item_code,
                'fg_item_description' => $bom->fgItem?->description,
                'lines_count' => $bom->lines_count,
            ])->values()->all();
    }

    /**
     * Payload BOM terpilih: header + size run brand + baris material (untuk
     * form input qty per size di halaman Create SPK/MSP).
     *
     * @return array<string, mixed>|null
     */
    private function bomPayload(int $bomId): ?array
    {
        $bom = Bom::query()
            ->with([
                'brand.sizeRuns' => fn ($query) => $query->orderBy('order'),
                'fgItem.unit',
                'lines.item.unit',
                'lines.sizeRanges' => fn ($query) => $query->orderBy('order'),
            ])
            ->find($bomId);

        if ($bom === null) {
            return null;
        }

        return [
            'id' => $bom->id,
            'bom_no' => $bom->bom_no,
            'date' => $bom->date?->toDateString(),
            'revision' => $bom->revision,
            'status' => $bom->status,
            'brand_id' => $bom->brand_id,
            'brand_name' => $bom->brand?->name,
            'fg_item_id' => $bom->fg_item_id,
            'fg_item_code' => $bom->fgItem?->item_code,
            'fg_item_description' => $bom->fgItem?->description,
            'size_runs' => $bom->brand
                ? $bom->brand->sizeRuns->map(fn ($size) => [
                    'id' => $size->id, 'size_name' => $size->size_name, 'order' => $size->order,
                ])->values()->all()
                : [],
            'lines' => $bom->lines->map(fn ($line) => [
                'id' => $line->id,
                'item_id' => $line->item_id,
                'item_code' => $line->item?->item_code,
                'item_description' => $line->item?->description,
                'unit_code' => $line->item?->unit?->code,
                'line_type' => $line->line_type,
                'qty_spk_bom' => $line->qty_spk,
                'qty_msp_bom' => $line->qty_msp,
                'lost_pct' => $line->lost_pct,
                'bsj_hfg' => $line->bsj_hfg,
                'size_range_ids' => $line->sizeRanges->pluck('id')->map(fn ($id) => (int) $id)->all(),
                'size_range_names' => $line->sizeRanges->pluck('size_name')->values()->all(),
            ])->values()->all(),
        ];
    }
}
