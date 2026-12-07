<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\BomRequest;
use App\Models\Bom;
use App\Models\Brand;
use App\Models\Department;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Services\BomService;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CRUD Dokumen Control → BOM.
 *
 * Pola: BaseAdminController::renderAdminPage() (auth + menus otomatis),
 * otorisasi via middleware `permission:boms.*` di routes/web.php.
 * Nomor `BOM/YYMM/####` dibuat transaksional oleh DocumentNumberService.
 */
class BomController extends BaseAdminController
{
    public function __construct(private readonly BomService $service) {}

    /** @return Responsable|Response */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value() ?: null;
        $brandId = $request->integer('brand_id') ?: null;
        $status = $request->string('status')->trim()->value() ?: null;

        $boms = Bom::query()
            ->with(['brand:id,code,name', 'fgItem:id,item_code,description'])
            ->withCount('lines')
            ->when($search, fn ($query) => $query->where(fn ($q) => $q
                ->where('bom_no', 'like', "%{$search}%")
                ->orWhere('revision', 'like', "%{$search}%")
                ->orWhereHas('fgItem', fn ($item) => $item
                    ->where('item_code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%"))))
            ->when($brandId, fn ($query) => $query->where('brand_id', $brandId))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('date')
            ->paginate(15)
            ->withQueryString();

        return $this->renderAdminPage('Admin/Boms/Index', [
            'boms' => $boms,
            'brands' => Brand::orderBy('name')->get(['id', 'code', 'name']),
            'filters' => ['search' => $search, 'brand_id' => $brandId, 'status' => $status],
        ]);
    }

    /** @return Responsable|Response */
    public function create()
    {
        return $this->renderAdminPage('Admin/Boms/Create', $this->formOptions());
    }

    /** @return Responsable|Response */
    public function store(BomRequest $request)
    {
        $bom = $this->service->create($request->validated());

        return redirect()->route('admin.bom.show', $bom)
            ->with('success', "BOM {$bom->bom_no} berhasil dibuat.");
    }

    /** @return Responsable|Response */
    public function show(Bom $bom)
    {
        return $this->renderAdminPage('Admin/Boms/Show', [
            'bom' => $this->bomPayload($bom),
        ]);
    }

    /** @return Responsable|Response */
    public function edit(Bom $bom)
    {
        return $this->renderAdminPage('Admin/Boms/Edit', array_merge([
            'bom' => $this->bomPayload($bom),
        ], $this->formOptions()));
    }

    /** @return Responsable|Response */
    public function update(BomRequest $request, Bom $bom)
    {
        $bom = $this->service->update($bom, $request->validated());

        return redirect()->route('admin.bom.show', $bom)
            ->with('success', "BOM {$bom->bom_no} berhasil diubah.");
    }

    /** @return Responsable|Response */
    public function destroy(Bom $bom)
    {
        $bom->delete();

        return redirect()->route('admin.bom.index')
            ->with('success', "BOM {$bom->bom_no} berhasil dihapus.");
    }

    /**
     * Shape BOM untuk Inertia: header + lines (item, unit, departemen, range).
     *
     * @return array<string, mixed>
     */
    private function bomPayload(Bom $bom): array
    {
        $bom->load([
            'brand.sizeRuns' => fn ($query) => $query->orderBy('order'),
            'fgItem.category',
            'fgItem.unit',
            'lines.item.category',
            'lines.item.unit',
            'lines.department',
            'lines.sizeRanges' => fn ($query) => $query->orderBy('order'),
            'creator:id,name',
        ]);

        return [
            'id' => $bom->id,
            'bom_no' => $bom->bom_no,
            'date' => $bom->date?->toDateString(),
            'brand_id' => $bom->brand_id,
            'brand' => $bom->brand ? ['id' => $bom->brand->id, 'code' => $bom->brand->code, 'name' => $bom->brand->name] : null,
            'fg_item_id' => $bom->fg_item_id,
            'fg_item' => $bom->fgItem ? [
                'id' => $bom->fgItem->id,
                'item_code' => $bom->fgItem->item_code,
                'description' => $bom->fgItem->description,
                'unit_code' => $bom->fgItem->unit?->code,
                'category_code' => $bom->fgItem->category?->code,
            ] : null,
            'revision' => $bom->revision,
            'status' => $bom->status,
            'notes' => $bom->notes,
            'created_by' => $bom->created_by,
            'created_by_name' => $bom->creator?->name,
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
                'category_code' => $line->item?->category?->code,
                'qty_spk' => $line->qty_spk,
                'qty_msp' => $line->qty_msp,
                'lost_pct' => $line->lost_pct,
                'bsj_hfg' => $line->bsj_hfg,
                'note' => $line->note,
                'department_id' => $line->department_id,
                'department_name' => $line->department?->name,
                'line_type' => $line->line_type,
                'size_range_ids' => $line->sizeRanges->pluck('id')->map(fn ($id) => (int) $id)->all(),
                'size_range_names' => $line->sizeRanges->pluck('size_name')->values()->all(),
            ])->values()->all(),
        ];
    }

    /**
     * Opsi form BOM: brand (+ size run milik brand), item FG, item material,
     * departemen. Frontend memakai `size_runs` per brand untuk dropdown range.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        $fgCategoryIds = ItemCategory::query()->where('code', 'FG')->pluck('id');
        $lineCategoryIds = ItemCategory::query()->whereIn('code', ['MAT', 'HFG'])->pluck('id');

        $brands = Brand::query()
            ->with(['sizeRuns' => fn ($query) => $query->orderBy('order')])
            ->orderBy('name')
            ->get();

        $mapItems = fn ($query) => $query
            ->with(['category:id,code,name', 'unit:id,code,name'])
            ->orderBy('item_code')
            ->get(['id', 'item_code', 'description', 'category_id', 'unit_id'])
            ->map(fn (Item $item) => [
                'id' => $item->id,
                'item_code' => $item->item_code,
                'description' => $item->description,
                'category_code' => $item->category?->code,
                'unit_code' => $item->unit?->code,
            ])->values()->all();

        return [
            'brands' => $brands->map(fn (Brand $brand) => [
                'id' => $brand->id,
                'code' => $brand->code,
                'name' => $brand->name,
                'size_runs' => $brand->sizeRuns->map(fn ($size) => [
                    'id' => $size->id, 'size_name' => $size->size_name, 'order' => $size->order,
                ])->values()->all(),
            ])->values()->all(),
            'fg_items' => $mapItems(Item::query()->whereIn('category_id', $fgCategoryIds)),
            'material_items' => $mapItems(Item::query()->whereIn('category_id', $lineCategoryIds)),
            'departments' => Department::orderBy('name')->get(['id', 'code', 'name']),
        ];
    }
}
