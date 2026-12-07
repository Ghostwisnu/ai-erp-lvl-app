import { MasterForm } from '@/components/master-data/master-kit';
import type { FormField } from '@/components/master-data/master-kit';

export const customerFields: FormField[] = [
    {
        name: 'customer_code',
        label: 'Kode Customer',
        required: true,
        maxLength: 30,
        placeholder: 'Contoh: CUST-001',
    },
    {
        name: 'customer_name',
        label: 'Nama Customer',
        required: true,
        placeholder: 'Nama perusahaan / pelanggan',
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
            title="Tambah Customer"
            resource="customers"
            fields={customerFields}
        />
    );
}