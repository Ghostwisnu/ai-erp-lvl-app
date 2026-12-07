import { Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { PrintExportGroup, PrintPdfIconLink, ExportExcelIconLink } from '@/components/print/print-kit';
import { PageCard, text } from '@/components/master-data/master-kit';
import { qty } from '@/components/inventory/inv-kit';

/**
 * Index Stok (Inventory, D13).
 *
 * props: stocks[] (tanpa paginator — collection), summary{total_items,low_count},
 * filters{search,low}. Alert merah bila on hand < min stock.
 * Qty tidak dijumlah lintas satuan (D18) — total hanya jumlah item.
 */
export default function Index({ stocks, summary, filters }: any) {
  const rows: any[] = stocks ?? [];
  const [search, setSearch] = useState<string>(filters?.search ?? '');
  const [onlyLow, setOnlyLow] = useState<boolean>(Boolean(filters?.low));
  const isFirstRender = useRef(true);

  useEffect(() => {
    if (isFirstRender.current) {
      isFirstRender.current = false;

      return;
    }

    const timer = setTimeout(() => {
      const params: Record<string, any> = {};

      if (search) {
        params.search = search;
      }

      if (onlyLow) {
        params.low = 1;
      }

      router.get('/admin/stocks', params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
      });
    }, 300);

    return () => clearTimeout(timer);
  }, [search, onlyLow]);

  const submit = (event: FormEvent) => {
    event.preventDefault();

    const params: Record<string, any> = {};

    if (search) {
      params.search = search;
    }

    if (onlyLow) {
      params.low = 1;
    }

    router.get('/admin/stocks', params, { preserveState: true, preserveScroll: true });
  };

  const lowCount = summary?.low_count ?? rows.filter((row) => row.is_low).length;
  const totalItems = summary?.total_items ?? rows.length;

  return (
    <PageCard
      title="Stok"
      description="Saldo stok per item. Baris dengan on hand di bawah min stock ditandai merah (D13)."
      actions={
        <div className="flex flex-wrap items-center gap-2">
          <Button variant="outline" asChild>
            <Link href="/admin/stocks/kartu-stok">Kartu Stok</Link>
          </Button>
          <PrintExportGroup
            printHref="/admin/stocks/print-pdf"
            printLabel="Cetak List Stok"
            exportHref="/admin/stocks/export-excel"
            query={{ search, low: onlyLow ? 1 : undefined }}
          />
        </div>
      }
    >
      {lowCount > 0 && (
        <div
          role="alert"
          className="mb-4 flex items-start gap-2 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800"
        >
          <span aria-hidden="true">⚠</span>
          <span>
            <strong>{lowCount} item</strong> berada di bawah min stock dan perlu segera dipesan
            ulang.
          </span>
        </div>
      )}

      <div className="mb-4 flex flex-col gap-3 md:flex-row md:items-center">
        <form onSubmit={submit} className="flex w-full gap-2 md:max-w-md">
          <Input
            type="text"
            placeholder="Cari kode atau deskripsi item..."
            value={search}
            onChange={(event) => setSearch(event.target.value)}
            className="w-full"
          />
          <Button type="submit" variant="outline">
            Cari
          </Button>
        </form>
        <label className="flex items-center gap-2 text-sm text-gray-700">
          <input
            type="checkbox"
            checked={onlyLow}
            onChange={(event) => setOnlyLow(event.target.checked)}
            className="size-4"
          />
          Hanya di bawah min stock
        </label>
        <span className="text-sm text-gray-500 md:ml-auto">
          {totalItems} item • <span className="font-medium text-red-700">{lowCount} alert</span>
        </span>
      </div>

      <div className="overflow-x-auto">
        <table className="w-full border-collapse text-left">
          <thead>
            <tr className="border-b bg-gray-50">
              <th className="p-2 text-sm font-semibold text-gray-700">Item</th>
              <th className="p-2 text-sm font-semibold text-gray-700">Deskripsi</th>
              <th className="p-2 text-sm font-semibold text-gray-700">Satuan</th>
              <th className="p-2 text-sm font-semibold text-gray-700">Gudang</th>
              <th className="p-2 text-sm font-semibold text-gray-700">On Hand</th>
              <th className="p-2 text-sm font-semibold text-gray-700">Reserved</th>
              <th className="p-2 text-sm font-semibold text-gray-700">Min Stock</th>
              <th className="p-2 text-sm font-semibold text-gray-700">Status</th>
              <th className="p-2 text-sm font-semibold text-gray-700">Aksi</th>
            </tr>
          </thead>
          <tbody>
            {rows.length === 0 ? (
              <tr>
                <td colSpan={9} className="p-6 text-center text-sm text-gray-500">
                  Belum ada data stok. Stok bertambah setelah posting Barang Datang (GR).
                </td>
              </tr>
            ) : (
              rows.map((row) => (
                <tr
                  key={row.id}
                  className={
                    row.is_low ? 'border-b bg-red-50 hover:bg-red-100' : 'border-b hover:bg-gray-50'
                  }
                >
                  <td className="p-2 text-sm font-medium">{text(row.item_code)}</td>
                  <td className="max-w-[20rem] p-2 text-sm text-gray-600">
                    {text(row.description)}
                  </td>
                  <td className="p-2 text-sm">{text(row.unit_code)}</td>
                  <td className="p-2 text-sm">{text(row.warehouse)}</td>
                  <td
                    className={
                      row.is_low
                        ? 'p-2 text-sm font-semibold tabular-nums text-red-700'
                        : 'p-2 text-sm tabular-nums'
                    }
                  >
                    {qty(row.qty_on_hand)}
                  </td>
                  <td className="p-2 text-sm tabular-nums">{qty(row.qty_reserved)}</td>
                  <td className="p-2 text-sm tabular-nums">{qty(row.min_stock)}</td>
                  <td className="p-2">
                    {row.is_low ? (
                      <Badge className="border-transparent bg-red-100 text-red-700">
                        Di bawah min
                      </Badge>
                    ) : (
                      <Badge className="border-transparent bg-emerald-100 text-emerald-800">
                        Aman
                      </Badge>
                    )}
                  </td>
                  <td className="p-2">
                    <div className="flex flex-wrap items-center gap-3">
                      <Link
                        href={`/admin/stocks/kartu-stok?item_id=${row.item_id}`}
                        className="text-sm font-medium text-blue-600 hover:underline"
                      >
                        Kartu Stok
                      </Link>
                      <PrintPdfIconLink
                        href={`/admin/stocks/card/print-pdf/${row.item_id}`}
                        label={`Cetak Kartu Stok ${row.item_code}`}
                      />
                      <ExportExcelIconLink
                        href={`/admin/stocks/card/export-excel/${row.item_id}`}
                        label={`Ekspor Excel Kartu Stok ${row.item_code}`}
                      />
                    </div>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>

      <p className="mt-3 text-xs text-gray-500">
        Qty per satuan tidak dijumlahkan lintas satuan (D18). Angka saldo berasal dari posting GR
        dan penyesuaian.
      </p>
    </PageCard>
  );
}
