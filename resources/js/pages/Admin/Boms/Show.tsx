import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { ExportExcelButton, PrintPdfButton } from '@/components/print/print-kit';
import { DocStatusBadge, qty } from '@/components/document-control/doc-kit';
import { PageCard, text } from '@/components/master-data/master-kit';
import type { Row } from '@/components/master-data/master-kit';

const NEXT_STATUS: Record<string, string[]> = {
  draft: ['active', 'obsolete'],
  active: ['obsolete', 'draft'],
  obsolete: ['active', 'draft'],
};

const STATUS_ACTION: Record<string, string> = {
  draft: 'Jadikan Draft',
  active: 'Jadikan Aktif',
  obsolete: 'Jadikan Obsolete',
};

/**
 * Ubah status BOM tanpa membuka form: PUT dengan payload lengkap
 * (lines diputar ulang apa adanya), server mengganti status + menghidupkan
 * ulang baris yang sama.
 */
function StatusChanger({ bom }: { bom: any }) {
  const [processing, setProcessing] = useState(false);
  const options = NEXT_STATUS[bom.status] ?? ['draft', 'active', 'obsolete'];

  const changeStatus = (status: string) => {
    setProcessing(true);
    router.put(
      `/admin/bom/${bom.id}`,
      {
        date: bom.date,
        brand_id: bom.brand_id,
        fg_item_id: bom.fg_item_id,
        revision: bom.revision,
        status,
        notes: bom.notes,
        lines: (bom.lines ?? []).map((line: Row) => ({
          item_id: line.item_id,
          qty_spk: Number(line.qty_spk),
          qty_msp: Number(line.qty_msp),
          lost_pct: Number(line.lost_pct ?? 0),
          bsj_hfg: line.bsj_hfg === null ? null : Number(line.bsj_hfg),
          department_id: line.department_id,
          note: line.note,
          line_type: line.line_type,
          size_range_ids: line.size_range_ids ?? [],
        })),
      },
      {
        onFinish: () => setProcessing(false),
      }
    );
  };

  return (
    <div className="flex flex-wrap items-center gap-2">
      <span className="text-sm text-gray-500">Ubah Status:</span>
      {options.map((status) => (
        <Button
          key={status}
          type="button"
          variant="outline"
          size="sm"
          disabled={processing}
          onClick={() => changeStatus(status)}
        >
          {STATUS_ACTION[status]}
        </Button>
      ))}
    </div>
  );
}

/** Detail BOM — props: bom (header + lines + size_runs brand). */
export default function Show({ bom }: any) {
  return (
    <>
      <Head title={`Detail BOM ${bom.bom_no}`} />
      <PageCard
        title={`Detail BOM: ${bom.bom_no}`}
        description={`Revision ${text(bom.revision)} • dibuat oleh ${text(bom.created_by_name)}`}
        actions={
          <div className="flex flex-wrap gap-2">
            <Button variant="outline" asChild>
              <Link href="/admin/bom">Kembali</Link>
            </Button>
            <Button variant="outline" asChild>
              <Link href={`/admin/bom/${bom.id}/edit`}>Edit</Link>
            </Button>
            <Button asChild>
              <Link href={`/admin/spk-msp/create?bom_id=${bom.id}`}>+ Buat SPK / MSP</Link>
            </Button>
            <PrintPdfButton href={`/admin/bom/${bom.id}/print-pdf`} label="Cetak PDF" />
            <ExportExcelButton href={`/admin/bom/${bom.id}/export-excel`} label="Ekspor Excel" />
          </div>
        }
      >
        <div className="mb-6 grid grid-cols-1 gap-4 rounded-md bg-gray-50 p-4 md:grid-cols-3">
          <div>
            <span className="block text-sm text-gray-500">Tanggal</span>
            <span className="font-medium">{text(bom.date)}</span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Brand</span>
            <span className="font-medium">
              {text(bom.brand?.code)} — {text(bom.brand?.name)}
            </span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">FG (Barang Jadi)</span>
            <span className="font-medium">
              {text(bom.fg_item?.item_code)} — {text(bom.fg_item?.description)}
            </span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Status</span>
            <DocStatusBadge status={bom.status} />
          </div>
          <div>
            <span className="block text-sm text-gray-500">Size Run Brand</span>
            <span className="mt-1 flex flex-wrap gap-1">
              {(bom.size_runs ?? []).map((size: any) => (
                <Badge key={size.id} variant="secondary" className="font-normal">
                  {size.size_name}
                </Badge>
              ))}
            </span>
          </div>
          <div className="md:col-span-2">
            <span className="block text-sm text-gray-500">Catatan</span>
            <span className="font-medium">{text(bom.notes)}</span>
          </div>
        </div>

        <div className="mb-6">
          <StatusChanger bom={bom} />
        </div>

        <h3 className="mb-3 text-base font-semibold text-gray-800">
          Baris Material ({bom.lines?.length ?? 0})
        </h3>
        <div className="overflow-x-auto rounded-md border">
          <table className="w-full min-w-[980px] border-collapse text-left">
            <thead>
              <tr className="border-b bg-gray-50">
                <th className="p-2 text-sm font-semibold text-gray-700">Item</th>
                <th className="p-2 text-sm font-semibold text-gray-700">Satuan</th>
                <th className="p-2 text-sm font-semibold text-gray-700">Qty SPK</th>
                <th className="p-2 text-sm font-semibold text-gray-700">Qty MSP</th>
                <th className="p-2 text-sm font-semibold text-gray-700">Lost (%)</th>
                <th className="p-2 text-sm font-semibold text-gray-700">BSJ/HFG</th>
                <th className="p-2 text-sm font-semibold text-gray-700">Departement</th>
                <th className="p-2 text-sm font-semibold text-gray-700">Tipe Sizerun</th>
                <th className="p-2 text-sm font-semibold text-gray-700">Range Size</th>
                <th className="p-2 text-sm font-semibold text-gray-700">Note</th>
              </tr>
            </thead>
            <tbody>
              {(bom.lines ?? []).length === 0 ? (
                <tr>
                  <td colSpan={10} className="p-6 text-center text-sm text-gray-500">
                    Belum ada baris material.
                  </td>
                </tr>
              ) : (
                bom.lines.map((line: any) => (
                  <tr key={line.id} className="border-b hover:bg-gray-50">
                    <td className="p-2 text-sm">
                      <span className="font-medium">{text(line.item_code)}</span>
                      <span className="block text-xs text-gray-500">
                        {text(line.item_description)}
                      </span>
                    </td>
                    <td className="p-2 text-sm">{text(line.unit_code)}</td>
                    <td className="p-2 text-sm tabular-nums">{qty(line.qty_spk)}</td>
                    <td className="p-2 text-sm tabular-nums">{qty(line.qty_msp)}</td>
                    <td className="p-2 text-sm tabular-nums">{qty(line.lost_pct)}</td>
                    <td className="p-2 text-sm tabular-nums">{qty(line.bsj_hfg)}</td>
                    <td className="p-2 text-sm">{text(line.department_name)}</td>
                    <td className="p-2 text-sm">
                      {line.line_type === 'sizerun_khusus' ? 'Sizerun khusus' : 'Normal'}
                    </td>
                    <td className="p-2 text-sm">
                      {line.size_range_names?.length > 0 ? (
                        line.size_range_names.join(', ')
                      ) : (
                        <span className="text-gray-400">—</span>
                      )}
                    </td>
                    <td className="p-2 text-sm">{text(line.note)}</td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </PageCard>
    </>
  );
}
