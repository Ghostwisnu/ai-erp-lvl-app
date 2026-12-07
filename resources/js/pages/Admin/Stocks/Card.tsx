import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PrintExportGroup } from '@/components/print/print-kit';
import { PageCard, text } from '@/components/master-data/master-kit';
import { movementRefLabel, qty } from '@/components/inventory/inv-kit';

/**
 * Kartu Stok — pilih item → daftar stock_movements berurutan
 * (tanggal, referensi, masuk, keluar, saldo) + saldo awal & akhir.
 * Filter tanggal opsional (from/to), saldo awal dihitung backend.
 */
export default function Card({ items, selected_item_id, selected_item, opening_balance, movements, filters }: any) {
  const [itemId, setItemId] = useState<string>(
    selected_item_id ? String(selected_item_id) : '',
  );
  const [from, setFrom] = useState<string>(filters?.from ?? '');
  const [to, setTo] = useState<string>(filters?.to ?? '');

  const rows: any[] = movements ?? [];
  const opening = Number(opening_balance ?? 0);
  const totalIn = rows.reduce((sum, row) => sum + Number(row.qty_in ?? 0), 0);
  const totalOut = rows.reduce((sum, row) => sum + Number(row.qty_out ?? 0), 0);
  const minStock = Number(selected_item?.min_stock ?? 0);
  const onHand = Number(selected_item?.qty_on_hand ?? 0);
  const isLow = minStock > 0 && onHand < minStock;

  // Backend mengurutkan kartu per movement_date; balance_after dihitung per id.
  // Bila tanggal gerakan tidak kronologis terhadap id, saldo berjalan bisa
  // terlihat naik-turun — tandai agar tidak salah dibaca.
  const outOfOrder = rows.some((row, index) => {
    if (index === 0) {
      return false;
    }

    return Number(row.id) < Number(rows[index - 1].id);
  });
  const lastBalance = rows.length > 0 ? Number(rows[rows.length - 1].balance_after) : opening;
  const balanceMismatch = Math.abs(lastBalance - onHand) > 0.0005;

  const submit = (event: FormEvent) => {
    event.preventDefault();

    const params: Record<string, any> = {};

    if (itemId) {
      params.item_id = itemId;
    }

    if (from) {
      params.from = from;
    }

    if (to) {
      params.to = to;
    }

    router.get('/admin/stocks/kartu-stok', params, { preserveScroll: true });
  };

  return (
    <>
      <Head title="Kartu Stok" />
      <PageCard
        title="Kartu Stok"
        description="Riwayat pergerakan stok per item (masuk, keluar, saldo berjalan)."
        actions={
          <div className="flex flex-wrap items-center gap-2">
            <Button variant="outline" asChild>
              <Link href="/admin/stocks">Kembali ke Stok</Link>
            </Button>
            <PrintExportGroup
              printHref={itemId ? `/admin/stocks/card/print-pdf/${itemId}` : undefined}
              printLabel="Cetak Kartu Stok"
              exportHref={itemId ? `/admin/stocks/card/export-excel/${itemId}` : undefined}
              query={{ from: from || undefined, to: to || undefined }}
            />
            {!itemId && (
              <span className="text-xs text-gray-500">Pilih item dulu untuk mencetak kartu stok.</span>
            )}
          </div>
        }
      >
        <form onSubmit={submit} className="mb-6 grid grid-cols-1 gap-3 md:grid-cols-4">
          <div className="md:col-span-2">
            <Label htmlFor="item_id" className="mb-1 block">
              Item
            </Label>
            <select
              id="item_id"
              value={itemId}
              onChange={(event) => setItemId(event.target.value)}
              className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
            >
              <option value="">-- Pilih Item --</option>
              {(items ?? []).map((item: any) => (
                <option key={item.id} value={item.id}>
                  {item.item_code} — {item.description}
                </option>
              ))}
            </select>
          </div>
          <div>
            <Label htmlFor="from" className="mb-1 block">
              Dari Tanggal
            </Label>
            <Input
              id="from"
              type="date"
              value={from}
              onChange={(event) => setFrom(event.target.value)}
            />
          </div>
          <div>
            <Label htmlFor="to" className="mb-1 block">
              Sampai Tanggal
            </Label>
            <Input id="to" type="date" value={to} onChange={(event) => setTo(event.target.value)} />
          </div>
          <div className="md:col-span-4">
            <Button type="submit" disabled={!itemId}>
              Tampilkan Kartu Stok
            </Button>
          </div>
        </form>

        {!selected_item ? (
          <p className="rounded-md border border-dashed p-4 text-sm text-gray-500">
            Pilih item untuk menampilkan kartu stok.
          </p>
        ) : (
          <>
            <div className="mb-6 grid grid-cols-1 gap-4 rounded-md bg-gray-50 p-4 md:grid-cols-4">
              <div>
                <span className="block text-sm text-gray-500">Item</span>
                <span className="font-medium">
                  {text(selected_item.item_code)} — {text(selected_item.description)}
                </span>
                <span className="block text-xs text-gray-500">
                  Satuan: {text(selected_item.unit_code)}
                </span>
              </div>
              <div>
                <span className="block text-sm text-gray-500">On Hand</span>
                <span className="text-lg font-semibold tabular-nums">
                  {qty(selected_item.qty_on_hand)}
                </span>
              </div>
              <div>
                <span className="block text-sm text-gray-500">Min Stock</span>
                <span className="font-medium tabular-nums">{qty(selected_item.min_stock)}</span>
              </div>
              <div>
                <span className="block text-sm text-gray-500">Status</span>
                {isLow ? (
                  <Badge className="border-transparent bg-red-100 text-red-700">
                    Di bawah min
                  </Badge>
                ) : (
                  <Badge className="border-transparent bg-emerald-100 text-emerald-800">
                    Aman
                  </Badge>
                )}
              </div>
            </div>

            <div className="overflow-x-auto rounded-md border">
              <table className="w-full border-collapse text-left">
                <thead>
                  <tr className="border-b bg-gray-50">
                    <th className="p-2 text-sm font-semibold text-gray-700">Tanggal</th>
                    <th className="p-2 text-sm font-semibold text-gray-700">Referensi</th>
                    <th className="p-2 text-sm font-semibold text-gray-700">Masuk</th>
                    <th className="p-2 text-sm font-semibold text-gray-700">Keluar</th>
                    <th className="p-2 text-sm font-semibold text-gray-700">Saldo</th>
                    <th className="p-2 text-sm font-semibold text-gray-700">Catatan</th>
                    <th className="p-2 text-sm font-semibold text-gray-700">Oleh</th>
                  </tr>
                </thead>
                <tbody>
                  <tr className="border-b bg-gray-50/60">
                    <td className="p-2 text-sm text-gray-500" colSpan={4}>
                      Saldo awal{filters?.from ? ` (sebelum ${filters.from})` : ''}
                    </td>
                    <td className="p-2 text-sm font-medium tabular-nums">{qty(opening)}</td>
                    <td className="p-2 text-sm text-gray-400" colSpan={2}>
                      -
                    </td>
                  </tr>

                  {rows.length === 0 ? (
                    <tr>
                      <td colSpan={7} className="p-4 text-center text-sm text-gray-500">
                        Belum ada pergerakan stok pada rentang ini.
                      </td>
                    </tr>
                  ) : (
                    rows.map((row) => (
                      <tr key={row.id} className="border-b hover:bg-gray-50">
                        <td className="p-2 text-sm">{text(row.movement_date)}</td>
                        <td className="p-2 text-sm">
                          {row.ref_type === 'gr' && row.ref_id ? (
                            <Link
                              href={`/admin/gr/${row.ref_id}`}
                              className="text-blue-600 hover:underline"
                            >
                              {movementRefLabel(row.ref_type)} #{row.ref_id}
                            </Link>
                          ) : (
                            <>
                              {movementRefLabel(row.ref_type)}
                              {row.ref_id ? ` #${row.ref_id}` : ''}
                            </>
                          )}
                        </td>
                        <td className="p-2 text-sm tabular-nums text-teal-700">
                          {Number(row.qty_in ?? 0) > 0 ? qty(row.qty_in) : '-'}
                        </td>
                        <td className="p-2 text-sm tabular-nums text-red-700">
                          {Number(row.qty_out ?? 0) > 0 ? qty(row.qty_out) : '-'}
                        </td>
                        <td className="p-2 text-sm font-medium tabular-nums">
                          {qty(row.balance_after)}
                        </td>
                        <td className="p-2 text-sm text-gray-600">{text(row.notes)}</td>
                        <td className="p-2 text-sm text-gray-600">
                          {text(row.created_by_name)}
                        </td>
                      </tr>
                    ))
                  )}

                  <tr className="border-t-2 bg-gray-50 font-semibold">
                    <td className="p-2 text-sm" colSpan={2}>
                      Total ({rows.length} gerakan)
                    </td>
                    <td className="p-2 text-sm tabular-nums text-teal-700">{qty(totalIn)}</td>
                    <td className="p-2 text-sm tabular-nums text-red-700">{qty(totalOut)}</td>
                    <td className="p-2 text-sm tabular-nums">{qty(onHand)}</td>
                    <td className="p-2 text-sm text-gray-500" colSpan={2}>
                      saldo akhir (on hand)
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            {(outOfOrder || balanceMismatch) && (
              <p className="mt-2 rounded-md border border-amber-200 bg-amber-50 p-2 text-xs text-amber-800">
                Catatan: backend mengurutkan gerakan per tanggal, sementara saldo berjalan
                dihitung per urutan input. Baris dapat terlihat tidak monoton; patokan saldo akhir
                adalah kolom <strong>On Hand</strong> ({qty(onHand)}).
              </p>
            )}

            <p className="mt-3 text-xs text-gray-500">
              Saldo berjalan diambil dari kolom <code>balance_after</code> tiap gerakan (D13);
              qty tidak dijumlah lintas satuan (D18).
            </p>
          </>
        )}
      </PageCard>
    </>
  );
}