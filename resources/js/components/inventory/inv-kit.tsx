import { Badge } from '@/components/ui/badge';
import { number, text } from '@/components/master-data/master-kit';

/**
 * Kit UI Inventory (Fase 3): PO, GR, Stok, Kartu Stok.
 *
 * - Status badge PO D10 (draft/submitted/approved/partially_received/
 *   received/closed/rejected) warna per status.
 * - Nominal uang hanya di PO/GR (D18); qty per satuan tidak dijumlah
 *   lintas satuan.
 * - Kurs snapshot + total IDR (D12) — angka dari backend, FE hanya tampil.
 * - Bahasa Indonesia (D17).
 */

const PO_STATUS_MAP: Record<string, { label: string; className: string }> = {
  draft: {
    label: 'Draft',
    className: 'border-transparent bg-gray-100 text-gray-700',
  },
  submitted: {
    label: 'Diajukan',
    className: 'border-transparent bg-blue-100 text-blue-800',
  },
  approved: {
    label: 'Disetujui',
    className: 'border-transparent bg-emerald-100 text-emerald-800',
  },
  partially_received: {
    label: 'Diterima Sebagian',
    className: 'border-transparent bg-amber-100 text-amber-800',
  },
  received: {
    label: 'Diterima Penuh',
    className: 'border-transparent bg-teal-100 text-teal-800',
  },
  closed: {
    label: 'Ditutup',
    className: 'border-transparent bg-slate-200 text-slate-700',
  },
  rejected: {
    label: 'Ditolak',
    className: 'border-transparent bg-red-100 text-red-700',
  },
};

export function PoStatusBadge({ status }: { status: string }) {
  const map = PO_STATUS_MAP[status] ?? { label: status, className: undefined };

  return <Badge className={map.className}>{map.label}</Badge>;
}

export function poStatusLabel(status: string): string {
  return PO_STATUS_MAP[status]?.label ?? status;
}

/** Format angka qty (3 desimal, id-ID). */
export function qty(value: any): string {
  return number(value, 3);
}

/** Format nominal mata uang (2 desimal) + kode. */
export function money(value: any, code?: string): string {
  const formatted = number(value, 2);

  return code ? `${formatted} ${code}` : formatted;
}

/** Format nominal IDR (2 desimal, prefiks Rp). */
export function idr(value: any): string {
  return `Rp ${number(value, 2)}`;
}

/** Label referensi gerakan stok (gr/po/adjust). */
export function movementRefLabel(refType: any): string {
  const map: Record<string, string> = {
    gr: 'Barang Datang',
    po: 'PO',
    adjust: 'Penyesuaian',
  };

  return map[String(refType ?? '')] ?? text(refType);
}

/** Format tanggal (ISO/string Carbon) ke tampilan Indonesia. */
export function tanggal(value: any): string {
  if (value === null || value === undefined || value === '') {
    return '-';
  }

  const date = new Date(String(value).includes('T') ? String(value) : `${String(value)}T00:00:00`);

  if (Number.isNaN(date.getTime())) {
    return String(value);
  }

  return date.toLocaleDateString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  });
}
