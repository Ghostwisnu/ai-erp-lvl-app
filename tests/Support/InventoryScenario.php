<?php

namespace Tests\Support;

use App\Models\Currency;
use App\Models\SpkMsp;
use App\Models\SpkMspLine;
use App\Models\Supplier;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\DokumenScenario;

/**
 * Skenario uji Fase 3 (PO + Inventory) di atas DokumenScenario (BOM/SPK).
 *
 * - Supplier + 2 SPK/MSP masing-masing berisi baris material.
 * - Currency IDR (base) + USD dengan kurs 16000.
 */
class InventoryScenario
{
    /**
     * @param  array<int, string>  $permissions
     */
    public static function user(array $permissions): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create();

        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }

    /**
     * Master data inventory: supplier, 2 currency, 2 SPK/MSP dengan baris material.
     *
     * @return array<string, mixed>
     */
    public static function scenario(array $s = []): array
    {
        $s = $s === [] ? DokumenScenario::scenario() : $s;

        $supplier = Supplier::create([
            'supplier_code' => 'SUP-001',
            'supplier_name' => 'PT Supplier Uji',
            'payment_term' => 'NET 30',
        ]);

        $idr = Currency::create([
            'code' => 'IDR',
            'name' => 'Rupiah',
            'symbol' => 'Rp',
            'exchange_rate' => 1,
            'is_base' => true,
        ]);

        $usd = Currency::create([
            'code' => 'USD',
            'name' => 'US Dollar',
            'symbol' => '$',
            'exchange_rate' => 16000,
            'is_base' => false,
        ]);

        // Harga material supaya price default terisi.
        $s['materials']['fabric_utama']->update(['price' => 50000]);
        $s['materials']['fabric_rib']->update(['price' => 40000]);
        $s['materials']['benang']->update(['price' => 12000]);
        $s['materials']['bordir']->update(['price' => 7500]);
        $s['materials']['kancing']->update(['price' => 2500]);

        // Dua SPK/MSP; tiap baris mewakili material dengan kebutuhan_msp berbeda.
        $spkA = self::spk($s, 'SPK/2612/0001', [
            [$s['materials']['fabric_utama'], 10.0],
            [$s['materials']['fabric_rib'], 2.0],
        ]);

        $spkB = self::spk($s, 'SPK/2612/0002', [
            [$s['materials']['fabric_utama'], 5.5],
            [$s['materials']['benang'], 3.25],
        ]);

        return array_merge($s, [
            'supplier' => $supplier,
            'idr' => $idr,
            'usd' => $usd,
            'spk_a' => $spkA,
            'spk_b' => $spkB,
        ]);
    }

    /**
     * @param  array<int, array{0: \App\Models\Item, 1: float}>  $rows
     */
    private static function spk(array $s, string $no, array $rows): SpkMsp
    {
        $bom = \App\Models\Bom::create([
            'bom_no' => 'BOM/'.substr($no, 4),
            'date' => '2026-12-07',
            'brand_id' => $s['brand']->id,
            'fg_item_id' => $s['fg']->id,
            'status' => 'active',
            'revision' => 'R1',
        ]);

        $spk = SpkMsp::create([
            'spk_msp_no' => $no,
            'date' => '2026-12-07',
            'bom_id' => $bom->id,
            'brand_id' => $s['brand']->id,
            'fg_item_id' => $s['fg']->id,
            'status' => 'draft',
            'total_size_run' => 45,
        ]);

        foreach ($rows as [$item, $qty]) {
            SpkMspLine::create([
                'spk_msp_id' => $spk->id,
                'item_id' => $item->id,
                'line_type' => 'normal',
                'qty_spk_bom' => 1,
                'qty_msp_bom' => 1,
                'lost_pct' => 0,
                'total_spk' => $qty,
                'total_msp' => $qty,
                'kebutuhan_spk' => $qty,
                'kebutuhan_msp' => $qty,
            ]);
        }

        return $spk;
    }

    /**
     * Payload create PO dari SPK terpilih (qty = kebutuhan_msp).
     *
     * @param  array<string, mixed>  $s
     * @param  array<int, SpkMsp>  $spks
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function poPayload(array $s, array $spks, array $overrides = []): array
    {
        $lines = [];

        foreach ($spks as $spk) {
            foreach ($spk->lines as $line) {
                $lines[] = [
                    'item_id' => $line->item_id,
                    'unit_id' => $line->item->unit_id,
                    'qty' => (float) $line->kebutuhan_msp,
                    'price' => (float) $line->item->price,
                    'spk_msp_id' => $spk->id,
                    'spk_msp_line_id' => $line->id,
                ];
            }
        }

        return array_merge([
            'date' => '2026-12-07',
            'supplier_id' => $s['supplier']->id,
            'currency_id' => $s['idr']->id,
            'payment_term' => 'NET 30',
            'delivery_date' => '2026-12-20',
            'tax_pct' => 11,
            'notes' => 'PO uji',
            'lines' => $lines,
        ], $overrides);
    }
}
