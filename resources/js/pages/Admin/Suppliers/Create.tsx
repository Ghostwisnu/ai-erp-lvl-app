import { MasterForm } from '@/components/master-data/master-kit';
import type { FormField } from '@/components/master-data/master-kit';

export const supplierFields: FormField[] = [
    {
        name: 'supplier_code',
        label: 'Kode Supplier',
        required: true,
        maxLength: 30,
        placeholder: 'Contoh: SUP-001',
    },
    {
        name: 'supplier_name',
        label: 'Nama Supplier',
        required: true,
        placeholder: 'Nama perusahaan / pemasok',
    },
    { name: 'contact_person', label: 'Kontak Person', maxLength: 100 },
    { name: 'phone', label: 'Telepon', maxLength: 30 },
    { name: 'email', label: 'Email', placeholder: 'nama@perusahaan.com' },
    { name: 'npwp', label: 'NPWP', maxLength: 30 },
    {
        name: 'payment_term',
        label: 'Termin Pembayaran',
        maxLength: 50,
        placeholder: 'Contoh: NET 30',
    },
    {
        name: 'credit_limit',
        label: 'Batas Kredit',
        type: 'number',
        step: '0.01',
        placeholder: '0',
    },
    {
        name: 'bank_account',
        label: 'Rekening Bank',
        maxLength: 100,
        placeholder: 'Contoh: BCA 1234567890 a.n. PT Contoh',
    },
    {
        name: 'lead_time_days',
        label: 'Lead Time (hari)',
        type: 'number',
        step: '1',
        placeholder: '0',
    },
    {
        name: 'address',
        label: 'Alamat',
        type: 'textarea',
        rows: 2,
    },
    { name: 'city', label: 'Kota', maxLength: 100 },
    { name: 'province', label: 'Provinsi', maxLength: 100 },
    { name: 'postal_code', label: 'Kode Pos', maxLength: 10 },
    { name: 'country', label: 'Negara', maxLength: 100 },
    {
        name: 'notes',
        label: 'Catatan',
        type: 'textarea',
        rows: 2,
    },
];

export default function Create() {
    return (
        <MasterForm
            title="Tambah Supplier"
            resource="suppliers"
            fields={supplierFields}
        />
    );
}