<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\DepartmentRequest;
use App\Models\Department;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DepartmentController extends BaseAdminController
{
    /** @return Responsable|Response */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value() ?: null;

        return $this->renderAdminPage('Admin/Departments/Index', [
            'departments' => Department::query()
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
        return $this->renderAdminPage('Admin/Departments/Create');
    }

    /** @return Responsable|Response */
    public function store(DepartmentRequest $request)
    {
        Department::create($request->validated());

        return redirect()->route('admin.departments.index')->with('success', 'Departemen berhasil dibuat.');
    }

    /** @return Responsable|Response */
    public function show(Department $department)
    {
        return $this->renderAdminPage('Admin/Departments/Show', [
            'department' => $department,
        ]);
    }

    /** @return Responsable|Response */
    public function edit(Department $department)
    {
        return $this->renderAdminPage('Admin/Departments/Edit', [
            'department' => $department,
        ]);
    }

    /** @return Responsable|Response */
    public function update(DepartmentRequest $request, Department $department)
    {
        $department->update($request->validated());

        return redirect()->route('admin.departments.index')->with('success', 'Departemen berhasil diubah.');
    }

    /** @return Responsable|Response */
    public function destroy(Department $department)
    {
        $department->delete();

        return redirect()->route('admin.departments.index')->with('success', 'Departemen berhasil dihapus.');
    }
}
