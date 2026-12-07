import { MasterForm } from '@/components/master-data/master-kit';
import type { FormField } from '@/components/master-data/master-kit';

export const itemCategoryFields: FormField[] = [
    {
        name: 'code',
        label: 'Kode',
        required: true,
        maxLength: 20,
        placeholder: 'Contoh: MAT',
    },
    {
        name: 'name',
        label: 'Nama',
        required: true,
        placeholder: 'Contoh: Material',
    },
    {
        name: 'description',
        label: 'Deskripsi',
        type: 'textarea',
        placeholder: 'Keterangan singkat kategori (opsional)',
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
            title="Tambah Kategori Item"
            resource="item-categories"
            fields={itemCategoryFields}
        />
    );
}