import { MasterIndex, StatusBadge, text } from '@/components/master-data/master-kit';

/**
 * Departement — props backend: `departments` (paginator 25), `filters.{search}`.
 * D17: label "Departement" dipertahankan sesuai permintaan user.
 */
export default function Index({ departments, filters }: any) {
    return (
        <MasterIndex
            title="Departement"
            description="Departemen produksi dan pendukung."
            resource="departments"
            printHref="/admin/departments/print-pdf"
            exportHref="/admin/departments/export-excel"
            addLabel="Tambah Departement"
            paginator={departments}
            filters={filters}
            searchPlaceholder="Cari kode atau nama departement..."
            emptyText="Belum ada departement."
            columns={[
                {
                    key: 'code',
                    label: 'Kode',
                    render: (row) => (
                        <span className="font-medium">{row.code}</span>
                    ),
                },
                { key: 'name', label: 'Nama', render: (row) => row.name },
                {
                    key: 'notes',
                    label: 'Catatan',
                    render: (row) => text(row.notes),
                },
                {
                    key: 'is_active',
                    label: 'Status',
                    render: (row) => <StatusBadge active={row.is_active} />,
                },
            ]}
        />
    );
}