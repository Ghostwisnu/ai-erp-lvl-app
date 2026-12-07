import { Head, Link, router, useForm } from '@inertiajs/react';
import axios from 'axios';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { DocStatusBadge, KebutuhanTable, qty } from '@/components/document-control/doc-kit';
import { text } from '@/components/master-data/master-kit';

interface SpkMspFormProps {
  mode: 'create' | 'edit';
  boms?: any[];
  selected_bom_id?: number | null;
  selected_bom?: any;
  spk_msp?: any;
}

type QtyMap = Record<number, string>;

function initialQty(sizes: any[]): QtyMap {
  const map: QtyMap = {};

  for (const size of sizes ?? []) {
    map[Number(size.size_run_id ?? size.id)] = String(size.qty ?? '');
  }

  return map;
}

/**
 * Form SPK / MSP.
 *
 * Create: pilih BOM → qty per size (size milik brand BOM, D4) → angka
 * total & kebutuhan material diambil dari `POST /admin/spk-msp/preview`
 * (D2: frontend TIDAK menghitung sendiri).
 *
 * Edit: BOM terkunci; jumlah per size diubah, server menghitung ulang dari
 * nilai snapshot tersimpan (edit BOM tidak bocor ke SPK).
 */
export default function SpkMspForm({
  mode,
  boms,
  selected_bom_id,
  selected_bom,
  spk_msp,
}: SpkMspFormProps) {
  const isEdit = mode === 'edit';
  const initialSizes = isEdit
    ? (spk_msp?.sizes ?? [])
    : (selected_bom?.size_runs ?? []).map((size: any) => ({
        size_run_id: size.id,
        qty: '',
      }));

  const { data, setData, post, put, processing, errors, transform } = useForm({
    bom_id: isEdit ? spk_msp?.bom_id : (selected_bom_id ?? ''),
    date: isEdit ? spk_msp?.date : new Date().toISOString().slice(0, 10),
    status: isEdit ? spk_msp?.status : 'draft',
    notes: isEdit ? (spk_msp?.notes ?? '') : '',
  });

  const [qtyMap, setQtyMap] = useState<QtyMap>(() => initialQty(initialSizes));
  const [preview, setPreview] = useState<any>(null);
  const [previewError, setPreviewError] = useState<string | null>(null);
  const [previewLoading, setPreviewLoading] = useState(false);
  const requestId = useRef(0);
  const sizeErrors = (errors as Record<string, string>).sizes;

  const sizeRuns: any[] = useMemo(() => {
    if (isEdit) {
      return spk_msp?.size_runs ?? [];
    }

    return selected_bom?.size_runs ?? [];
  }, [isEdit, spk_msp, selected_bom]);

  // Create: hitung preview di backend setiap qty berubah (debounce 350 ms).
  useEffect(() => {
    if (isEdit || !data.bom_id) {
      return;
    }

    const sizes = sizeRuns.map((size: any) => ({
      size_run_id: size.id,
      qty: Number(qtyMap[size.id] ?? 0),
    }));

    const current = ++requestId.current;
    const timer = setTimeout(() => {
      setPreviewLoading(true);
      axios
        .post('/admin/spk-msp/preview', {
          bom_id: data.bom_id,
          sizes,
        })
        .then((response) => {
          if (current !== requestId.current) {
            return;
          }

          setPreview(response.data);
          setPreviewError(null);
        })
        .catch(() => {
          if (current !== requestId.current) {
            return;
          }

          setPreview(null);
          setPreviewError('Gagal menghitung preview. Periksa pilihan BOM lalu coba lagi.');
        })
        .finally(() => {
          if (current === requestId.current) {
            setPreviewLoading(false);
          }
        });
    }, 350);

    return () => clearTimeout(timer);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [qtyMap, data.bom_id, isEdit]);

  const chooseBom = (bomId: string) => {
    if (!bomId) {
      router.get('/admin/spk-msp/create');

      return;
    }

    router.get('/admin/spk-msp/create', { bom_id: bomId }, { preserveScroll: false });
  };

  const setQty = (sizeId: number, value: string) => {
    setQtyMap((current) => ({ ...current, [sizeId]: value }));
  };

  const totalSizeRun = isEdit ? spk_msp?.total_size_run : preview?.total_size_run;

  const submit = (event: FormEvent) => {
    event.preventDefault();

    transform(() => ({
      ...data,
      sizes: sizeRuns.map((size: any) => ({
        size_run_id: size.id,
        qty: Number(qtyMap[size.id] || 0),
      })),
    }));

    if (isEdit) {
      put(`/admin/spk-msp/${spk_msp.id}`);

      return;
    }

    post('/admin/spk-msp');
  };

  const selectedBomData = isEdit
    ? {
        bom_no: spk_msp?.bom_no,
        revision: spk_msp?.bom_revision,
        brand_name: spk_msp?.brand?.name,
        fg_item_code: spk_msp?.fg_item?.item_code,
        fg_item_description: spk_msp?.fg_item?.description,
      }
    : {
        bom_no: selected_bom?.bom_no,
        revision: selected_bom?.revision,
        brand_name: selected_bom?.brand_name,
        fg_item_code: selected_bom?.fg_item_code,
        fg_item_description: selected_bom?.fg_item_description,
      };

  return (
    <>
      <Head title={isEdit ? `Ubah ${spk_msp?.spk_msp_no}` : 'Tambah SPK / MSP'} />
      <div className="mx-auto max-w-7xl px-1 py-6 sm:px-6 lg:px-8">
        <div className="rounded-lg bg-white p-6 shadow-sm">
          <div className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <h2 className="text-xl font-semibold text-gray-800">
                {isEdit ? `Ubah SPK / MSP: ${spk_msp?.spk_msp_no}` : 'Tambah SPK / MSP'}
              </h2>
              <p className="mt-1 text-sm text-gray-500">
                {isEdit
                  ? 'Nilai dihitung ulang server dari snapshot BOM saat disimpan.'
                  : 'Pilih BOM → isi qty per size → total & kebutuhan material terisi otomatis.'}
              </p>
            </div>
            <div className="flex items-center gap-2">
              {isEdit && <DocStatusBadge status={spk_msp?.status} />}
              <Button variant="outline" asChild>
                <Link href={isEdit ? `/admin/spk-msp/${spk_msp?.id}` : '/admin/spk-msp'}>
                  Batal
                </Link>
              </Button>
            </div>
          </div>

          <form onSubmit={submit} className="space-y-6">
            <fieldset className="grid grid-cols-1 gap-4 md:grid-cols-3">
              <div className="md:col-span-2">
                <Label htmlFor="bom_id" className="mb-1 block">
                  BOM <span className="text-red-500">*</span>
                </Label>
                {isEdit ? (
                  <div id="bom_id" className="rounded-md border bg-gray-50 px-3 py-2 text-sm">
                    {text(spk_msp?.bom_no)} (Revisi {text(spk_msp?.bom_revision)}) —{' '}
                    {text(spk_msp?.fg_item?.item_code)}
                  </div>
                ) : (
                  <select
                    id="bom_id"
                    value={data.bom_id}
                    onChange={(event) => chooseBom(event.target.value)}
                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    required
                  >
                    <option value="">-- Pilih BOM --</option>
                    {(boms ?? []).map((bom: any) => (
                      <option key={bom.id} value={bom.id}>
                        {bom.bom_no} — {bom.fg_item_code} ({bom.brand_name})
                      </option>
                    ))}
                  </select>
                )}
                {errors.bom_id && <p className="mt-1 text-sm text-red-600">{errors.bom_id}</p>}
              </div>
              <div>
                <Label htmlFor="date" className="mb-1 block">
                  Tanggal <span className="text-red-500">*</span>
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
              <div>
                <Label htmlFor="status" className="mb-1 block">
                  Status <span className="text-red-500">*</span>
                </Label>
                <select
                  id="status"
                  value={data.status}
                  onChange={(event) => setData('status', event.target.value)}
                  className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                  <option value="draft">Draft</option>
                  <option value="approved">Disetujui</option>
                </select>
              </div>
              <div className="md:col-span-2">
                <Label htmlFor="notes" className="mb-1 block">
                  Catatan
                </Label>
                <Input
                  id="notes"
                  value={data.notes}
                  onChange={(event) => setData('notes', event.target.value)}
                  placeholder="Catatan dokumen (opsional)"
                />
              </div>
            </fieldset>

            {(selectedBomData.bom_no || isEdit) && (
              <div className="rounded-md bg-gray-50 p-4 text-sm">
                <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
                  <div>
                    <span className="block text-gray-500">BOM</span>
                    <span className="font-medium">
                      {text(selectedBomData.bom_no)} • Rev. {text(selectedBomData.revision)}
                    </span>
                  </div>
                  <div>
                    <span className="block text-gray-500">Brand</span>
                    <span className="font-medium">{text(selectedBomData.brand_name)}</span>
                  </div>
                  <div>
                    <span className="block text-gray-500">FG</span>
                    <span className="font-medium">
                      {text(selectedBomData.fg_item_code)} —{' '}
                      {text(selectedBomData.fg_item_description)}
                    </span>
                  </div>
                </div>
              </div>
            )}

            <div>
              <div className="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <h3 className="text-base font-semibold text-gray-800">Qty per Size</h3>
                <div className="text-sm">
                  <span className="text-gray-500">Total Size Run: </span>
                  <span
                    className="text-lg font-semibold tabular-nums text-gray-900"
                    aria-live="polite"
                    data-testid="total-size-run"
                  >
                    {totalSizeRun === undefined || totalSizeRun === null ? '—' : qty(totalSizeRun)}
                  </span>
                  {previewLoading && (
                    <span className="ml-2 text-xs text-gray-400">menghitung...</span>
                  )}
                </div>
              </div>

              {sizeRuns.length === 0 ? (
                <p className="rounded-md border border-dashed p-4 text-sm text-gray-500">
                  Pilih BOM terlebih dahulu untuk menampilkan size run brand.
                </p>
              ) : (
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                  {sizeRuns.map((size: any) => (
                    <div key={size.id}>
                      <Label
                        htmlFor={`size-${size.id}`}
                        className="mb-1 block text-sm text-gray-600"
                      >
                        {size.size_name}
                      </Label>
                      <Input
                        id={`size-${size.id}`}
                        type="number"
                        min="0"
                        step="1"
                        value={qtyMap[size.id] ?? ''}
                        placeholder="0"
                        aria-label={`Qty size ${size.size_name}`}
                        onChange={(event) => setQty(Number(size.id), event.target.value)}
                      />
                    </div>
                  ))}
                </div>
              )}
              {!isEdit && (
                <p className="mt-2 text-xs text-gray-500">
                  Ukuran mengikuti size run milik brand BOM (D4). Total Size Run dihitung backend.
                </p>
              )}
              {sizeErrors && <p className="mt-2 text-sm text-red-600">{sizeErrors}</p>}
            </div>

            {previewError && (
              <p className="rounded-md bg-red-50 p-3 text-sm text-red-700">{previewError}</p>
            )}

            {isEdit ? (
              <div>
                <h3 className="mb-3 text-base font-semibold text-gray-800">
                  Kebutuhan Material (snapshot tersimpan)
                </h3>
                <KebutuhanTable lines={spk_msp?.lines ?? []} />
                <p className="mt-2 text-xs text-gray-500">
                  Angka akan dihitung ulang server dari snapshot BOM setelah Simpan; perubahan BOM
                  setelah dokumen ini dibuat tidak memengaruhi nilainya.
                </p>
              </div>
            ) : (
              <div>
                <h3 className="mb-3 text-base font-semibold text-gray-800">Kebutuhan Material</h3>
                {!data.bom_id ? (
                  <p className="rounded-md border border-dashed p-4 text-sm text-gray-500">
                    Pilih BOM untuk menampilkan baris kebutuhan material.
                  </p>
                ) : (
                  <KebutuhanTable
                    lines={preview?.lines ?? []}
                    showBasis
                    emptyText={
                      previewLoading ? 'Menghitung...' : 'Isi qty per size untuk melihat kebutuhan.'
                    }
                  />
                )}
              </div>
            )}

            <div className="flex justify-end gap-2 border-t pt-4">
              <Button type="button" variant="outline" asChild>
                <Link href={isEdit ? `/admin/spk-msp/${spk_msp?.id}` : '/admin/spk-msp'}>
                  Batal
                </Link>
              </Button>
              <Button type="submit" disabled={processing || !data.bom_id}>
                {processing ? 'Menyimpan...' : 'Simpan SPK / MSP'}
              </Button>
            </div>
          </form>
        </div>
      </div>
    </>
  );
}
