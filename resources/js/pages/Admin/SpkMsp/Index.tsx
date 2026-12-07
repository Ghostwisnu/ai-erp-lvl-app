import { MasterIndex } from '@/components/master-data/master-kit';
import type { Row } from '@/components/master-data/master-kit';
import { DocStatusBadge, StatusOptions, qty } from '@/components/document-control/doc-kit';

/** Index SPK / MSP — props: spk_msps (paginator 15), brands, filters. */
export default function Index({ spk_msps, brands, filters }: any) {
  return (
    <MasterIndex
      title="SPK / MSP"
      description="Dokumen kerja & kebutuhan material per size run. Nilai SPK dan MSP dimuat dalam satu dokumen."
      resource="spk-msp"
      addLabel="Tambah SPK / MSP"
      paginator={spk_msps}
      filters={filters}
      searchPlaceholder="Cari nomor SPK/MSP, BOM, atau FG..."
      emptyText="Belum ada SPK / MSP."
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
          options: StatusOptions(['draft', 'approved']),
        },
      ]}
      columns={[
        {
          key: 'spk_msp_no',
          label: 'No. SPK / MSP',
          render: (row: Row) => <span className="font-medium">{row.spk_msp_no}</span>,
        },
        { key: 'date', label: 'Tanggal', render: (row: Row) => row.date },
        {
          key: 'bom',
          label: 'BOM',
          render: (row: Row) => (
            <>
              <span>{row.bom?.bom_no ?? '-'}</span>
              {row.bom?.revision && (
                <span className="block text-xs text-gray-500">Rev. {row.bom.revision}</span>
              )}
            </>
          ),
        },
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
          key: 'total_size_run',
          label: 'Total Size Run',
          render: (row: Row) => <span className="tabular-nums">{qty(row.total_size_run)}</span>,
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
