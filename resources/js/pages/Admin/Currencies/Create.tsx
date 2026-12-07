import { MasterForm } from '@/components/master-data/master-kit';
import type { FormField } from '@/components/master-data/master-kit';

export const currencyFields: FormField[] = [
    {
        name: 'code',
        label: 'Kode (3 huruf)',
        required: true,
        maxLength: 3,
        placeholder: 'Contoh: USD',
        help: 'Tepat 3 karakter alfanumerik, mis. IDR, USD.',
    },
    {
        name: 'name',
        label: 'Nama',
        required: true,
        placeholder: 'Contoh: US Dollar',
    },
    {
        name: 'symbol',
        label: 'Simbol',
        maxLength: 10,
        placeholder: 'Contoh: $',
    },
    {
        name: 'exchange_rate',
        label: 'Kurs',
        type: 'number',
        step: '0.000001',
        required: true,
        placeholder: '0',
        help: 'Nilai tukar terhadap mata uang dasar.',
    },
    {
        name: 'effective_date',
        label: 'Tanggal Berlaku',
        type: 'date',
        help: 'Kosongkan untuk memakai tanggal hari ini.',
    },
    {
        name: 'is_base',
        label: 'Jadikan Mata Uang Dasar',
        type: 'checkbox',
        help: 'Hanya satu mata uang yang boleh menjadi dasar.',
    },
];

export default function Create() {
    return (
        <MasterForm
            title="Tambah Mata Uang"
            resource="currencies"
            fields={currencyFields}
        />
    );
}