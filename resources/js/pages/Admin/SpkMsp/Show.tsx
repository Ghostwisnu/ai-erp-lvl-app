import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DocStatusBadge, KebutuhanTable, qty } from '@/components/document-control/doc-kit';
import { ExportExcelButton, PrintPdfButton } from '@/components/print/print-kit';
import { PageCard, text } from '@/components/master-data/master-kit';

function StatusChanger({ spk }: { spk: any }) {
  const [processing, setProcessing] = useState(false);
  const next = spk.status === 'approved' ? 'draft' : 'approved';

  const changeStatus = () => {
    setProcessing(true);
    router.put(
      `/admin/spk-msp/${spk.id}`,
      {
        bom_id: spk.bom_id,
        date: spk.date,
        status: next,
        notes: spk.notes,
        sizes: (spk.sizes ?? []).map((size: any) => ({
          size_run_id: size.size_run_id,
          qty: Number(size.qty),
        })),
      },
      { onFinish: () => setProcessing(false) }
    );
  };

  return (
    <Button type="button" variant="outline" disabled={processing} onClick={changeStatus}>
      {next === 'approved' ? 'Setujui (Approved)' : 'Kembalikan ke Draft'}
    </Button>
  );
}

/**
 * Detail SPK / MSP.
 *
 * Menampilkan dua set nilai (SPK & MSP) dari snapshot backend — D1/D2.
 * Tidak ada tombol sync: edit BOM setelah dokumen dibuat tidak mengubah
 * dokumen ini. Dua tombol cetak terpisah (Nilai SPK & Nilai MSP) + ekspor
 * Excel masing-masing — D1/D16.
 */
export default function Show({ spk_msp }: any) {
  const sizes: any[] = spk_msp.sizes ?? [];

  return (
    <>
      <Head title={`Detail ${spk_msp.spk_msp_no}`} />
      <PageCard
        title={`Detail SPK / MSP: ${spk_msp.spk_msp_no}`}
        description={`Tanggal ${text(spk_msp.date)} • dibuat oleh ${text(spk_msp.created_by_name)}`}
        actions={
          <div className="flex flex-wrap gap-2">
            <Button variant="outline" asChild>
              <Link href="/admin/spk-msp">Kembali</Link>
            </Button>
            <Button variant="outline" asChild>
              <Link href={`/admin/spk-msp/${spk_msp.id}/edit`}>Edit</Link>
            </Button>
            <StatusChanger spk={spk_msp} />
          </div>
        }
      >
        <div className="mb-6 grid grid-cols-1 gap-4 rounded-md bg-gray-50 p-4 md:grid-cols-3">
          <div>
            <span className="block text-sm text-gray-500">BOM</span>
            <span className="font-medium">
              {text(spk_msp.bom_no)} • Rev. {text(spk_msp.bom_revision)}
            </span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Brand</span>
            <span className="font-medium">
              {text(spk_msp.brand?.code)} — {text(spk_msp.brand?.name)}
            </span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">FG (Barang Jadi)</span>
            <span className="font-medium">
              {text(spk_msp.fg_item?.item_code)} — {text(spk_msp.fg_item?.description)}
            </span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Status</span>
            <DocStatusBadge status={spk_msp.status} />
          </div>
          <div>
            <span className="block text-sm text-gray-500">Total Size Run</span>
            <span className="text-lg font-semibold tabular-nums">
              {qty(spk_msp.total_size_run)}
            </span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Catatan</span>
            <span className="font-medium">{text(spk_msp.notes)}</span>
          </div>
        </div>

        <div className="mb-8">
          <h3 className="mb-3 text-base font-semibold text-gray-800">Qty per Size</h3>
          <div className="overflow-x-auto rounded-md border">
            <table className="w-full border-collapse text-left">
              <thead>
                <tr className="border-b bg-gray-50">
                  <th className="p-2 text-sm font-semibold text-gray-700">Ukuran</th>
                  <th className="p-2 text-sm font-semibold text-gray-700">Qty</th>
                </tr>
              </thead>
              <tbody>
                {sizes.length === 0 ? (
                  <tr>
                    <td colSpan={2} className="p-4 text-center text-sm text-gray-500">
                      Belum ada qty size.
                    </td>
                  </tr>
                ) : (
                  sizes.map((size: any) => (
                    <tr key={size.id} className="border-b">
                      <td className="p-2 text-sm">{text(size.size_name)}</td>
                      <td className="p-2 text-sm tabular-nums">{qty(size.qty)}</td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>

        <div className="mb-6 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
          <h3 className="text-base font-semibold text-gray-800">
            Kebutuhan Material
            <span className="ml-2 text-xs font-normal text-gray-500">
              nilai snapshot — perubahan BOM tidak mengubah dokumen ini
            </span>
          </h3>
          <div className="flex flex-wrap gap-2">
            <PrintPdfButton
              href={`/admin/spk-msp/${spk_msp.id}/print-pdf/spk`}
              label="Cetak Nilai SPK"
            />
            <PrintPdfButton
              href={`/admin/spk-msp/${spk_msp.id}/print-pdf/msp`}
              label="Cetak Nilai MSP"
            />
            <ExportExcelButton
              href={`/admin/spk-msp/${spk_msp.id}/export-excel/spk`}
              label="Ekspor Excel SPK"
            />
            <ExportExcelButton
              href={`/admin/spk-msp/${spk_msp.id}/export-excel/msp`}
              label="Ekspor Excel MSP"
            />
          </div>
        </div>

        <KebutuhanTable lines={spk_msp.lines ?? []} />

        <div className="mt-4 flex flex-wrap gap-2 text-xs text-gray-500">
          <Badge variant="outline" className="font-normal">
            Nilai SPK: Total SPK &amp; Kebutuhan SPK
          </Badge>
          <Badge variant="outline" className="font-normal">
            Nilai MSP: Total MSP &amp; Kebutuhan MSP
          </Badge>
          <Badge variant="outline" className="font-normal">
            BSJ/HFG tampil apa adanya (tidak masuk rumus)
          </Badge>
        </div>
      </PageCard>
    </>
  );
}
