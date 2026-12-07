import { MasterIndex, StatusBadge, YesNoBadge } from '@/components/master-data/master-kit';

/**
 * Satuan — props backend: `units` (paginator 25), `filters.{search}`.
 */
export default function Index({ units, filters }: any) {
    return (
        <MasterIndex
            title="Satuan"
            description="Satuan ukur item, termasuk pengaturan izin nilai desimal."
            resource="units"
            printHref="/admin/units/print-pdf"
            exportHref="/admin/units/export-excel"
            addLabel="Tambah Satuan"
            paginator={units}
            filters={filters}
            searchPlaceholder="Cari kode atau nama satuan..."
            emptyText="Belum ada satuan."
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
                    key: 'allow_decimal',
                    label: 'Izinkan Desimal',
                    render: (row) => <YesNoBadge value={row.allow_decimal} />,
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