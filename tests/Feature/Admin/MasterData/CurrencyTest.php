<?php

use App\Models\Currency;
use App\Models\CurrencyRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->admin = User::factory()->create();
    foreach (['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'] as $action) {
        $this->admin->givePermissionTo(Permission::findOrCreate("currencies.{$action}", 'web'));
    }
    $this->actingAs($this->admin);
});

it('menampilkan daftar mata uang beserta histori kurs', function () {
    Currency::create(['code' => 'IDR', 'name' => 'Rupiah', 'exchange_rate' => 1, 'is_base' => true]);

    $this->get(route('admin.currencies.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Currencies/Index')
            ->has('currencies', 1)
            ->has('currencyRates'));
});

it('menyimpan mata uang baru dan otomatis mencatat kurs awal', function () {
    Currency::create(['code' => 'IDR', 'name' => 'Rupiah', 'exchange_rate' => 1, 'is_base' => true]);

    $this->post(route('admin.currencies.store'), [
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
        'exchange_rate' => 16000,
        'effective_date' => '2026-12-07',
    ])->assertRedirect(route('admin.currencies.index'));

    $usd = Currency::where('code', 'USD')->firstOrFail();
    expect($usd->is_base)->toBeFalse();

    $this->assertTrue(
        CurrencyRate::where('currency_id', $usd->id)
            ->whereDate('effective_date', '2026-12-07')
            ->where('rate', 16000)
            ->exists()
    );
});

it('menolak mata uang dasar kedua', function () {
    Currency::create(['code' => 'IDR', 'name' => 'Rupiah', 'exchange_rate' => 1, 'is_base' => true]);

    $this->post(route('admin.currencies.store'), [
        'code' => 'USD',
        'name' => 'US Dollar',
        'exchange_rate' => 16000,
        'is_base' => true,
    ])->assertSessionHasErrors('is_base');

    expect(Currency::where('is_base', true)->count())->toBe(1);
});

it('mengubah kurs menambah baris histori baru untuk tanggal berbeda', function () {
    // Baris pertama via store (kurs awal).
    $this->post(route('admin.currencies.store'), [
        'code' => 'USD',
        'name' => 'US Dollar',
        'exchange_rate' => 16000,
        'effective_date' => '2026-12-01',
    ])->assertRedirect(route('admin.currencies.index'));

    $currency = Currency::where('code', 'USD')->firstOrFail();
    expect(CurrencyRate::where('currency_id', $currency->id)->count())->toBe(1);

    // Update kurs dengan tanggal berlaku baru → histori bertambah, baris lama tetap.
    $this->put(route('admin.currencies.update', $currency), [
        'code' => 'USD',
        'name' => 'US Dollar',
        'exchange_rate' => 16250,
        'effective_date' => '2026-12-07',
    ])->assertRedirect(route('admin.currencies.index'));

    $rates = CurrencyRate::where('currency_id', $currency->id)->orderBy('effective_date')->get();

    expect($rates->count())->toBe(2)
        ->and($rates->first()->rate)->toBe('16000.000000')
        ->and($rates->last()->rate)->toBe('16250.000000')
        ->and($currency->fresh()->exchange_rate)->toBe('16250.000000');
});

it('menolak penghapusan mata uang dasar', function () {
    $idr = Currency::create(['code' => 'IDR', 'name' => 'Rupiah', 'exchange_rate' => 1, 'is_base' => true]);

    $this->delete(route('admin.currencies.destroy', $idr))
        ->assertRedirect(route('admin.currencies.index'))
        ->assertSessionHas('error');

    expect(Currency::count())->toBe(1);
});
