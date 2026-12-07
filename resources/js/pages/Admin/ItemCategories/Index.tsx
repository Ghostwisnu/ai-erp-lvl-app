import { MasterIndex, StatusBadge, text } from '@/components/master-data/master-kit';

/**
 * Kategori Item — props backend: `itemCategories` (paginator 25, withQueryString),
 * `filters.{search}`.
 */
export default function Index({ itemCategories, filters }: any) {
    return (
        <MasterIndex
            title="Kategori Item"
            description="Kelompok item untuk pengelompokan material dan barang jadi."
            resource="item-categories"
            printHref="/admin/item-categories/print-pdf"
            exportHref="/admin/item-categories/export-excel"
            addLabel="Tambah Kategori Item"
            paginator={itemCategories}
            filters={filters}
            searchPlaceholder="Cari kode atau nama kategori..."
            emptyText="Belum ada kategori item."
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
                    key: 'description',
                    label: 'Deskripsi',
                    render: (row) => text(row.description),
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