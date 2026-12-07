<?php

namespace Database\Seeders;

use App\Models\Currency;
use App\Models\Department;
use App\Models\ItemCategory;
use App\Models\PurchaseType;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Data referensi Master Data Fase 1.
 * Idempoten (updateOrCreate by kode/nama) dan TIDAK menghapus data hasil edit user.
 */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Kategori item
        foreach ([
            ['code' => 'MAT', 'name' => 'Material', 'description' => 'Bahan baku dan bahan penolong produksi.'],
            ['code' => 'MSN', 'name' => 'Mesin', 'description' => 'Mesin dan peralatan produksi.'],
            ['code' => 'HFG', 'name' => 'HFG', 'description' => 'Hasil setengah jadi.'],
            ['code' => 'FG', 'name' => 'FG', 'description' => 'Barang jadi siap jual.'],
        ] as $row) {
            ItemCategory::updateOrCreate(['code' => $row['code']], $row);
        }

        // 2. Satuan
        foreach ([
            ['code' => 'PCS', 'name' => 'Pieces', 'allow_decimal' => false],
            ['code' => 'YD', 'name' => 'Yard', 'allow_decimal' => true],
            ['code' => 'M', 'name' => 'Meter', 'allow_decimal' => true],
            ['code' => 'KG', 'name' => 'Kilogram', 'allow_decimal' => true],
            ['code' => 'CONE', 'name' => 'Cone', 'allow_decimal' => true],
            ['code' => 'LUSIN', 'name' => 'Lusin', 'allow_decimal' => false],
            ['code' => 'ROLL', 'name' => 'Roll', 'allow_decimal' => true],
            ['code' => 'SET', 'name' => 'Set', 'allow_decimal' => false],
        ] as $row) {
            Unit::updateOrCreate(['code' => $row['code']], $row);
        }

        // 3. Departemen (D5)
        foreach ([
            ['code' => 'CUT', 'name' => 'Cutting', 'notes' => null],
            ['code' => 'SEW', 'name' => 'Sewing', 'notes' => null],
            ['code' => 'FIN', 'name' => 'Finishing', 'notes' => null],
            ['code' => 'QC', 'name' => 'QC', 'notes' => null],
            ['code' => 'GDG', 'name' => 'Gudang', 'notes' => null],
        ] as $row) {
            Department::updateOrCreate(['code' => $row['code']], $row);
        }

        // 4. Jenis pembelian
        foreach ([
            ['name' => 'Lokal', 'notes' => 'Pembelian dalam negeri.'],
            ['name' => 'Import', 'notes' => 'Pembelian dari luar negeri.'],
        ] as $row) {
            PurchaseType::updateOrCreate(['name' => $row['name']], $row);
        }

        // 5. Mata uang — IDR base (rate 1), USD (D12)
        Currency::updateOrCreate(
            ['code' => 'IDR'],
            [
                'name' => 'Rupiah Indonesia',
                'symbol' => 'Rp',
                'exchange_rate' => 1,
                'is_base' => true,
                'effective_date' => now()->toDateString(),
            ],
        );

        Currency::updateOrCreate(
            ['code' => 'USD'],
            [
                'name' => 'US Dollar',
                'symbol' => '$',
                'exchange_rate' => 16000,
                'is_base' => false,
                'effective_date' => now()->toDateString(),
            ],
        );
    }
}
