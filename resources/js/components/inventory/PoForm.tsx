import { Head, Link, router, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PoStatusBadge, idr, money, poStatusLabel, tanggal } from '@/components/inventory/inv-kit';
import { text } from '@/components/master-data/master-kit';

interface PoLinePhoto {
  id?: number;
  url?: string;
  original_name?: string;
}

interface PoLineState {
  key: string;
  id?: number | null;
  item_id: number;
  item_code: string;
  description_snapshot: string;
  unit_id: number;
  unit_code: string;
  qty: string;
  price: string;
  spk_msp_id: number | null;
  spk_msp_no: string | null;
  spk_msp_line_id: number | null;
  existingPhotos: PoLinePhoto[];
  newFiles: File[];
}

interface PoFormProps {
  mode: 'create' | 'edit';
  suppliers?: any[];
  currencies?: any[];
  units?: any[];
  spk_msps?: any[];
  selected_spk_msp_ids?: number[];
  default_lines?: any[];
  spk_lines_by_spk?: Record<string, any[]>;
  po?: any;
}

const PHOTO_MAX_BYTES = 5 * 1024 * 1024;
const PHOTO_MIME = ['image/jpeg', 'image/png'];

let lineSeq = 0;
const nextKey = () => `line-${++lineSeq}-${Date.now()}`;

function toLine(input: any): PoLineState {
  return {
    key: nextKey(),
    id: input.id ?? null,
    item_id: Number(input.item_id),
    item_code: text(input.item_code),
    description_snapshot: text(input.description_snapshot ?? input.description),
    unit_id: Number(input.unit_id),
    unit_code: text(input.unit_code),
    qty: String(input.qty ?? ''),
    price: String(input.price ?? ''),
    spk_msp_id: input.spk_msp_id ?? null,
    spk_msp_no: input.spk_msp_no ?? null,
    spk_msp_line_id: input.spk_msp_line_id ?? null,
    existingPhotos: input.photos ?? [],
    newFiles: [],
  };
}

/** Format tanggal ISO ke tampilan Indonesia. */

/**
 * Form PO (Dokumen Control) — multi-SPK (D10), baris dari nilai MSP (D11),
 * kurs snapshot (D12), foto per baris, penomoran & nominal dari backend.
 */
