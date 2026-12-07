import { MasterForm } from '@/components/master-data/master-kit';
import type { FormField } from '@/components/master-data/master-kit';

export const departmentFields: FormField[] = [
    {
        name: 'code',
        label: 'Kode',
        required: true,
        maxLength: 20,
        placeholder: 'Contoh: CUT',
    },
    {
        name: 'name',
        label: 'Nama',
        required: true,
        placeholder: 'Contoh: Cutting',
    },
    {
        name: 'notes',
        label: 'Catatan',
        type: 'textarea',
        rows: 2,
        placeholder: 'Keterangan departement (opsional)',
    },
    {
        name: 'is_active',
        label: 'Aktif',
        type: 'checkbox',
        defaultValue: true,
    },
];

export default function Create() {
    return (
        <MasterForm
            title="Tambah Departement"
            resource="departments"
            fields={departmentFields}
        />
    );
}