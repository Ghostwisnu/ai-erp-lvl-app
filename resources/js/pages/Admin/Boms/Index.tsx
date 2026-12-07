import { MasterIndex } from '@/components/master-data/master-kit';
import type { Row } from '@/components/master-data/master-kit';
import { DocStatusBadge, StatusOptions } from '@/components/document-control/doc-kit';

/** Index BOM — props backend: boms (paginator 15), brands, filters. */
export default function Index({ boms, brands, filters }: any) {
  return (
    <MasterIndex
      title="BOM"
      description="Bill of Material per brand dan barang jadi (FG)."
      resource="bom"
      addLabel="Tambah BOM"
      paginator={boms}
      filters={filters}
      searchPlaceholder="Cari nomor BOM, revisi, atau FG..."
      emptyText="Belum ada BOM."
      selectFilters={[
        {
          name: 'brand_id',
          label: 'Brand',
          allLabel: 'Semua Brand',
          options: (brands ?? []).map((brand: Row) => ({
            value: brand.id,
            label: brand.name,
          })),
        },
        {
          name: 'status',
          label: 'Status',
          allLabel: 'Semua Status',
          options: StatusOptions(['draft', 'active', 'obsolete']),
        },
      ]}
      columns={[
        {
          key: 'bom_no',
          label: 'No. BOM',
          render: (row: Row) => <span className="font-medium">{row.bom_no}</span>,
        },
        { key: 'date', label: 'Tanggal', render: (row: Row) => row.date },
        {
          key: 'brand',
          label: 'Brand',
          render: (row: Row) => row.brand?.name ?? '-',
        },
        {
          key: 'fg_item',
          label: 'FG',
          render: (row: Row) => (
            <>
              <span className="font-medium">{row.fg_item?.item_code}</span>
              <span className="block text-xs text-gray-500">{row.fg_item?.description}</span>
            </>
          ),
        },
        {
          key: 'lines_count',
          label: 'Baris',
          render: (row: Row) => row.lines_count,
        },
        {
          key: 'status',
          label: 'Status',
          render: (row: Row) => <DocStatusBadge status={row.status} />,
        },
      ]}
    />
  );
}
