import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PoStatusBadge, idr, money, qty } from '@/components/inventory/inv-kit';
import { text } from '@/components/master-data/master-kit';

interface GrLineState {
  id: number;
  item_code: string;
  description: string;
  unit_code: string;
  qty: string;
  already_received: string;
  qty_received: string;
  qty_remaining: string;
  price: string;
  subtotal: string;
  notes: string;
}

/**
 * Form Barang Datang (GR):
 * pilih PO (approved/partially_received) → input qty diterima per baris
 * (partial allowed, maks sisa) → posting. Qty 0 diabaikan (tidak diposting).
 */
export default function Create({ purchase_orders, selected_po_id, selected_po }: any) {
  const [lines, setLines] = useState<GrLineState[]>(() =>
    (selected_po?.lines ?? []).map((line: any) => ({
      id: line.id,
      item_code: text(line.item_code),
      description: text(line.description),
      unit_code: text(line.unit_code),
      qty: String(line.qty ?? ''),
      already_received: String(line.qty_received ?? '0'),
      qty_received: '',
      qty_remaining: String(line.qty_remaining ?? ''),
      price: String(line.price ?? ''),
      subtotal: String(line.subtotal ?? ''),
      notes: '',
    })),
  );

  const { data, setData, post, processing, errors, transform } = useForm({
    date: new Date().toISOString().slice(0, 10),
    po_id: selected_po_id ?? '',
    notes: '',
  });

  const [lineErrors, setLineErrors] = useState<Record<number, string>>({});

  const choosePo = (poId: string) => {
    if (!poId) {
      router.get('/admin/gr/create');

      return;
    }

    router.get('/admin/gr/create', { po_id: poId }, { preserveScroll: false });
  };

  const setQty = (lineId: number, value: string) => {
    setLineErrors((current) => ({ ...current, [lineId]: '' }));
    setLines((current) =>
      current.map((line) => (line.id === lineId ? { ...line, qty_received: value } : line)),
    );
  };

  const setNote = (lineId: number, value: string) => {
    setLines((current) =>
      current.map((line) => (line.id === lineId ? { ...line, notes: value } : line)),
    );
  };

  const fillAllRemaining = () => {
    setLines((current) =>
      current.map((line) => ({ ...line, qty_received: line.qty_remaining })),
    );
  };

  const submit = (event: FormEvent) => {
    event.preventDefault();

    const nextErrors: Record<number, string> = {};
    const payload = lines
      .map((line) => ({ ...line, numeric: Number(line.qty_received || 0) }))
      .filter((line) => line.numeric > 0);

    lines.forEach((line) => {
      const value = Number(line.qty_received || 0);

      if (Number.isNaN(value) || value < 0) {
        nextErrors[line.id] = 'Qty diterima tidak valid.';
      } else if (value > Number(line.qty_remaining || 0) + 0.0005) {
        nextErrors[line.id] = `Maks sisa ${qty(line.qty_remaining)}.`;
      }
    });

    setLineErrors(nextErrors);

    if (Object.keys(nextErrors).length > 0) {
      return;
    }

    if (payload.length === 0) {
      setLineErrors(
        Object.fromEntries(lines.map((line) => [line.id, 'Isi minimal satu qty diterima.'])),
      );

      return;
    }

    transform(() => ({
      date: data.date,
      po_id: data.po_id,
      notes: data.notes || null,
      lines: payload.map((line) => ({
        po_line_id: line.id,
        qty_received: line.numeric,
        notes: line.notes || null,
      })),
    }));

    post('/admin/gr', { preserveScroll: true });
  };

  const totalReceived = lines.reduce(
    (sum, line) => sum + Number(line.qty_received || 0),
    0,
  );

  return (
    <>
      <Head title="Tambah Barang Datang" />
      <div className="mx-auto max-w-7xl px-1 py-6 sm:px-6 lg:px-8">
        <div className="rounded-lg bg-white p-6 shadow-sm">
          <div className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <h2 className="text-xl font-semibold text-gray-800">Tambah Barang Datang (GR)</h2>
              <p className="mt-1 text-sm text-gray-500">
                Pilih PO berstatus Disetujui / Diterima Sebagian → isi qty diterima per baris
                (boleh parsial, maks sisa) → posting untuk menambah stok.
              </p>
            </div>
            <Button variant="outline" asChild>
              <Link href="/admin/gr">Batal</Link>
            </Button>
          </div>

          <form onSubmit={submit} className="space-y-6">
            <fieldset className="grid grid-cols-1 gap-4 md:grid-cols-3">
              <div className="md:col-span-2">
                <Label htmlFor="po_id" className="mb-1 block">
                  Purchase Order <span className="text-red-500">*</span>
                </Label>
                <select
                  id="po_id"
                  value={data.po_id}
                  onChange={(event) => choosePo(event.target.value)}
                  className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                  required
                >
                  <option value="">-- Pilih PO --</option>
                  {(purchase_orders ?? []).map((po: any) => (
                    <option key={po.id} value={po.id}>
                      {po.po_no} — {po.supplier_name} ({po.status})
                    </option>
                  ))}
                </select>
                {(purchase_orders ?? []).length === 0 && (
                  <p className="mt-1 text-xs text-amber-700">
                    Tidak ada PO berstatus Disetujui / Diterima Sebagian. Setujui PO terlebih
                    dahulu.
                  </p>
                )}
                {errors.po_id && <p className="mt-1 text-sm text-red-600">{errors.po_id}</p>}
              </div>

              <div>
                <Label htmlFor="date" className="mb-1 block">
                  Tanggal Terima <span className="text-red-500">*</span>
                </Label>
                <Input
                  id="date"
                  type="date"
                  value={data.date}
                  onChange={(event) => setData('date', event.target.value)}
                  required
                />
                {errors.date && <p className="mt-1 text-sm text-red-600">{errors.date}</p>}
              </div>

              <div className="md:col-span-3">
                <Label htmlFor="notes" className="mb-1 block">
                  Catatan
                </Label>
                <Input
                  id="notes"
                  value={data.notes}
                  onChange={(event) => setData('notes', event.target.value)}
                  placeholder="Catatan penerimaan (opsional)"
                />
                {errors.notes && <p className="mt-1 text-sm text-red-600">{errors.notes}</p>}
              </div>
            </fieldset>

            {!selected_po ? (
              <p className="rounded-md border border-dashed p-4 text-sm text-gray-500">
                Pilih PO untuk menampilkan baris yang belum diterima.
              </p>
            ) : (
              <>
                <div className="rounded-md bg-gray-50 p-4 text-sm">
                  <div className="grid grid-cols-1 gap-3 md:grid-cols-4">
                    <div>
                      <span className="block text-gray-500">No. PO</span>
                      <Link
                        href={`/admin/po/${selected_po.id}`}
                        className="font-medium text-blue-600 hover:underline"
                      >
                        {selected_po.po_no}
                      </Link>
                    </div>
                    <div>
                      <span className="block text-gray-500">Supplier</span>
                      <span className="font-medium">{text(selected_po.supplier_name)}</span>
                    </div>
                    <div>
                      <span className="block text-gray-500">Status PO</span>
                      <PoStatusBadge status={selected_po.status} />
                    </div>
                    <div>
                      <span className="block text-gray-500">Total PO</span>
                      <span className="font-medium tabular-nums">
                        {money(selected_po.total, selected_po.currency_code)} (
                        {idr(selected_po.total_idr)})
                      </span>
                    </div>
                  </div>
                </div>

                <div>
                  <div className="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <h3 className="text-base font-semibold text-gray-800">
                      Qty Diterima per Baris
                      <span className="ml-2 text-xs font-normal text-gray-500">
                        total qty diterima: {qty(totalReceived)}
                      </span>
                    </h3>
                    <Button
                      type="button"
                      variant="outline"
                      size="sm"
                      onClick={fillAllRemaining}
                    >
                      Isi Semua Sisa
                    </Button>
                  </div>

                  <div className="overflow-x-auto rounded-md border">
                    <table className="w-full border-collapse text-left">
                      <thead>
                        <tr className="border-b bg-gray-50">
                          <th className="p-2 text-sm font-semibold text-gray-700">Item</th>
                          <th className="p-2 text-sm font-semibold text-gray-700">Deskripsi</th>
                          <th className="p-2 text-sm font-semibold text-gray-700">Satuan</th>
                          <th className="p-2 text-sm font-semibold text-gray-700">Qty PO</th>
                          <th className="p-2 text-sm font-semibold text-gray-700">Sudah Diterima</th>
                          <th className="p-2 text-sm font-semibold text-gray-700">Sisa</th>
                          <th className="p-2 text-sm font-semibold text-gray-700">
                            Qty Diterima Sekarang
                          </th>
                          <th className="p-2 text-sm font-semibold text-gray-700">Catatan</th>
                        </tr>
                      </thead>
                      <tbody>
                        {lines.length === 0 ? (
                          <tr>
                            <td colSpan={8} className="p-4 text-center text-sm text-gray-500">
                              PO ini tidak memiliki baris.
                            </td>
                          </tr>
                        ) : (
                          lines.map((line) => {
                            const remaining = Number(line.qty_remaining || 0);

                            return (
                              <tr key={line.id} className="border-b align-top">
                                <td className="p-2 text-sm font-medium">{line.item_code}</td>
                                <td className="max-w-[16rem] p-2 text-sm text-gray-600">
                                  {line.description}
                                </td>
                                <td className="p-2 text-sm">{line.unit_code}</td>
                                <td className="p-2 text-sm tabular-nums">{qty(line.qty)}</td>
                                <td className="p-2 text-sm tabular-nums text-teal-700">
                                  {qty(line.already_received)}
                                </td>
                                <td className="p-2 text-sm tabular-nums text-amber-700">
                                  {qty(line.qty_remaining)}
                                </td>
                                <td className="p-2">
                                  <Input
                                    type="number"
                                    min="0"
                                    max={remaining}
                                    step="0.001"
                                    aria-label={`Qty diterima ${line.item_code}`}
                                    value={line.qty_received}
                                    placeholder={`maks ${qty(line.qty_remaining)}`}
                                    onChange={(event) => setQty(line.id, event.target.value)}
                                    className="w-32"
                                  />
                                  {lineErrors[line.id] && (
                                    <p className="mt-1 text-xs text-red-600">
                                      {lineErrors[line.id]}
                                    </p>
                                  )}
                                </td>
                                <td className="p-2">
                                  <Input
                                    value={line.notes}
                                    aria-label={`Catatan ${line.item_code}`}
                                    onChange={(event) => setNote(line.id, event.target.value)}
                                    className="w-40"
                                  />
                                </td>
                              </tr>
                            );
                          })
                        )}
                      </tbody>
                    </table>
                  </div>
                  <p className="mt-2 text-xs text-gray-500">
                    Baris dengan qty 0 tidak diposting. GR tidak dapat diubah setelah diposting
                    (D13).
                  </p>
                </div>
              </>
            )}

            {(errors as Record<string, any>).lines && (
              <p className="rounded-md bg-red-50 p-2 text-sm text-red-700">
                {(errors as Record<string, any>).lines as string}
              </p>
            )}

            <div className="flex justify-end gap-2 border-t pt-4">
              <Button type="button" variant="outline" asChild>
                <Link href="/admin/gr">Batal</Link>
              </Button>
              <Button type="submit" disabled={processing || !selected_po}>
                {processing ? 'Memposting...' : 'Posting Barang Datang'}
              </Button>
            </div>
          </form>
        </div>
      </div>
    </>
  );
}
