import { MasterForm } from '@/components/master-data/master-kit';
import type { FormField } from '@/components/master-data/master-kit';

export const unitFields: FormField[] = [
    {
        name: 'code',
        label: 'Kode',
        required: true,
        maxLength: 20,
        placeholder: 'Contoh: PCS',
    },
    {
        name: 'name',
        label: 'Nama',
        required: true,
        placeholder: 'Contoh: Pieces',
    },
    {
        name: 'allow_decimal',
        label: 'Izinkan Desimal (mis. 1,5 meter)',
        type: 'checkbox',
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
            title="Tambah Satuan"
            resource="units"
            fields={unitFields}
        />
    );
}