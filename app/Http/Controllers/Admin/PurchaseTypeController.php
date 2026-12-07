<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\PurchaseTypeRequest;
use App\Models\PurchaseType;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PurchaseTypeController extends BaseAdminController
{
    /** @return Responsable|Response */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value() ?: null;

        return $this->renderAdminPage('Admin/PurchaseTypes/Index', [
            'purchaseTypes' => PurchaseType::query()
                ->when($search, fn ($query) => $query->where('name', 'like', "%{$search}%"))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    /** @return Responsable|Response */
    public function create()
    {
        return $this->renderAdminPage('Admin/PurchaseTypes/Create');
    }

    /** @return Responsable|Response */
    public function store(PurchaseTypeRequest $request)
    {
        PurchaseType::create($request->validated());

        return redirect()->route('admin.purchase-types.index')->with('success', 'Jenis pembelian berhasil dibuat.');
    }

    /** @return Responsable|Response */
    public function show(PurchaseType $purchaseType)
    {
        return $this->renderAdminPage('Admin/PurchaseTypes/Show', [
            'purchaseType' => $purchaseType,
        ]);
    }

    /** @return Responsable|Response */
    public function edit(PurchaseType $purchaseType)
    {
        return $this->renderAdminPage('Admin/PurchaseTypes/Edit', [
            'purchaseType' => $purchaseType,
        ]);
    }

    /** @return Responsable|Response */
    public function update(PurchaseTypeRequest $request, PurchaseType $purchaseType)
    {
        $purchaseType->update($request->validated());

        return redirect()->route('admin.purchase-types.index')->with('success', 'Jenis pembelian berhasil diubah.');
    }

    /** @return Responsable|Response */
    public function destroy(PurchaseType $purchaseType)
    {
        $purchaseType->delete();

        return redirect()->route('admin.purchase-types.index')->with('success', 'Jenis pembelian berhasil dihapus.');
    }
}
