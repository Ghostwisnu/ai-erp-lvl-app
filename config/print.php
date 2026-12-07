<?php

/*
 * Konfigurasi cetak (Fase 4).
 *
 * - `company`: identitas perusahaan yang tampil di header semua dokumen cetak.
 *   Bersifat editable; tidak ada tabel settings, jadi diisi lewat config/env.
 * - `master`: spesifikasi kolom per entitas master untuk PDF/Excel generik
 *   (8 entitas fase 1). `with` = relasi yang di-eager-load; `columns` = pasangan
 *   label/key; `type` menentukan format sel (text|bool|qty|money|date).
 */

return [

    'company' => [
        'name' => env('PRINT_COMPANY_NAME', 'PT SANDI APPAREL NUSANTARA'),
        'address' => env('PRINT_COMPANY_ADDRESS', 'Jl. Industri Raya No. 24, Bandung 40286, Jawa Barat'),
        'phone' => env('PRINT_COMPANY_PHONE', 'Telp. (022) 1234 5678'),
        'email' => env('PRINT_COMPANY_EMAIL', 'erp@sandiapparel.co.id'),
        'npwp' => env('PRINT_COMPANY_NPWP', '01.234.567.8-901.000'),
    ],

    // Blok tanda tangan per jenis dokumen (3 kolom: judul|peran).
    'signatures' => [
        'bom' => [
            ['Dibuat', 'Bagian Produksi — PPIC'],
            ['Diperiksa', 'Quality Control'],
            ['Disetujui', 'Manajer Produksi'],
        ],
        'spk' => [
            ['Dibuat', 'PPIC'],
            ['Diperiksa', 'Kepala Produksi'],
            ['Disetujui', 'Manajer Produksi'],
        ],
        'msp' => [
            ['Dibuat', 'Bagian Pembelian'],
            ['Diperiksa', 'Kepala Gudang'],
            ['Disetujui', 'Manajer Keuangan'],
        ],
        'po' => [
            ['Dibuat', 'Bagian Pembelian'],
            ['Diperiksa', 'Bagian Keuangan'],
            ['Disetujui', 'Direktur'],
        ],
        'gr' => [
            ['Dibuat', 'Bagian Pembelian'],
            ['Diperiksa', 'Kepala Gudang'],
            ['Disetujui', 'Manajer Gudang'],
        ],
        'master' => [
            ['Dibuat', 'Administrator'],
            ['Diperiksa', 'Supervisor'],
            ['Disetujui', 'Manajer'],
        ],
    ],

    'master' => [
        'item-categories' => [
            'label' => 'Kategori Item',
            'model' => \App\Models\ItemCategory::class,
            'permission' => 'item-categories.index',
            'with' => [],
            'order' => ['code' => 'asc'],
            'columns' => [
                ['Kode', 'code', 'text'],
                ['Nama', 'name', 'text'],
                ['Deskripsi', 'description', 'text'],
                ['Aktif', 'is_active', 'bool'],
            ],
        ],
        'units' => [
            'label' => 'Satuan',
            'model' => \App\Models\Unit::class,
            'permission' => 'units.index',
            'with' => [],
            'order' => ['code' => 'asc'],
            'columns' => [
                ['Kode', 'code', 'text'],
                ['Nama', 'name', 'text'],
                ['Desimal', 'allow_decimal', 'bool'],
                ['Aktif', 'is_active', 'bool'],
            ],
        ],
        'items' => [
            'label' => 'Master Item',
            'model' => \App\Models\Item::class,
            'permission' => 'items.index',
            'with' => ['category', 'unit', 'currency'],
            'order' => ['item_code' => 'asc'],
            'columns' => [
                ['Kode', 'item_code', 'text'],
                ['Deskripsi', 'description', 'text'],
                ['Kategori', 'category.name', 'text'],
                ['Satuan', 'unit.code', 'text'],
                ['Harga', 'price', 'money'],
                ['Mata Uang', 'currency.code', 'text'],
                ['Min Stock', 'min_stock', 'qty'],
                ['Aktif', 'is_active', 'bool'],
            ],
        ],
        'customers' => [
            'label' => 'Customer',
            'model' => \App\Models\Customer::class,
            'permission' => 'customers.index',
            'with' => [],
            'order' => ['customer_code' => 'asc'],
            'columns' => [
                ['Kode', 'customer_code', 'text'],
                ['Nama', 'customer_name', 'text'],
                ['Kota', 'city', 'text'],
                ['Telepon', 'phone', 'text'],
                ['Email', 'email', 'text'],
                ['Kredit Limit', 'credit_limit', 'money'],
            ],
        ],
        'suppliers' => [
            'label' => 'Supplier',
            'model' => \App\Models\Supplier::class,
            'permission' => 'suppliers.index',
            'with' => [],
            'order' => ['supplier_code' => 'asc'],
            'columns' => [
                ['Kode', 'supplier_code', 'text'],
                ['Nama', 'supplier_name', 'text'],
                ['Kota', 'city', 'text'],
                ['Telepon', 'phone', 'text'],
                ['Lead Time (hari)', 'lead_time_days', 'text'],
                ['Kredit Limit', 'credit_limit', 'money'],
            ],
        ],
        'currencies' => [
            'label' => 'Mata Uang',
            'model' => \App\Models\Currency::class,
            'permission' => 'currencies.index',
            'with' => [],
            'order' => ['code' => 'asc'],
            'columns' => [
                ['Kode', 'code', 'text'],
                ['Nama', 'name', 'text'],
                ['Simbol', 'symbol', 'text'],
                ['Kurs', 'exchange_rate', 'money'],
                ['Mata Uang Dasar', 'is_base', 'bool'],
            ],
        ],
        'purchase-types' => [
            'label' => 'Jenis Pembelian',
            'model' => \App\Models\PurchaseType::class,
            'permission' => 'purchase-types.index',
            'with' => [],
            'order' => ['name' => 'asc'],
            'columns' => [
                ['Nama', 'name', 'text'],
                ['Catatan', 'notes', 'text'],
            ],
        ],
        'departments' => [
            'label' => 'Departement',
            'model' => \App\Models\Department::class,
            'permission' => 'departments.index',
            'with' => [],
            'order' => ['code' => 'asc'],
            'columns' => [
                ['Kode', 'code', 'text'],
                ['Nama', 'name', 'text'],
                ['Catatan', 'notes', 'text'],
                ['Aktif', 'is_active', 'bool'],
            ],
        ],
    ],

];
