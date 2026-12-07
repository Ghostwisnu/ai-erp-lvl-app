import { Badge } from '@/components/ui/badge';
import { number, text } from '@/components/master-data/master-kit';

/**
 * Kit UI Dokumen Control (Fase 2): BOM + SPK / MSP.
 *
 * - Status badge draft/active/obsolete/approved (Bahasa Indonesia).
 * - Tabel kebutuhan material: SEMUA angka (total_spk/total_msp/kebutuhan_*)
 *   berasal dari backend — D2: frontend tidak menghitung ulang.
 * - bsj_hfg (D3) tampil apa adanya, tidak masuk rumus.
 */

const STATUS_MAP: Record<string, { label: string; className: string }> = {
  draft: {
    label: 'Draft',
    className: 'border-transparent bg-amber-100 text-amber-800',
  },
  active: {
    label: 'Aktif',
    className: 'border-transparent bg-emerald-100 text-emerald-800',
  },
  obsolete: {
    label: 'Obsolete',
    className: 'border-transparent bg-red-100 text-red-700',
  },
  approved: {
    label: 'Disetujui',
    className: 'border-transparent bg-emerald-100 text-emerald-800',
  },
};

export function DocStatusBadge({ status }: { status: string }) {
  const map = STATUS_MAP[status] ?? {
    label: status,
    className: undefined,
  };

  return <Badge className={map.className}>{map.label}</Badge>;
}

export function StatusOptions(statuses: Array<'draft' | 'active' | 'obsolete' | 'approved'>) {
  return statuses.map((status) => ({
    value: status,
    label: STATUS_MAP[status]?.label ?? status,
  }));
}

const LINE_TYPE_LABEL: Record<string, string> = {
  normal: 'Normal',
  sizerun_khusus: 'Sizerun khusus',
};

/** Format angka decimal backend (dikirim sebagai string "1.200") ke id-ID. */
export function qty(value: any): string {
  return number(value, 3);
}

/**
 * Tabel kebutuhan material.
 *
 * `lines` shape gabungan dari preview (`POST /admin/spk-msp/preview`) dan
 * snapshot tersimpan (`spk_msp.lines`) — keduanya memuat
 * qty_spk_bom/qty_msp_bom/lost_pct/total_spk/total_msp/kebutuhan_spk/kebutuhan_msp.
 */
export function KebutuhanTable({
  lines,
  showBasis = false,
  emptyText = 'Belum ada baris material.',
}: {
  lines: any[];
  showBasis?: boolean;
  emptyText?: string;
}) {
  if ((lines ?? []).length === 0) {
    return <p className="p-4 text-center text-sm text-gray-500">{emptyText}</p>;
  }

  return (
    <div className="overflow-x-auto">
      <table className="w-full border-collapse text-left">
        <thead>
          <tr className="border-b bg-gray-50">
            <th className="p-2 text-sm font-semibold text-gray-700">Item</th>
            <th className="p-2 text-sm font-semibold text-gray-700">Satuan</th>
            <th className="p-2 text-sm font-semibold text-gray-700">Tipe</th>
            <th className="p-2 text-sm font-semibold text-gray-700">Qty SPK (BOM)</th>
            <th className="p-2 text-sm font-semibold text-gray-700">Qty MSP (BOM)</th>
            <th className="p-2 text-sm font-semibold text-gray-700">Lost (%)</th>
            <th className="p-2 text-sm font-semibold text-gray-700">BSJ/HFG</th>
            {showBasis && <th className="p-2 text-sm font-semibold text-gray-700">Basis Hitung</th>}
            <th className="p-2 text-sm font-semibold text-gray-700">Total SPK</th>
            <th className="p-2 text-sm font-semibold text-gray-700">Total MSP</th>
            <th className="p-2 text-sm font-semibold text-gray-700">Kebutuhan SPK</th>
            <th className="p-2 text-sm font-semibold text-gray-700">Kebutuhan MSP</th>
            <th className="p-2 text-sm font-semibold text-gray-700">Range Size</th>
          </tr>
        </thead>
        <tbody>
          {(lines ?? []).map((line: any, index: number) => (
            <tr key={line.id ?? index} className="border-b hover:bg-gray-50">
              <td className="p-2 text-sm">
                <span className="font-medium">{text(line.item_code)}</span>
                <span className="block text-xs text-gray-500">{text(line.item_description)}</span>
              </td>
              <td className="p-2 text-sm">{text(line.unit_code)}</td>
              <td className="p-2 text-sm">
                {LINE_TYPE_LABEL[line.line_type] ?? text(line.line_type)}
              </td>
              <td className="p-2 text-sm tabular-nums">{qty(line.qty_spk_bom)}</td>
              <td className="p-2 text-sm tabular-nums">{qty(line.qty_msp_bom)}</td>
              <td className="p-2 text-sm tabular-nums">{qty(line.lost_pct)}</td>
              <td className="p-2 text-sm tabular-nums">{qty(line.bsj_hfg)}</td>
              {showBasis && <td className="p-2 text-sm tabular-nums">{qty(line.basis)}</td>}
              <td className="p-2 text-sm font-medium tabular-nums">{qty(line.total_spk)}</td>
              <td className="p-2 text-sm font-medium tabular-nums">{qty(line.total_msp)}</td>
              <td className="p-2 text-sm font-medium tabular-nums">{qty(line.kebutuhan_spk)}</td>
              <td className="p-2 text-sm font-medium tabular-nums">{qty(line.kebutuhan_msp)}</td>
              <td className="p-2 text-sm">
                {(line.size_range_names ?? line.size_range ?? []).length > 0 ? (
                  (line.size_range_names ?? line.size_range).join(', ')
                ) : (
                  <span className="text-gray-400">-</span>
                )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
