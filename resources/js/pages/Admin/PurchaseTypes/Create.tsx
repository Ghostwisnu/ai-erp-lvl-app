import { MasterForm } from '@/components/master-data/master-kit';
import type { FormField } from '@/components/master-data/master-kit';

export const purchaseTypeFields: FormField[] = [
    {
        name: 'name',
        label: 'Nama',
        required: true,
        placeholder: 'Contoh: Lokal',
    },
    {
        name: 'notes',
        label: 'Catatan',
        type: 'textarea',
        rows: 2,
        placeholder: 'Keterangan jenis pembelian (opsional)',
    },
];

export default function Create() {
    return (
        <MasterForm
            title="Tambah Jenis Pembelian"
            resource="purchase-types"
            fields={purchaseTypeFields}
        />
    );
}