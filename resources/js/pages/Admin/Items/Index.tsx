import { MasterIndex, StatusBadge, text } from '@/components/master-data/master-kit';
import type { SelectOption } from '@/components/master-data/master-kit';

/**
 * Item — props backend: `items` (paginator 25, eager-load category|unit|currency),
 * `categories` (`{id, code, name}`), `filters.{search, category_id}`.
 */
export default function Index({ items, categories, filters }: any) {
    const categoryOptions: SelectOption[] = (categories ?? []).map(
        (category: any) => ({
            value: category.id,
            label: `${category.code} - ${category.name}`,
        }),
    );

    return (
        <MasterIndex
            title="Item"
            description="Daftar item terpadu (material dan barang jadi)."
            resource="items"
            printHref="/admin/items/print-pdf"
            exportHref="/admin/items/export-excel"
            addLabel="Tambah Item"
            paginator={items}
            filters={filters}
            searchPlaceholder="Cari kode item atau deskripsi..."
            selectFilters={[
                {
                    name: 'category_id',
                    label: 'Kategori',
                    options: categoryOptions,
                    allLabel: 'Semua Kategori',
                },
            ]}
            emptyText="Belum ada item."
            columns={[
                {
                    key: 'item_code',
                    label: 'Kode Item',
                    render: (row) => (
                        <span className="font-medium">{row.item_code}</span>
                    ),
                },
                { key: 'description', label: 'Deskripsi', render: (row) => row.description },
                {
                    key: 'category',
                    label: 'Kategori',
                    render: (row) => text(row.category?.name),
                },
                {
                    key: 'unit',
                    label: 'Satuan',
                    render: (row) => text(row.unit?.code),
                },
                {
                    key: 'price',
                    label: 'Harga',
                    render: (row) =>
                        row.price
                            ? `${row.currency?.symbol ?? ''} ${row.price}`
                            : '-',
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