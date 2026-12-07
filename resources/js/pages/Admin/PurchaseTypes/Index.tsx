import { MasterIndex, text } from '@/components/master-data/master-kit';

/**
 * Jenis Pembelian — props backend: `purchaseTypes` (paginator 25), `filters.{search}`.
 */
export default function Index({ purchaseTypes, filters }: any) {
    return (
        <MasterIndex
            title="Jenis Pembelian"
            description="Klasifikasi pembelian, mis. Lokal dan Import."
            resource="purchase-types"
            printHref="/admin/purchase-types/print-pdf"
            exportHref="/admin/purchase-types/export-excel"
            addLabel="Tambah Jenis Pembelian"
            paginator={purchaseTypes}
            filters={filters}
            searchPlaceholder="Cari jenis pembelian..."
            emptyText="Belum ada jenis pembelian."
            columns={[
                {
                    key: 'name',
                    label: 'Nama',
                    render: (row) => (
                        <span className="font-medium">{row.name}</span>
                    ),
                },
                {
                    key: 'notes',
                    label: 'Catatan',
                    render: (row) => text(row.notes),
                },
            ]}
        />
    );
}