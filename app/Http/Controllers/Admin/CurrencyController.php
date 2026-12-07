<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CurrencyRequest;
use App\Models\Currency;
use App\Models\CurrencyRate;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CurrencyController extends BaseAdminController
{
    /** @return Responsable|Response */
    public function index()
    {
        return $this->renderAdminPage('Admin/Currencies/Index', [
            'currencies' => Currency::with('rates')
                ->withCount('rates')
                ->orderBy('is_base', 'desc')
                ->orderBy('code')
                ->get(),
            'currencyRates' => CurrencyRate::with('currency')->latest('effective_date')->get(),
        ]);
    }

    /** @return Responsable|Response */
    public function create()
    {
        return $this->renderAdminPage('Admin/Currencies/Create');
    }

    /** @return Responsable|Response */
    public function store(CurrencyRequest $request)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $currency = Currency::create($data);
            $this->syncRate($currency);
        });

        return redirect()->route('admin.currencies.index')->with('success', 'Mata uang berhasil dibuat.');
    }

    /** @return Responsable|Response */
    public function show(Currency $currency)
    {
        return $this->renderAdminPage('Admin/Currencies/Show', [
            'currency' => $currency->load('rates'),
        ]);
    }

    /** @return Responsable|Response */
    public function edit(Currency $currency)
    {
        return $this->renderAdminPage('Admin/Currencies/Edit', [
            'currency' => $currency,
        ]);
    }

    /** @return Responsable|Response */
    public function update(CurrencyRequest $request, Currency $currency)
    {
        $currency->update($request->validated());
        $this->syncRate($currency);

        return redirect()->route('admin.currencies.index')->with('success', 'Mata uang berhasil diubah.');
    }

    /** @return Responsable|Response */
    public function destroy(Currency $currency)
    {
        if ($currency->is_base) {
            return redirect()->route('admin.currencies.index')->with('error', 'Mata uang dasar tidak dapat dihapus.');
        }

        $currency->delete();

        return redirect()->route('admin.currencies.index')->with('success', 'Mata uang berhasil dihapus.');
    }

    /** Tambah histori kurs untuk effective_date (default hari ini) agar dokumen lama tetap stabil. */
    private function syncRate(Currency $currency): void
    {
        CurrencyRate::updateOrCreate(
            [
                'currency_id' => $currency->id,
                'effective_date' => $currency->effective_date?->toDateString() ?? now()->toDateString(),
            ],
            ['rate' => $currency->exchange_rate],
        );
    }
}