export default function PoForm({
  mode,
  suppliers,
  currencies,
  spk_msps,
  selected_spk_msp_ids,
  default_lines,
  spk_lines_by_spk,
  po,
}: PoFormProps) {
  const isEdit = mode === 'edit';

  const { data, setData, post, processing, errors, transform, clearErrors } = useForm({
    date: po?.date ?? new Date().toISOString().slice(0, 10),
    supplier_id: po?.supplier_id ? String(po.supplier_id) : '',
    currency_id: po?.currency_id ? String(po.currency_id) : '',
    payment_term: po?.payment_term ?? '',
    delivery_date: po?.delivery_date ?? '',
    tax_pct: po?.tax_pct !== undefined && po?.tax_pct !== null ? String(po.tax_pct) : '0',
    notes: po?.notes ?? '',
    _method: isEdit ? 'put' : undefined,
  });

  const [spkIds, setSpkIds] = useState<number[]>(() => {
    if (isEdit) {
      const fromLines = (po?.lines ?? [])
        .map((line: any) => line.spk_msp_id)
        .filter((id: any) => id !== null && id !== undefined);

      return Array.from(new Set<number>(fromLines as number[]));
    }

    return (selected_spk_msp_ids ?? []).map(Number);
  });

  const [lines, setLines] = useState<PoLineState[]>(() => {
    if (isEdit) {
      return (po?.lines ?? []).map((line: any) => toLine(line));
    }

    return (default_lines ?? []).map((line: any) => toLine(line));
  });

  const [photoError, setPhotoError] = useState<string | null>(null);
  const fileInputs = useRef<Record<string, HTMLInputElement | null>>({});

  // Bersihkan object URL preview saat baris/berkas berubah.
  const [previews, setPreviews] = useState<Record<string, string>>({});

  useEffect(() => {
    const next: Record<string, string> = {};

    lines.forEach((line) => {
      line.newFiles.forEach((file, index) => {
        next[`${line.key}:${file.name}:${index}:${file.size}`] = URL.createObjectURL(file);
      });
    });

    setPreviews(next);

    return () => {
      Object.values(next).forEach((url) => URL.revokeObjectURL(url));
    };
  }, [lines]);

  const currency = useMemo(
    () => (currencies ?? []).find((row: any) => String(row.id) === String(data.currency_id)),
    [currencies, data.currency_id],
  );

  const supplier = useMemo(
    () => (suppliers ?? []).find((row: any) => String(row.id) === String(data.supplier_id)),
    [suppliers, data.supplier_id],
  );

  const subtotal = useMemo(
    () =>
      lines.reduce((total, line) => {
        const qtyValue = Number(line.qty || 0);
        const priceValue = Number(line.price || 0);

        return total + qtyValue * priceValue;
      }, 0),
    [lines],
  );

  const taxPct = Number(data.tax_pct || 0);
  const taxAmount = (subtotal * taxPct) / 100;
  const total = subtotal + taxAmount;
  const exchangeRate = Number(currency?.exchange_rate ?? 0);
  const totalIdr = total * exchangeRate;

  const toggleSpk = (spkId: number, checked: boolean) => {
    clearErrors();

    if (checked) {
      const source: any[] = spk_lines_by_spk?.[String(spkId)] ?? [];
      const added = source.map((line) => toLine(line));

      setSpkIds((current) => [...current, spkId]);
      setLines((current) => [...current, ...added]);

      return;
    }

    setSpkIds((current) => current.filter((id) => id !== spkId));
    setLines((current) =>
      current.filter((line) => {
        // Baris manual (tanpa asal SPK) tetap dipertahankan.
        if (line.spk_msp_id === null || line.spk_msp_id === undefined) {
          return true;
        }

        return line.spk_msp_id !== spkId;
      }),
    );
  };

  const updateLine = (key: string, patch: Partial<PoLineState>) => {
    setLines((current) => current.map((line) => (line.key === key ? { ...line, ...patch } : line)));
  };

  const removeLine = (key: string) => {
    setLines((current) => current.filter((line) => line.key !== key));
  };

  const attachFiles = (key: string, files: FileList | null) => {
    if (!files || files.length === 0) {
      return;
    }

    const accepted: File[] = [];

    for (const file of Array.from(files)) {
      if (!PHOTO_MIME.includes(file.type)) {
        setPhotoError('Foto harus berformat JPG atau PNG.');
        continue;
      }

      if (file.size > PHOTO_MAX_BYTES) {
        setPhotoError(`Ukuran foto ${file.name} melebihi 5 MB.`);
        continue;
      }

      accepted.push(file);
    }

    if (accepted.length === 0) {
      return;
    }

    setPhotoError(null);
    setLines((current) =>
      current.map((line) =>
        line.key === key ? { ...line, newFiles: [...line.newFiles, ...accepted] } : line,
      ),
    );
  };

  const removeNewFile = (key: string, index: number) => {
    setLines((current) =>
      current.map((line) =>
        line.key === key
          ? { ...line, newFiles: line.newFiles.filter((_, fileIndex) => fileIndex !== index) }
          : line,
      ),
    );
  };

  const deleteExistingPhoto = (photoId: number) => {
    if (!po?.id) {
      return;
    }

    router.delete(`/admin/po/${po.id}/photos/${photoId}`, { preserveScroll: true });
  };

  const submit = (event: FormEvent) => {
    event.preventDefault();

    if (lines.length === 0) {
      setPhotoError(null);
      clearErrors();

      return;
    }

    transform(() => {
      const payload: Record<string, any> = {
        date: data.date,
        supplier_id: data.supplier_id,
        currency_id: data.currency_id,
        payment_term: data.payment_term || null,
        delivery_date: data.delivery_date || null,
        tax_pct: data.tax_pct === '' ? 0 : Number(data.tax_pct),
        notes: data.notes || null,
        lines: lines.map((line) => ({
          id: line.id ?? undefined,
          item_id: line.item_id,
          unit_id: line.unit_id,
          qty: Number(line.qty || 0),
          price: Number(line.price || 0),
          spk_msp_id: line.spk_msp_id ?? undefined,
          spk_msp_line_id: line.spk_msp_line_id ?? undefined,
        })),
        photos: lines.reduce<Record<number, File[]>>((carry, line, index) => {
          if (line.newFiles.length > 0) {
            carry[index] = line.newFiles;
          }

          return carry;
        }, {}),
      };

      if (isEdit) {
        // Multipart tidak diparse PHP pada PUT → kirim POST + _method (spoofing Laravel).
        payload._method = 'put';
      }

      return payload;
    });

    const options = {
      forceFormData: true,
      preserveScroll: true,
      onError: () => setPhotoError(null),
    };

    if (isEdit) {
      post(`/admin/po/${po.id}`, options);

      return;
    }

    post('/admin/po', options);
  };

  const lineErrors = (errors as Record<string, any>).lines;
  const totalLines = lines.length;

  return (
    <>
      <Head title={isEdit ? `Ubah ${po?.po_no ?? 'PO'}` : 'Tambah PO'} />
      <div className="mx-auto max-w-7xl px-1 py-6 sm:px-6 lg:px-8">
        <div className="rounded-lg bg-white p-6 shadow-sm">
          <div className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <h2 className="text-xl font-semibold text-gray-800">
                {isEdit ? `Ubah PO: ${po?.po_no}` : 'Tambah Purchase Order (PO)'}
              </h2>
              <p className="mt-1 text-sm text-gray-500">
                Pilih satu/beberapa SPK → baris terisi dari nilai MSP → isi qty &amp; harga →
                lampirkan foto per baris. Subtotal, PPN, total, dan total IDR dihitung server.
              </p>
            </div>
            <div className="flex items-center gap-2">
              {isEdit && <PoStatusBadge status={po?.status} />}
              <Button variant="outline" asChild>
                <Link href={isEdit ? `/admin/po/${po?.id}` : '/admin/po'}>Batal</Link>
              </Button>
            </div>
          </div>

          <form onSubmit={submit} className="space-y-6">
            <fieldset className="grid grid-cols-1 gap-4 md:grid-cols-3">
              <div>
                <Label htmlFor="date" className="mb-1 block">
                  Tanggal PO <span className="text-red-500">*</span>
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
                <Label htmlFor="supplier_id" className="mb-1 block">
                  Supplier <span className="text-red-500">*</span>
                </Label>
                <select
                  id="supplier_id"
                  value={data.supplier_id}
                  onChange={(event) => {
                    const value = event.target.value;
                    const picked = (suppliers ?? []).find((row: any) => String(row.id) === value);

                    setData('supplier_id', value);

                    if (picked?.payment_term) {
                      setData('payment_term', String(picked.payment_term));
                    }
                  }}
                  className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                  required
                >
                  <option value="">-- Pilih Supplier --</option>
                  {(suppliers ?? []).map((row: any) => (
                    <option key={row.id} value={row.id}>
                      {row.supplier_code} — {row.supplier_name}
                    </option>
                  ))}
                </select>
                {errors.supplier_id && (
                  <p className="mt-1 text-sm text-red-600">{errors.supplier_id}</p>
                )}
              </div>

              <div>
                <Label htmlFor="currency_id" className="mb-1 block">
                  Mata Uang <span className="text-red-500">*</span>
                </Label>
                <select
                  id="currency_id"
                  value={data.currency_id}
                  onChange={(event) => setData('currency_id', event.target.value)}
                  className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                  required
                >
                  <option value="">-- Pilih Mata Uang --</option>
                  {(currencies ?? []).map((row: any) => (
                    <option key={row.id} value={row.id}>
                      {row.code} — {row.name}
                      {row.is_base ? ' (dasar)' : ''}
                    </option>
                  ))}
                </select>
                {errors.currency_id && (
                  <p className="mt-1 text-sm text-red-600">{errors.currency_id}</p>
                )}
              </div>

              <div>
                <Label htmlFor="kurs" className="mb-1 block">
                  Kurs Snapshot
                </Label>
                <Input
                  id="kurs"
                  value={
                    currency
                      ? `1 ${currency.code} = ${money(currency.exchange_rate, 'IDR')}`
                      : 'Pilih mata uang'
                  }
                  readOnly
                  disabled
                  className="bg-gray-50"
                />
                <p className="mt-1 text-xs text-gray-500">
                  Kurs final dibaca server dari histori kurs pada tanggal PO (D12).
                </p>
              </div>

              <div>
                <Label htmlFor="payment_term" className="mb-1 block">
                  Termin Pembayaran
                </Label>
                <Input
                  id="payment_term"
                  value={data.payment_term}
                  onChange={(event) => setData('payment_term', event.target.value)}
                  placeholder="mis. NET 30"
                />
                {errors.payment_term && (
                  <p className="mt-1 text-sm text-red-600">{errors.payment_term}</p>
                )}
              </div>

              <div>
                <Label htmlFor="delivery_date" className="mb-1 block">
                  Tanggal Kirim
                </Label>
                <Input
                  id="delivery_date"
                  type="date"
                  value={data.delivery_date}
                  onChange={(event) => setData('delivery_date', event.target.value)}
                />
                {errors.delivery_date && (
                  <p className="mt-1 text-sm text-red-600">{errors.delivery_date}</p>
                )}
              </div>

              <div>
                <Label htmlFor="tax_pct" className="mb-1 block">
                  PPN (%)
                </Label>
                <Input
                  id="tax_pct"
                  type="number"
                  min="0"
                  max="100"
                  step="0.01"
                  value={data.tax_pct}
                  onChange={(event) => setData('tax_pct', event.target.value)}
                />
                {errors.tax_pct && <p className="mt-1 text-sm text-red-600">{errors.tax_pct}</p>}
              </div>

              <div className="md:col-span-2">
                <Label htmlFor="notes" className="mb-1 block">
                  Catatan
                </Label>
                <Input
                  id="notes"
                  value={data.notes}
                  onChange={(event) => setData('notes', event.target.value)}
                  placeholder="Catatan PO (opsional)"
                />
                {errors.notes && <p className="mt-1 text-sm text-red-600">{errors.notes}</p>}
              </div>
            </fieldset>

            <div>
              <h3 className="mb-1 text-base font-semibold text-gray-800">Pilih SPK / MSP</h3>
              <p className="mb-3 text-xs text-gray-500">
                Baris PO diambil dari <strong>nilai MSP</strong> (kebutuhan material MSP), bukan
                nilai SPK (D11). Satu PO boleh memuat beberapa SPK.
              </p>

              {(spk_msps ?? []).length === 0 ? (
                <p className="rounded-md border border-dashed p-4 text-sm text-gray-500">
                  Belum ada SPK / MSP. Buat SPK / MSP terlebih dahulu di menu Dokumen Control.
                </p>
              ) : (
                <div className="max-h-64 overflow-y-auto rounded-md border">
                  <table className="w-full border-collapse text-left">
                    <thead className="sticky top-0 bg-gray-50">
                      <tr className="border-b">
                        <th className="w-10 p-2 text-sm font-semibold text-gray-700">Pilih</th>
                        <th className="p-2 text-sm font-semibold text-gray-700">No. SPK / MSP</th>
                        <th className="p-2 text-sm font-semibold text-gray-700">Tanggal</th>
                        <th className="p-2 text-sm font-semibold text-gray-700">Brand</th>
                        <th className="p-2 text-sm font-semibold text-gray-700">FG</th>
                        <th className="p-2 text-sm font-semibold text-gray-700">Status</th>
                        <th className="p-2 text-sm font-semibold text-gray-700">Baris</th>
                      </tr>
                    </thead>
                    <tbody>
                      {(spk_msps ?? []).map((spk: any) => {
                        const checked = spkIds.includes(Number(spk.id));

                        return (
                          <tr key={spk.id} className="border-b hover:bg-gray-50">
                            <td className="p-2">
                              <input
                                type="checkbox"
                                aria-label={`Pilih ${spk.spk_msp_no}`}
                                checked={checked}
                                onChange={(event) =>
                                  toggleSpk(Number(spk.id), event.target.checked)
                                }
                                className="size-4"
                              />
                            </td>
                            <td className="p-2 text-sm font-medium">{spk.spk_msp_no}</td>
                            <td className="p-2 text-sm">{tanggal(spk.date)}</td>
                            <td className="p-2 text-sm">{text(spk.brand_name)}</td>
                            <td className="p-2 text-sm">
                              <span className="font-medium">{text(spk.fg_item_code)}</span>
                              <span className="block text-xs text-gray-500">
                                {text(spk.fg_item_description)}
                              </span>
                            </td>
                            <td className="p-2 text-sm">
                              <Badge variant="outline">{text(spk.status)}</Badge>
                            </td>
                            <td className="p-2 text-sm tabular-nums">{text(spk.lines_count)}</td>
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                </div>
              )}

              <p className="mt-2 text-xs text-gray-500">
                SPK terpilih: <strong>{spkIds.length}</strong>
              </p>
            </div>

            <div>
              <div className="mb-3 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                <h3 className="text-base font-semibold text-gray-800">
                  Baris Material &amp; Foto
                  <span className="ml-2 text-xs font-normal text-gray-500">
                    {totalLines} baris
                  </span>
                </h3>
                <span className="text-xs text-gray-500">
                  Qty &amp; harga bisa diubah; subtotal per baris dihitung server.
                </span>
              </div>

              {lines.length === 0 ? (
                <p className="rounded-md border border-dashed p-4 text-sm text-gray-500">
                  Pilih minimal satu SPK / MSP untuk mengisi baris PO.
                </p>
              ) : (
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
                        <th className="p-2 text-sm font-semibold text-gray-700">SPK Asal</th>
                        <th className="p-2 text-sm font-semibold text-gray-700">Foto</th>
                        <th className="p-2 text-sm font-semibold text-gray-700">Aksi</th>
                      </tr>
                    </thead>
                    <tbody>
                      {lines.map((line, index) => {
                        const lineSubtotal =
                          Number(line.qty || 0) * Number(line.price || 0);

                        return (
                          <tr key={line.key} className="border-b align-top">
                            <td className="p-2 text-sm">
                              <span className="font-medium">{line.item_code}</span>
                            </td>
                            <td className="max-w-[16rem] p-2 text-sm text-gray-600">
                              {line.description_snapshot}
                            </td>
                            <td className="p-2 text-sm">{line.unit_code}</td>
                            <td className="p-2">
                              <Input
                                type="number"
                                min="0"
                                step="0.001"
                                aria-label={`Qty baris ${index + 1}`}
                                value={line.qty}
                                onChange={(event) =>
                                  updateLine(line.key, { qty: event.target.value })
                                }
                                className="w-28"
                              />
                            </td>
                            <td className="p-2">
                              <Input
                                type="number"
                                min="0"
                                step="0.01"
                                aria-label={`Harga baris ${index + 1}`}
                                value={line.price}
                                onChange={(event) =>
                                  updateLine(line.key, { price: event.target.value })
                                }
                                className="w-32"
                              />
                            </td>
                            <td className="p-2 text-sm font-medium tabular-nums">
                              {money(lineSubtotal, currency?.code)}
                            </td>
                            <td className="p-2 text-sm">
                              {line.spk_msp_no ? (
                                <Badge variant="outline">{line.spk_msp_no}</Badge>
                              ) : (
                                <span className="text-gray-400">-</span>
                              )}
                            </td>
                            <td className="p-2">
                              <div className="flex flex-col gap-2">
                                {line.existingPhotos.length > 0 && (
                                  <div className="flex flex-wrap gap-2">
                                    {line.existingPhotos.map((photo) => (
                                      <span key={photo.id} className="relative inline-block">
                                        <img
                                          src={photo.url}
                                          alt={photo.original_name ?? 'Foto baris'}
                                          className="size-14 rounded border object-cover"
                                        />
                                        <button
                                          type="button"
                                          onClick={() =>
                                            photo.id !== undefined &&
                                            deleteExistingPhoto(photo.id)
                                          }
                                          title="Hapus foto"
                                          className="absolute -top-1 -right-1 flex size-5 items-center justify-center rounded-full bg-red-600 text-xs text-white"
                                        >
                                          ×
                                        </button>
                                      </span>
                                    ))}
                                  </div>
                                )}

                                {line.newFiles.length > 0 && (
                                  <div className="flex flex-wrap gap-2">
                                    {line.newFiles.map((file, fileIndex) => {
                                      const previewUrl =
                                        previews[`${line.key}:${file.name}:${fileIndex}:${file.size}`];

                                      return (
                                        <span
                                          key={`${file.name}-${fileIndex}`}
                                          className="relative inline-block"
                                        >
                                          {previewUrl && (
                                            <img
                                              src={previewUrl}
                                              alt={file.name}
                                              className="size-14 rounded border object-cover"
                                            />
                                          )}
                                          <button
                                            type="button"
                                            onClick={() => removeNewFile(line.key, fileIndex)}
                                            title="Batalkan berkas"
                                            className="absolute -top-1 -right-1 flex size-5 items-center justify-center rounded-full bg-gray-700 text-xs text-white"
                                          >
                                            ×
                                          </button>
                                        </span>
                                      );
                                    })}
                                  </div>
                                )}

                                <input
                                  ref={(element) => {
                                    fileInputs.current[line.key] = element;
                                  }}
                                  type="file"
                                  accept="image/jpeg,image/png"
                                  multiple
                                  aria-label={`Foto baris ${index + 1}`}
                                  onChange={(event) => {
                                    attachFiles(line.key, event.target.files);
                                    event.target.value = '';
                                  }}
                                  className="w-44 text-xs"
                                />
                                <span className="text-[11px] text-gray-400">
                                  JPG/PNG, maks 5 MB per foto (bisa lebih dari satu)
                                </span>
                              </div>
                            </td>
                            <td className="p-2">
                              <button
                                type="button"
                                onClick={() => removeLine(line.key)}
                                className="text-sm font-medium text-red-600 hover:underline"
                              >
                                Hapus
                              </button>
                            </td>
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                </div>
              )}

              {photoError && (
                <p className="mt-2 rounded-md bg-red-50 p-2 text-sm text-red-700">{photoError}</p>
              )}
              {lineErrors && typeof lineErrors === 'string' && (
                <p className="mt-2 rounded-md bg-red-50 p-2 text-sm text-red-700">{lineErrors}</p>
              )}
              {lineErrors && typeof lineErrors === 'object' && !Array.isArray(lineErrors) && (
                <ul className="mt-2 space-y-1">
                  {Object.entries(lineErrors as Record<string, string>).map(([key, message]) => (
                    <li key={key} className="text-sm text-red-600">
                      {key}: {message}
                    </li>
                  ))}
                </ul>
              )}
              {(errors as Record<string, any>).photos && (
                <p className="mt-2 text-sm text-red-600">
                  {(errors as Record<string, any>).photos as string}
                </p>
              )}
            </div>

            <div className="rounded-md bg-gray-50 p-4">
              <h3 className="mb-3 text-sm font-semibold text-gray-700">
                Ringkasan (pratinjau — angka final dihitung server)
              </h3>
              <div className="grid grid-cols-2 gap-3 text-sm md:grid-cols-4">
                <div>
                  <span className="block text-gray-500">Subtotal</span>
                  <span className="font-medium tabular-nums">
                    {money(subtotal, currency?.code)}
                  </span>
                </div>
                <div>
                  <span className="block text-gray-500">PPN ({taxPct}%)</span>
                  <span className="font-medium tabular-nums">
                    {money(taxAmount, currency?.code)}
                  </span>
                </div>
                <div>
                  <span className="block text-gray-500">Total</span>
                  <span className="font-semibold tabular-nums">
                    {money(total, currency?.code)}
                  </span>
                </div>
                <div>
                  <span className="block text-gray-500">Total IDR</span>
                  <span className="font-semibold tabular-nums text-gray-900">
                    {currency ? idr(totalIdr) : '-'}
                  </span>
                </div>
              </div>
              {supplier && (
                <p className="mt-2 text-xs text-gray-500">
                  Supplier: {supplier.supplier_code} — {supplier.supplier_name}
                </p>
              )}
            </div>

            <div className="flex flex-wrap justify-end gap-2 border-t pt-4">
              <Button type="button" variant="outline" asChild>
                <Link href={isEdit ? `/admin/po/${po?.id}` : '/admin/po'}>Batal</Link>
              </Button>
              <Button type="submit" disabled={processing || lines.length === 0}>
                {processing ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan' : 'Simpan PO'}
              </Button>
            </div>
          </form>

          {isEdit && (
            <p className="mt-3 text-xs text-gray-500">
              Status saat ini: {poStatusLabel(po?.status)}. PO hanya dapat diubah saat Draft atau
              Ditolak.
            </p>
          )}
        </div>
      </div>
    </>
  );
}
