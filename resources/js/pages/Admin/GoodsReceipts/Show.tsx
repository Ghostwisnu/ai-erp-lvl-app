import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { ExportExcelButton, PrintPdfButton } from '@/components/print/print-kit';
import { PageCard, text } from '@/components/master-data/master-kit';
import { PoStatusBadge, qty, tanggal } from '@/components/inventory/inv-kit';

/**
 * Detail Barang Datang (GR) — header + baris qty diterima.
 * GR immutable (D13): tidak ada tombol edit/hapus.
 */
export default function Show({ gr }: any) {
  const lines: any[] = gr?.lines ?? [];

  return (
    <>
      <Head title={`Detail ${gr?.gr_no}`} />
      <PageCard
        title={`Detail Barang Datang: ${gr?.gr_no}`}
        description={`Tanggal ${tanggal(gr?.date)} • PO ${text(gr?.po_no)}`}
        actions={
          <div className="flex flex-wrap gap-2">
            <Button variant="outline" asChild>
              <Link href="/admin/gr">Kembali</Link>
            </Button>
            {gr?.po_id && (
              <Button variant="outline" asChild>
                <Link href={`/admin/po/${gr.po_id}`}>Lihat PO</Link>
              </Button>
            )}
            <PrintPdfButton href={`/admin/gr/${gr?.id}/print-pdf`} label="Cetak PDF" />
            <ExportExcelButton href={`/admin/gr/${gr?.id}/export-excel`} label="Ekspor Excel" />
          </div>
        }
      >
        <div className="mb-6 grid grid-cols-1 gap-4 rounded-md bg-gray-50 p-4 md:grid-cols-3">
          <div>
            <span className="block text-sm text-gray-500">No. GR</span>
            <span className="font-medium">{text(gr?.gr_no)}</span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Tanggal Terima</span>
            <span className="font-medium">{tanggal(gr?.date)}</span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">PO</span>
            <span className="font-medium">
              {gr?.po_no}
              {gr?.po_status && (
                <span className="ml-2">
                  <PoStatusBadge status={gr.po_status} />
                </span>
              )}
            </span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Supplier</span>
            <span className="font-medium">
              {text(gr?.supplier?.supplier_code)} — {text(gr?.supplier?.supplier_name)}
            </span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Dibuat oleh</span>
            <span className="font-medium">{text(gr?.created_by_name)}</span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Catatan</span>
            <span className="font-medium">{text(gr?.notes)}</span>
          </div>
        </div>

        <div>
          <h3 className="mb-3 text-base font-semibold text-gray-800">Baris Penerimaan</h3>
          <div className="overflow-x-auto rounded-md border">
            <table className="w-full border-collapse text-left">
              <thead>
                <tr className="border-b bg-gray-50">
                  <th className="p-2 text-sm font-semibold text-gray-700">Item</th>
                  <th className="p-2 text-sm font-semibold text-gray-700">Deskripsi</th>
                  <th className="p-2 text-sm font-semibold text-gray-700">Satuan</th>
                  <th className="p-2 text-sm font-semibold text-gray-700">Qty Diterima</th>
                  <th className="p-2 text-sm font-semibold text-gray-700">Catatan</th>
                </tr>
              </thead>
              <tbody>
                {lines.length === 0 ? (
                  <tr>
                    <td colSpan={5} className="p-4 text-center text-sm text-gray-500">
                      Tidak ada baris penerimaan.
                    </td>
                  </tr>
                ) : (
                  lines.map((line) => (
                    <tr key={line.id} className="border-b">
                      <td className="p-2 text-sm font-medium">{text(line.item_code)}</td>
                      <td className="max-w-[20rem] p-2 text-sm text-gray-600">
                        {text(line.description)}
                      </td>
                      <td className="p-2 text-sm">{text(line.unit_code)}</td>
                      <td className="p-2 text-sm font-medium tabular-nums text-teal-700">
                        {qty(line.qty_received)}
                      </td>
                      <td className="p-2 text-sm text-gray-600">{text(line.notes)}</td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
          <p className="mt-2 text-xs text-gray-500">
            Posting GR menambah stok dan menulis kartu stok (D13). Nominal uang tidak dicatat di
            GR (D18).
          </p>
        </div>
      </PageCard>
    </>
  );
}
