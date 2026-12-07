<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ItemRequest;
use App\Models\Currency;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Unit;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ItemController extends BaseAdminController
{
    /** @return Responsable|Response */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value() ?: null;
        $categoryId = $request->integer('category_id') ?: null;

        return $this->renderAdminPage('Admin/Items/Index', [
            'items' => Item::query()
                ->with(['category', 'unit', 'currency'])
                ->when($search, fn ($query) => $query->where(fn ($q) => $q
                    ->where('item_code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")))
                ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'categories' => ItemCategory::orderBy('name')->get(['id', 'code', 'name']),
            'filters' => ['search' => $search, 'category_id' => $categoryId],
        ]);
    }

    /** @return Responsable|Response */
    public function create()
    {
        return $this->renderAdminPage('Admin/Items/Create', $this->formOptions());
    }

    /** @return Responsable|Response */
    public function store(ItemRequest $request)
    {
        Item::create($request->validated());

        return redirect()->route('admin.items.index')->with('success', 'Item berhasil dibuat.');
    }

    /** @return Responsable|Response */
    public function show(Item $item)
    {
        return $this->renderAdminPage('Admin/Items/Show', [
            'item' => $item->load(['category', 'unit', 'currency']),
        ]);
    }

    /** @return Responsable|Response */
    public function edit(Item $item)
    {
        return $this->renderAdminPage('Admin/Items/Edit', array_merge([
            'item' => $item->load(['category', 'unit', 'currency']),
        ], $this->formOptions()));
    }

    /** @return Responsable|Response */
    public function update(ItemRequest $request, Item $item)
    {
        $item->update($request->validated());

        return redirect()->route('admin.items.index')->with('success', 'Item berhasil diubah.');
    }

    /** @return Responsable|Response */
    public function destroy(Item $item)
    {
        $item->delete();

        return redirect()->route('admin.items.index')->with('success', 'Item berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        return [
            'categories' => ItemCategory::orderBy('name')->get(['id', 'code', 'name']),
            'units' => Unit::orderBy('name')->get(['id', 'code', 'name']),
            'currencies' => Currency::orderBy('code')->get(['id', 'code', 'name', 'symbol']),
        ];
    }
}
