import { MasterIndex, text } from '@/components/master-data/master-kit';

/**
 * Supplier — props backend: `suppliers` (paginator 25), `filters.{search}`.
 */
export default function Index({ suppliers, filters }: any) {
    return (
        <MasterIndex
            title="Supplier"
            description="Data pemasok beserta rekening bank dan lead time."
            resource="suppliers"
            printHref="/admin/suppliers/print-pdf"
            exportHref="/admin/suppliers/export-excel"
            addLabel="Tambah Supplier"
            paginator={suppliers}
            filters={filters}
            searchPlaceholder="Cari kode atau nama supplier..."
            emptyText="Belum ada supplier."
            columns={[
                {
                    key: 'supplier_code',
                    label: 'Kode',
                    render: (row) => (
                        <span className="font-medium">{row.supplier_code}</span>
                    ),
                },
                {
                    key: 'supplier_name',
                    label: 'Nama',
                    render: (row) => row.supplier_name,
                },
                {
                    key: 'city',
                    label: 'Kota',
                    render: (row) => text(row.city),
                },
                {
                    key: 'lead_time_days',
                    label: 'Lead Time (hari)',
                    render: (row) => text(row.lead_time_days),
                },
            ]}
        />
    );
}