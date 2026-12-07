<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\UnitRequest;
use App\Models\Unit;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UnitController extends BaseAdminController
{
    /** @return Responsable|Response */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value() ?: null;

        return $this->renderAdminPage('Admin/Units/Index', [
            'units' => Unit::query()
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
        return $this->renderAdminPage('Admin/Units/Create');
    }

    /** @return Responsable|Response */
    public function store(UnitRequest $request)
    {
        Unit::create($request->validated());

        return redirect()->route('admin.units.index')->with('success', 'Satuan berhasil dibuat.');
    }

    /** @return Responsable|Response */
    public function show(Unit $unit)
    {
        return $this->renderAdminPage('Admin/Units/Show', [
            'unit' => $unit,
        ]);
    }

    /** @return Responsable|Response */
    public function edit(Unit $unit)
    {
        return $this->renderAdminPage('Admin/Units/Edit', [
            'unit' => $unit,
        ]);
    }

    /** @return Responsable|Response */
    public function update(UnitRequest $request, Unit $unit)
    {
        $unit->update($request->validated());

        return redirect()->route('admin.units.index')->with('success', 'Satuan berhasil diubah.');
    }

    /** @return Responsable|Response */
    public function destroy(Unit $unit)
    {
        $unit->delete();

        return redirect()->route('admin.units.index')->with('success', 'Satuan berhasil dihapus.');
    }
}
