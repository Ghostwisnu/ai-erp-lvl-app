<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ItemCategoryRequest;
use App\Models\ItemCategory;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ItemCategoryController extends BaseAdminController
{
    /** @return Responsable|Response */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value() ?: null;

        return $this->renderAdminPage('Admin/ItemCategories/Index', [
            'itemCategories' => ItemCategory::query()
                ->when($search, fn ($query) => $query->where(fn ($q) => $q
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    /** @return Responsable|Response */
    public function create()
    {
        return $this->renderAdminPage('Admin/ItemCategories/Create');
    }

    /** @return Responsable|Response */
    public function store(ItemCategoryRequest $request)
    {
        ItemCategory::create($request->validated());

        return redirect()->route('admin.item-categories.index')->with('success', 'Kategori item berhasil dibuat.');
    }

    /** @return Responsable|Response */
    public function show(ItemCategory $itemCategory)
    {
        return $this->renderAdminPage('Admin/ItemCategories/Show', [
            'itemCategory' => $itemCategory,
        ]);
    }

    /** @return Responsable|Response */
    public function edit(ItemCategory $itemCategory)
    {
        return $this->renderAdminPage('Admin/ItemCategories/Edit', [
            'itemCategory' => $itemCategory,
        ]);
    }

    /** @return Responsable|Response */
    public function update(ItemCategoryRequest $request, ItemCategory $itemCategory)
    {
        $itemCategory->update($request->validated());

        return redirect()->route('admin.item-categories.index')->with('success', 'Kategori item berhasil diubah.');
    }

    /** @return Responsable|Response */
    public function destroy(ItemCategory $itemCategory)
    {
        $itemCategory->delete();

        return redirect()->route('admin.item-categories.index')->with('success', 'Kategori item berhasil dihapus.');
    }
}
