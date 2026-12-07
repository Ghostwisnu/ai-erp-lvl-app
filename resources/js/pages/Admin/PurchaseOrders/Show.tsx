import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/components/ui/dialog';
import { PageCard, text } from '@/components/master-data/master-kit';
import { ExportExcelButton, PrintPdfButton } from '@/components/print/print-kit';
import {
  PoStatusBadge,
  idr,
  money,
  poStatusLabel,
  qty,
  tanggal,
} from '@/components/inventory/inv-kit';

const PHOTO_MAX_BYTES = 5 * 1024 * 1024;
const PHOTO_MIME = ['image/jpeg', 'image/png'];

/** Transisi yang ditawarkan sebagai tombol manual (penerimaan via GR, otomatis). */
const MANUAL_TRANSITIONS: Record<string, { label: string; className?: string }> = {
  submitted: { label: 'Submit', className: 'bg-blue-600 text-white hover:bg-blue-700' },
  approved: { label: 'Approve', className: 'bg-emerald-600 text-white hover:bg-emerald-700' },
  rejected: { label: 'Reject', className: 'bg-red-600 text-white hover:bg-red-700' },
  closed: { label: 'Close', className: '' },
};

function StatusDialog({
  po,
  to,
  label,
  buttonClassName,
  needsApprover,
  canApprove,
}: {
  po: any;
  to: string;
  label: string;
  buttonClassName?: string;
  needsApprover: boolean;
  canApprove: boolean;
}) {
  const [note, setNote] = useState('');
  const [processing, setProcessing] = useState(false);

  if (needsApprover && !canApprove) {
    return (
      <Button
        type="button"
        variant="outline"
        disabled
        title="Hanya role approver (purchasing/admin) yang dapat menyetujui atau menolak PO."
      >
        {label}
      </Button>
    );
  }

  return (
    <Dialog>
      <DialogTrigger asChild>
        <Button type="button" className={buttonClassName}>
          {label}
        </Button>
      </DialogTrigger>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>
            {label} PO {po.po_no}?
          </DialogTitle>
          <DialogDescription>
            Status akan berubah dari <strong>{poStatusLabel(po.status)}</strong> menjadi{' '}
            <strong>{poStatusLabel(to)}</strong>.
          </DialogDescription>
        </DialogHeader>
        <div>
          <Label htmlFor={`note-${to}`} className="mb-1 block">
            Catatan (opsional)
          </Label>
          <Input
            id={`note-${to}`}
            value={note}
            onChange={(event) => setNote(event.target.value)}
            placeholder="mis. alasan persetujuan/penolakan"
          />
        </div>
        <DialogFooter>
          <DialogClose asChild>
            <Button type="button" variant="outline">
              Batal
            </Button>
          </DialogClose>
          <Button
            type="button"
            disabled={processing}
            onClick={() => {
              setProcessing(true);
              router.post(
                `/admin/po/${po.id}/status`,
                { status: to, note: note || null },
                {
                  preserveScroll: true,
                  onFinish: () => setProcessing(false),
                },
              );
            }}
          >
            {processing ? 'Memproses...' : label}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}

function LinePhotos({ po, line, editable }: { po: any; line: any; editable: boolean }) {
  const [error, setError] = useState<string | null>(null);
  const [processing, setProcessing] = useState(false);

  const upload = (files: FileList | null) => {
    if (!files || files.length === 0) {
      return;
    }

    const form = new FormData();

    for (const file of Array.from(files)) {
      if (!PHOTO_MIME.includes(file.type)) {
        setError('Foto harus berformat JPG atau PNG.');
        continue;
      }

      if (file.size > PHOTO_MAX_BYTES) {
        setError(`Ukuran foto ${file.name} melebihi 5 MB.`);
        continue;
      }

      form.append('photos[]', file);
    }

    if (!form.has('photos[]')) {
      return;
    }

    setError(null);
    setProcessing(true);
    router.post(`/admin/po/${po.id}/lines/${line.id}/photos`, form, {
      preserveScroll: true,
      forceFormData: true,
      onFinish: () => setProcessing(false),
    });
  };

  const photos: any[] = line.photos ?? [];

  return (
    <div className="flex flex-col gap-2">
      {photos.length === 0 && !editable ? (
        <span className="text-xs text-gray-400">Tidak ada foto</span>
      ) : (
        <div className="flex flex-wrap gap-2">
          {photos.map((photo) => (
            <span key={photo.id} className="relative inline-block">
              <a href={photo.url} target="_blank" rel="noreferrer" title={photo.original_name}>
                <img
                  src={photo.url}
                  alt={photo.original_name ?? 'Foto baris PO'}
                  className="size-16 rounded border object-cover"
                />
              </a>
              {editable && (
                <button
                  type="button"
                  title="Hapus foto"
                  onClick={() =>
                    router.delete(`/admin/po/${po.id}/photos/${photo.id}`, {
                      preserveScroll: true,
                    })
                  }
                  className="absolute -top-1 -right-1 flex size-5 items-center justify-center rounded-full bg-red-600 text-xs text-white"
                >
                  ×
                </button>
              )}
            </span>
          ))}
        </div>
      )}

      {editable && (
        <>
          <label className="w-fit cursor-pointer text-xs font-medium text-blue-600 hover:underline">
            {processing ? 'Mengunggah...' : '+ Tambah Foto'}
            <input
              type="file"
              accept="image/jpeg,image/png"
              multiple
              className="hidden"
              onChange={(event) => {
                upload(event.target.files);
                event.target.value = '';
              }}
            />
          </label>
          <span className="text-[11px] text-gray-400">JPG/PNG, maks 5 MB per foto</span>
        </>
      )}

      {error && <p className="text-xs text-red-600">{error}</p>}
    </div>
  );
}

/**
 * Detail PO — header, baris, foto per baris, riwayat status (timeline),
 * tombol status Submit/Approve/Reject/Close (D10), daftar GR.
 */
export default function Show({ po, statuses: _statuses, can_approve }: any) {
  const lines: any[] = po?.lines ?? [];
  const histories: any[] = po?.status_histories ?? [];
  const receipts: any[] = po?.goods_receipts ?? [];
  const allowed: string[] = po?.allowed_transitions ?? [];
  const editable = po?.status === 'draft' || po?.status === 'rejected';
  const canReceive = po?.status === 'approved' || po?.status === 'partially_received';

  const manualTargets = allowed.filter((status) => MANUAL_TRANSITIONS[status] !== undefined);

  return (
    <>
      <Head title={`Detail ${po?.po_no}`} />
      <PageCard
        title={`Detail PO: ${po?.po_no}`}
        description={`Tanggal ${tanggal(po?.date)} • dibuat oleh ${text(po?.created_by_name)}`}
        actions={
          <div className="flex flex-wrap gap-2">
            <Button variant="outline" asChild>
              <Link href="/admin/po">Kembali</Link>
            </Button>
            {editable && (
              <Button variant="outline" asChild>
                <Link href={`/admin/po/${po?.id}/edit`}>Edit</Link>
              </Button>
            )}
            {canReceive && (
              <Button asChild>
                <Link href={`/admin/gr/create?po_id=${po?.id}`}>Buat Barang Datang</Link>
              </Button>
            )}
            <PrintPdfButton href={`/admin/po/${po?.id}/print-pdf`} label="Cetak PDF" />
            <ExportExcelButton href={`/admin/po/${po?.id}/export-excel`} label="Ekspor Excel" />
          </div>
        }
      >
        <div className="mb-6 grid grid-cols-1 gap-4 rounded-md bg-gray-50 p-4 md:grid-cols-3">
          <div>
            <span className="block text-sm text-gray-500">Status</span>
            <PoStatusBadge status={po?.status} />
          </div>
          <div>
            <span className="block text-sm text-gray-500">Supplier</span>
            <span className="font-medium">
              {text(po?.supplier?.supplier_code)} — {text(po?.supplier?.supplier_name)}
            </span>
            {po?.supplier?.address && (
              <span className="block text-xs text-gray-500">{po.supplier.address}</span>
            )}
          </div>
          <div>
            <span className="block text-sm text-gray-500">Mata Uang &amp; Kurs Snapshot</span>
            <span className="font-medium">
              {text(po?.currency_code)} • 1 {text(po?.currency_code)} ={' '}
              {money(po?.exchange_rate, 'IDR')}
            </span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Termin Pembayaran</span>
            <span className="font-medium">{text(po?.payment_term)}</span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Tanggal Kirim</span>
            <span className="font-medium">{tanggal(po?.delivery_date)}</span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">PPN</span>
            <span className="font-medium">{qty(po?.tax_pct)}%</span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Disetujui oleh</span>
            <span className="font-medium">
              {po?.approved_by_name ? `${po.approved_by_name} • ${po.approved_at ?? ''}` : '-'}
            </span>
          </div>
          <div className="md:col-span-2">
            <span className="block text-sm text-gray-500">Catatan</span>
            <span className="font-medium">{text(po?.notes)}</span>
          </div>
        </div>

        <div className="mb-8 grid grid-cols-2 gap-4 rounded-md border p-4 md:grid-cols-4">
          <div>
            <span className="block text-sm text-gray-500">Subtotal</span>
            <span className="font-medium tabular-nums">{money(po?.subtotal, po?.currency_code)}</span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">PPN</span>
            <span className="font-medium tabular-nums">
              {money(po?.tax_amount, po?.currency_code)}
            </span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Total</span>
            <span className="font-semibold tabular-nums">{money(po?.total, po?.currency_code)}</span>
          </div>
          <div>
            <span className="block text-sm text-gray-500">Total IDR (kurs snapshot)</span>
            <span className="font-semibold tabular-nums text-gray-900">{idr(po?.total_idr)}</span>
          </div>
        </div>

        {manualTargets.length > 0 && (
          <div className="mb-8 rounded-md border border-dashed p-4">
            <h3 className="mb-2 text-sm font-semibold text-gray-700">Aksi Status</h3>
            <div className="flex flex-wrap gap-2">
              {manualTargets.map((to) => (
                <StatusDialog
                  key={to}
                  po={po}
                  to={to}
                  label={MANUAL_TRANSITIONS[to].label}
                  buttonClassName={MANUAL_TRANSITIONS[to].className}
                  needsApprover={to === 'approved' || to === 'rejected'}
                  canApprove={Boolean(can_approve)}
                />
              ))}
            </div>
            <p className="mt-2 text-xs text-gray-500">
              Status <em>Diterima Sebagian</em> / <em>Diterima Penuh</em> berubah otomatis lewat
              posting Barang Datang (GR). Approve/Reject hanya untuk role approver.
            </p>
          </div>
        )}

        <div className="mb-8">
          <h3 className="mb-3 text-base font-semibold text-gray-800">
            Baris Material &amp; Foto
            <span className="ml-2 text-xs font-normal text-gray-500">
              qty dari nilai MSP (D11) • nominal dihitung server (D12/D18)
            </span>
          </h3>
          <div className="overflow-x-auto rounded-md border">
            <table className="w-full border-collapse text-left">
              <thead>
                <tr className="border-b bg-gray-50">
                  <th className="p-2 text-sm font-semibold text-gray-700">Item</th>
                  <th className="p-2 text-sm font-semibold text-gray-700">Deskripsi</th>
                  <th className="p-2 text-sm font-semibold text-gray-700">Satuan</th>
                  <th className="p-2 text-sm font-semibold text-gray-700">Qty</th>
                  <th className="p-2 text-sm font-semibold text-gray-700">Harga</th>
                  <th className="p-2 text-sm font-semibold text-gray-700">Subtotal</th>
                  <th className="p-2 text-sm font-semibold text-gray-700">Diterima / Sisa</th>
                  <th className="p-2 text-sm font-semibold text-gray-700">SPK Asal</th>
                  <th className="p-2 text-sm font-semibold text-gray-700">Foto</th>
                </tr>
              </thead>
              <tbody>
                {lines.length === 0 ? (
                  <tr>
                    <td colSpan={9} className="p-4 text-center text-sm text-gray-500">
                      Tidak ada baris material.
                    </td>
                  </tr>
                ) : (
                  lines.map((line) => (
                    <tr key={line.id} className="border-b align-top">
                      <td className="p-2 text-sm font-medium">{line.item_code}</td>
                      <td className="max-w-[16rem] p-2 text-sm text-gray-600">
                        {text(line.description_snapshot)}
                      </td>
                      <td className="p-2 text-sm">{text(line.unit_code)}</td>
                      <td className="p-2 text-sm tabular-nums">{qty(line.qty)}</td>
                      <td className="p-2 text-sm tabular-nums">{money(line.price, po?.currency_code)}</td>
                      <td className="p-2 text-sm font-medium tabular-nums">
                        {money(line.subtotal, po?.currency_code)}
                      </td>
                      <td className="p-2 text-sm tabular-nums">
                        <span className="text-teal-700">{qty(line.qty_received)}</span>
                        {' / '}
                        <span className="text-amber-700">{qty(line.qty_remaining)}</span>
                      </td>
                      <td className="p-2 text-sm">
                        {line.spk_msp_no ? (
                          <Badge variant="outline">{line.spk_msp_no}</Badge>
                        ) : (
                          <span className="text-gray-400">-</span>
                        )}
                      </td>
                      <td className="p-2">
                        <LinePhotos po={po} line={line} editable={editable} />
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>

        <div className="mb-8 grid grid-cols-1 gap-6 md:grid-cols-2">
          <div>
            <h3 className="mb-3 text-base font-semibold text-gray-800">Riwayat Status</h3>
            <ol className="space-y-3 border-l-2 border-gray-200 pl-4">
              {histories.length === 0 ? (
                <li className="text-sm text-gray-500">Belum ada riwayat.</li>
              ) : (
                histories.map((history) => (
                  <li key={history.id} className="relative">
                    <span className="absolute -left-[1.35rem] top-1 size-2.5 rounded-full bg-gray-400" />
                    <p className="text-sm font-medium text-gray-800">
                      {history.from_status ? `${poStatusLabel(history.from_status)} → ` : ''}
                      {poStatusLabel(history.to_status)}
                    </p>
                    {history.note && (
                      <p className="text-sm text-gray-600">{history.note}</p>
                    )}
                    <p className="text-xs text-gray-400">
                      {text(history.user_name)} • {history.created_at}
                    </p>
                  </li>
                ))
              )}
            </ol>
          </div>

          <div>
            <h3 className="mb-3 text-base font-semibold text-gray-800">Barang Datang (GR)</h3>
            {receipts.length === 0 ? (
              <p className="text-sm text-gray-500">
                Belum ada penerimaan.
                {canReceive && ' Gunakan tombol "Buat Barang Datang" untuk mencatat penerimaan.'}
              </p>
            ) : (
              <ul className="space-y-2">
                {receipts.map((receipt) => (
                  <li key={receipt.id} className="text-sm">
                    <Link
                      href={`/admin/gr/${receipt.id}`}
                      className="font-medium text-blue-600 hover:underline"
                    >
                      {receipt.gr_no}
                    </Link>
                    <span className="ml-2 text-gray-500">
                      {receipt.date} • {receipt.lines_count} baris
                    </span>
                  </li>
                ))}
              </ul>
            )}
          </div>
        </div>

        <p className="text-xs text-gray-500">
          Nominal uang hanya dicatat di PO/GR (D18); qty per satuan tidak dijumlahkan lintas
          satuan.
        </p>
      </PageCard>
    </>
  );
}
