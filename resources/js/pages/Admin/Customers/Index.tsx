import { MasterIndex, text } from '@/components/master-data/master-kit';

/**
 * Customer — props backend: `customers` (paginator 25), `filters.{search}`.
 */
export default function Index({ customers, filters }: any) {
    return (
        <MasterIndex
            title="Customer"
            description="Data pelanggan beserta alamat dan termin pembayaran."
            resource="customers"
            printHref="/admin/customers/print-pdf"
            exportHref="/admin/customers/export-excel"
            addLabel="Tambah Customer"
            paginator={customers}
            filters={filters}
            searchPlaceholder="Cari kode atau nama customer..."
            emptyText="Belum ada customer."
            columns={[
                {
                    key: 'customer_code',
                    label: 'Kode',
                    render: (row) => (
                        <span className="font-medium">{row.customer_code}</span>
                    ),
                },
                {
                    key: 'customer_name',
                    label: 'Nama',
                    render: (row) => row.customer_name,
                },
                {
                    key: 'city',
                    label: 'Kota',
                    render: (row) => text(row.city),
                },
                {
                    key: 'phone',
                    label: 'Telepon',
                    render: (row) => text(row.phone),
                },
            ]}
        />
    );
}