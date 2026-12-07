import { Link } from '@inertiajs/react';
import {
  ExportExcelIconLink,
  PrintPdfIconLink,
} from '@/components/print/print-kit';
import { MasterIndex } from '@/components/master-data/master-kit';
import type { Row } from '@/components/master-data/master-kit';
import { PoStatusBadge, idr, money, tanggal } from '@/components/inventory/inv-kit';

/**
 * Index PO — props: purchase_orders (paginator 15), suppliers, statuses, filters.
 * Kolom: no PO, tanggal, supplier, mata uang, total (mata uang asal), total IDR,
 * status badge (D10), aksi.
 */
export default function Index({ purchase_orders, suppliers, statuses, filters }: any) {
  return (
    <MasterIndex
      title="Purchase Order (PO)"
      description="PO dari satu/beberapa SPK/MSP. Nilai baris diambil dari nilai MSP, kurs dikunci saat PO dibuat."
      resource="po"
      addLabel="Tambah PO"
      paginator={purchase_orders}
      filters={filters}
      searchPlaceholder="Cari nomor PO atau supplier..."
      emptyText="Belum ada PO."
      selectFilters={[
        {
          name: 'status',
          label: 'Status',
          allLabel: 'Semua Status',
          options: (statuses ?? []).map((status: Row) => ({
            value: status.value,
            label: status.label,
          })),
        },
        {
          name: 'supplier_id',
          label: 'Supplier',
          allLabel: 'Semua Supplier',
          options: (suppliers ?? []).map((supplier: Row) => ({
            value: supplier.id,
            label: supplier.supplier_name,
          })),
        },
      ]}
      columns={[
        {
          key: 'po_no',
          label: 'No. PO',
          render: (row: Row) => <span className="font-medium">{row.po_no}</span>,
        },
        { key: 'date', label: 'Tanggal', render: (row: Row) => tanggal(row.date) },
        {
          key: 'supplier',
          label: 'Supplier',
          render: (row: Row) => (
            <>
              <span>{row.supplier?.supplier_name ?? '-'}</span>
              {row.supplier?.supplier_code && (
                <span className="block text-xs text-gray-500">{row.supplier.supplier_code}</span>
              )}
            </>
          ),
        },
        {
          key: 'currency',
          label: 'Mata Uang',
          render: (row: Row) => row.currency?.code ?? '-',
        },
        {
          key: 'lines_count',
          label: 'Baris',
          render: (row: Row) => <span className="tabular-nums">{row.lines_count ?? 0}</span>,
        },
        {
          key: 'total',
          label: 'Total',
          render: (row: Row) => (
            <span className="tabular-nums">{money(row.total, row.currency?.code)}</span>
          ),
        },
        {
          key: 'total_idr',
          label: 'Total IDR',
          render: (row: Row) => (
            <span className="font-medium tabular-nums">{idr(row.total_idr)}</span>
          ),
        },
        {
          key: 'status',
          label: 'Status',
          render: (row: Row) => <PoStatusBadge status={row.status} />,
        },
      ]}
      rowActions={(row: Row) => (
        <div className="flex flex-wrap items-center gap-3">
          <Link
            href={`/admin/po/${row.id}`}
            className="text-sm font-medium text-gray-600 hover:underline"
          >
            Lihat
          </Link>
          <PrintPdfIconLink href={`/admin/po/${row.id}/print-pdf`} label={`Cetak PDF ${row.po_no}`} />
          <ExportExcelIconLink
            href={`/admin/po/${row.id}/export-excel`}
            label={`Ekspor Excel ${row.po_no}`}
          />
        </div>
      )}
    />
  );
}
