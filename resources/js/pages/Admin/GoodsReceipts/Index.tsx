import { Link } from '@inertiajs/react';
import {
  ExportExcelIconLink,
  PrintPdfIconLink,
} from '@/components/print/print-kit';
import { MasterIndex } from '@/components/master-data/master-kit';
import type { Row } from '@/components/master-data/master-kit';
import { PoStatusBadge, tanggal } from '@/components/inventory/inv-kit';

/**
 * Index Barang Datang (GR) — props: goods_receipts (paginator 15), filters.
 * GR immutable setelah posting (D13) → aksi hanya "Lihat" (tanpa tambah/edit/hapus).
 */
export default function Index({ goods_receipts, filters }: any) {
  return (
    <MasterIndex
      title="Barang Datang (GR)"
      description="Penerimaan barang atas PO. Posting GR menambah stok dan menulis kartu stok; dokumen tidak dapat diubah setelah diposting."
      paginator={goods_receipts}
      filters={filters}
      addLabel="Tambah Barang Datang"
      addHref="/admin/gr/create"
      searchPlaceholder="Cari nomor GR atau PO..."
      emptyText="Belum ada barang datang."
      rowActions={(row: Row) => (
        <div className="flex flex-wrap items-center gap-3">
          <Link
            href={`/admin/gr/${row.id}`}
            className="text-sm font-medium text-gray-600 hover:underline"
          >
            Lihat
          </Link>
          {row.po?.id && (
            <Link
              href={`/admin/gr/create?po_id=${row.po.id}`}
              className="text-sm font-medium text-blue-600 hover:underline"
            >
              Terima Lagi
            </Link>
          )}
          <PrintPdfIconLink href={`/admin/gr/${row.id}/print-pdf`} label={`Cetak PDF ${row.gr_no}`} />
          <ExportExcelIconLink
            href={`/admin/gr/${row.id}/export-excel`}
            label={`Ekspor Excel ${row.gr_no}`}
          />
        </div>
      )}
      columns={[
        {
          key: 'gr_no',
          label: 'No. GR',
          render: (row: Row) => (
            <Link href={`/admin/gr/${row.id}`} className="font-medium text-blue-600 hover:underline">
              {row.gr_no}
            </Link>
          ),
        },
        { key: 'date', label: 'Tanggal', render: (row: Row) => tanggal(row.date) },
        {
          key: 'po',
          label: 'PO',
          render: (row: Row) => (
            <>
              <span>{row.po?.po_no ?? '-'}</span>
              {row.po?.status && (
                <span className="mt-1 block">
                  <PoStatusBadge status={row.po.status} />
                </span>
              )}
            </>
          ),
        },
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
          key: 'lines_count',
          label: 'Baris',
          render: (row: Row) => <span className="tabular-nums">{row.lines_count ?? 0}</span>,
        },
      ]}
    />
  );
}
