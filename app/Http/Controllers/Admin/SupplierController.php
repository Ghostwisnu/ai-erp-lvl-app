<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SupplierController extends BaseAdminController
{
    /** @return Responsable|Response */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value() ?: null;

        return $this->renderAdminPage('Admin/Suppliers/Index', [
            'suppliers' => Supplier::query()
                ->when($search, fn ($query) => $query->where(fn ($q) => $q
                    ->where('supplier_code', 'like', "%{$search}%")
                    ->orWhere('supplier_name', 'like', "%{$search}%")))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    /** @return Responsable|Response */
    public function create()
    {
        return $this->renderAdminPage('Admin/Suppliers/Create');
    }

    /** @return Responsable|Response */
    public function store(SupplierRequest $request)
    {
        Supplier::create($request->validated());

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier berhasil dibuat.');
    }

    /** @return Responsable|Response */
    public function show(Supplier $supplier)
    {
        return $this->renderAdminPage('Admin/Suppliers/Show', [
            'supplier' => $supplier,
        ]);
    }

    /** @return Responsable|Response */
    public function edit(Supplier $supplier)
    {
        return $this->renderAdminPage('Admin/Suppliers/Edit', [
            'supplier' => $supplier,
        ]);
    }

    /** @return Responsable|Response */
    public function update(SupplierRequest $request, Supplier $supplier)
    {
        $supplier->update($request->validated());

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier berhasil diubah.');
    }

    /** @return Responsable|Response */
    public function destroy(Supplier $supplier)
    {
        $supplier->delete();

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier berhasil dihapus.');
    }
}
