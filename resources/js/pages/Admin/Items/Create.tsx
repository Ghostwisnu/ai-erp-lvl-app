import { MasterForm } from '@/components/master-data/master-kit';
import type { FormField, SelectOption } from '@/components/master-data/master-kit';

/**
 * Bangun definisi field form Item dari options yang dikirim backend.
 * D14: kolom `barcode` sengaja tidak ditampilkan.
 */
export function itemFields(
    categories: any[],
    units: any[],
    currencies: any[],
): FormField[] {
    const toOptions = (rows: any[], label: (row: any) => string): SelectOption[] =>
        (rows ?? []).map((row) => ({ value: row.id, label: label(row) }));

    return [
        {
            name: 'item_code',
            label: 'Kode Item',
            required: true,
            maxLength: 30,
            placeholder: 'Contoh: FG-001',
        },
        {
            name: 'description',
            label: 'Deskripsi',
            required: true,
            placeholder: 'Nama / deskripsi item',
        },
        {
            name: 'category_id',
            label: 'Kategori',
            type: 'select',
            required: true,
            placeholder: '-- Pilih Kategori --',
            options: toOptions(categories, (row) => `${row.code} - ${row.name}`),
        },
        {
            name: 'unit_id',
            label: 'Satuan',
            type: 'select',
            required: true,
            placeholder: '-- Pilih Satuan --',
            options: toOptions(units, (row) => `${row.code} - ${row.name}`),
        },
        {
            name: 'specification',
            label: 'Spesifikasi',
            type: 'textarea',
            placeholder: 'Spesifikasi teknis item (opsional)',
        },
        { name: 'hs_code', label: 'HS Code', maxLength: 30 },
        {
            name: 'price',
            label: 'Harga',
            type: 'number',
            step: '0.01',
            placeholder: '0',
        },
        {
            name: 'currency_id',
            label: 'Mata Uang',
            type: 'select',
            placeholder: '-- Pilih Mata Uang --',
            options: toOptions(currencies, (row) =>
                row.symbol ? `${row.code} (${row.symbol})` : row.code,
            ),
        },
        { name: 'color', label: 'Warna', maxLength: 50 },
        {
            name: 'net_weight',
            label: 'Berat Bersih (kg)',
            type: 'number',
            step: '0.001',
            placeholder: '0',
        },
        {
            name: 'gross_weight',
            label: 'Berat Kotor (kg)',
            type: 'number',
            step: '0.001',
            placeholder: '0',
        },
        {
            name: 'min_stock',
            label: 'Stok Minimum',
            type: 'number',
            step: '0.001',
            placeholder: '0',
        },
        {
            name: 'notes',
            label: 'Catatan',
            type: 'textarea',
            rows: 2,
            placeholder: 'Catatan tambahan (opsional)',
        },
        {
            name: 'is_active',
            label: 'Aktif',
            type: 'checkbox',
            defaultValue: true,
        },
    ];
}

/**
 * Props backend: `categories`, `units`, `currencies` untuk select.
 */
export default function Create({ categories, units, currencies }: any) {
    return (
        <MasterForm
            title="Tambah Item"
            resource="items"
            fields={itemFields(categories, units, currencies)}
        />
    );
}