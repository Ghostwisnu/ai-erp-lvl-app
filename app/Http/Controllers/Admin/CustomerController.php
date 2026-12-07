<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CustomerRequest;
use App\Models\Customer;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerController extends BaseAdminController
{
    /** @return Responsable|Response */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value() ?: null;

        return $this->renderAdminPage('Admin/Customers/Index', [
            'customers' => Customer::query()
                ->when($search, fn ($query) => $query->where(fn ($q) => $q
                    ->where('customer_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    /** @return Responsable|Response */
    public function create()
    {
        return $this->renderAdminPage('Admin/Customers/Create');
    }

    /** @return Responsable|Response */
    public function store(CustomerRequest $request)
    {
        Customer::create($request->validated());

        return redirect()->route('admin.customers.index')->with('success', 'Customer berhasil dibuat.');
    }

    /** @return Responsable|Response */
    public function show(Customer $customer)
    {
        return $this->renderAdminPage('Admin/Customers/Show', [
            'customer' => $customer,
        ]);
    }

    /** @return Responsable|Response */
    public function edit(Customer $customer)
    {
        return $this->renderAdminPage('Admin/Customers/Edit', [
            'customer' => $customer,
        ]);
    }

    /** @return Responsable|Response */
    public function update(CustomerRequest $request, Customer $customer)
    {
        $customer->update($request->validated());

        return redirect()->route('admin.customers.index')->with('success', 'Customer berhasil diubah.');
    }

    /** @return Responsable|Response */
    public function destroy(Customer $customer)
    {
        $customer->delete();

        return redirect()->route('admin.customers.index')->with('success', 'Customer berhasil dihapus.');
    }
}
