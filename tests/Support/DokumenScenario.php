<?php

namespace Tests\Support;

use App\Models\Brand;
use App\Models\Department;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Unit;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Skenario uji Dokumen Control (BOM + SPK/MSP) mengikuti contoh angka
 * PRD-lite bagian 5.2: FG "Kaos Polo Pria" (FG-TS-1001), size run
 * S/M/L/XL = 10/15/12/8 → total_size_run 45.
 *
 * Autoload lewat PSR-4 `Tests\` (composer.json autoload-dev).
 */
class DokumenScenario
{
    /**
     * Buat user baru + permission tertentu lalu login.
     *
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
     * Master data minimal: kategori, satuan, brand + size run, departemen,
     * item FG dan 5 material + 1 HFG.
     *
     * @return array<string, mixed>
     */
    public static function scenario(): array
    {
        $catFg = ItemCategory::create(['code' => 'FG', 'name' => 'FG']);
        $catMat = ItemCategory::create(['code' => 'MAT', 'name' => 'Material']);
        $catHfg = ItemCategory::create(['code' => 'HFG', 'name' => 'HFG']);

        $unitPcs = Unit::create(['code' => 'PCS', 'name' => 'Pieces', 'allow_decimal' => false]);
        $unitYd = Unit::create(['code' => 'YD', 'name' => 'Yard', 'allow_decimal' => true]);
        $unitCone = Unit::create(['code' => 'CONE', 'name' => 'Cone', 'allow_decimal' => true]);

        $brand = Brand::create(['code' => 'BRD-01', 'name' => 'Brand Uji']);
        $sizes = [];
        foreach (['S', 'M', 'L', 'XL'] as $index => $sizeName) {
            $sizes[$sizeName] = $brand->sizeRuns()->create([
                'size_name' => $sizeName,
                'order' => $index + 1,
            ]);
        }

        $otherBrand = Brand::create(['code' => 'BRD-02', 'name' => 'Brand Lain']);
        $otherSize = $otherBrand->sizeRuns()->create(['size_name' => 'XXL', 'order' => 1]);

        $department = Department::create(['code' => 'CUT', 'name' => 'Cutting']);

        $fg = Item::create([
            'item_code' => 'FG-TS-1001',
            'description' => 'Kaos Polo Pria',
            'category_id' => $catFg->id,
            'unit_id' => $unitPcs->id,
        ]);

        $make = static fn (string $code, string $desc, Unit $unit, ItemCategory $category): Item => Item::create([
            'item_code' => $code,
            'description' => $desc,
            'category_id' => $category->id,
            'unit_id' => $unit->id,
        ]);

        return [
            'brand' => $brand,
            'other_brand' => $otherBrand,
            'other_size' => $otherSize,
            'sizes' => $sizes,
            'department' => $department,
            'fg' => $fg,
            'categories' => ['fg' => $catFg, 'mat' => $catMat, 'hfg' => $catHfg],
            'units' => ['pcs' => $unitPcs, 'yd' => $unitYd, 'cone' => $unitCone],
            'materials' => [
                'fabric_utama' => $make('FLT-001', 'Fabric Utama Jersey Pique', $unitYd, $catMat),
                'fabric_rib' => $make('FLT-002', 'Fabric Rib 1x1', $unitYd, $catMat),
                'benang' => $make('MTL-003', 'Benang Jahit Polyester 150D', $unitCone, $catMat),
                'bordir' => $make('SRV-004', 'Bordir Logo Dada', $unitPcs, $catMat),
                'kancing' => $make('MTL-005', 'Kancing Snap', $unitPcs, $catMat),
                'hfg' => $make('HFG-001', 'Panel Setengah Jadi', $unitPcs, $catHfg),
            ],
        ];
    }

    /**
     * Payload BOM 5 material sesuai PRD 5.2 (3 normal + 2 sizerun khusus).
     *
     * @param  array<string, mixed>  $s
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function bomPayload(array $s, array $overrides = []): array
    {
        $sizes = $s['sizes'];
        $m = $s['materials'];

        return array_merge([
            'date' => '2026-12-07',
            'brand_id' => $s['brand']->id,
            'fg_item_id' => $s['fg']->id,
            'revision' => 'R1',
            'status' => 'active',
            'notes' => 'BOM uji PRD 5.2',
            'lines' => [
                [
                    'item_id' => $m['fabric_utama']->id,
                    'qty_spk' => 1.20, 'qty_msp' => 1.10, 'lost_pct' => 5,
                    'line_type' => 'normal', 'department_id' => $s['department']->id,
                ],
                [
                    'item_id' => $m['fabric_rib']->id,
                    'qty_spk' => 0.10, 'qty_msp' => 0.09, 'lost_pct' => 3,
                    'line_type' => 'normal',
                ],
                [
                    'item_id' => $m['benang']->id,
                    'qty_spk' => 0.05, 'qty_msp' => 0.045, 'lost_pct' => 0,
                    'line_type' => 'normal', 'bsj_hfg' => 12.5,
                ],
                [
                    'item_id' => $m['bordir']->id,
                    'qty_spk' => 1, 'qty_msp' => 1, 'lost_pct' => 0,
                    'line_type' => 'sizerun_khusus',
                    'size_range_ids' => [$sizes['M']->id, $sizes['L']->id],
                ],
                [
                    'item_id' => $m['kancing']->id,
                    'qty_spk' => 2, 'qty_msp' => 1.80, 'lost_pct' => 2,
                    'line_type' => 'sizerun_khusus',
                    'size_range_ids' => [$sizes['L']->id, $sizes['XL']->id],
                ],
            ],
        ], $overrides);
    }

    /**
     * Payload size run SPK sesuai PRD 5.2: S=10 M=15 L=12 XL=8.
     *
     * @param  array<string, mixed>  $s
     * @return array<int, array{size_run_id:int, qty:int}>
     */
    public static function sizePayload(array $s): array
    {
        return [
            ['size_run_id' => $s['sizes']['S']->id, 'qty' => 10],
            ['size_run_id' => $s['sizes']['M']->id, 'qty' => 15],
            ['size_run_id' => $s['sizes']['L']->id, 'qty' => 12],
            ['size_run_id' => $s['sizes']['XL']->id, 'qty' => 8],
        ];
    }
}
