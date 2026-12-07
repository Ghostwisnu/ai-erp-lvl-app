import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { DocStatusBadge } from '@/components/document-control/doc-kit';

export interface BomLineInput {
  item_id: string | number | '';
  qty_spk: string;
  qty_msp: string;
  lost_pct: string;
  bsj_hfg: string;
  department_id: string | number | '';
  note: string;
  line_type: 'normal' | 'sizerun_khusus';
  size_range_ids: number[];
}

interface BomFormProps {
  bom?: any;
  brands: any[];
  fg_items: any[];
  material_items: any[];
  departments: any[];
}

const inputClass =
  'w-full min-w-28 rounded-md border border-input bg-transparent px-2 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

function emptyLine(): BomLineInput {
  return {
    item_id: '',
    qty_spk: '1',
    qty_msp: '1',
    lost_pct: '0',
    bsj_hfg: '',
    department_id: '',
    note: '',
    line_type: 'normal',
    size_range_ids: [],
  };
}

function linesFromBom(bom: any): BomLineInput[] {
  if (!bom?.lines?.length) {
    return [emptyLine()];
  }

  return bom.lines.map((line: any) => ({
    item_id: line.item_id,
    qty_spk: line.qty_spk ?? '0',
    qty_msp: line.qty_msp ?? '0',
    lost_pct: line.lost_pct ?? '0',
    bsj_hfg: line.bsj_hfg ?? '',
    department_id: line.department_id ?? '',
    note: line.note ?? '',
    line_type: line.line_type ?? 'normal',
    size_range_ids: (line.size_range_ids ?? []).map(Number),
  }));
}

/**
 * Form BOM (Create + Edit).
 *
 * Alur: pilih Brand → pilih FG → "Tambah Material" → inline edit di tabel →
 * Simpan. Semua baris editable inline: item, qty_spk/qty_msp, lost%, BSJ/HFG,
 * departemen, note, tipe sizerun + multi-select range size (D4: hanya size run
 * milik brand BOM).
 */
export default function BomForm({
  bom,
  brands,
  fg_items,
  material_items,
  departments,
}: BomFormProps) {
  const isEdit = Boolean(bom?.id);
  const { data, setData, post, put, processing, errors, transform } = useForm({
    date: bom?.date ?? new Date().toISOString().slice(0, 10),
    brand_id: bom?.brand_id ?? ('' as string | number),
    fg_item_id: bom?.fg_item_id ?? ('' as string | number),
    revision: bom?.revision ?? 'R1',
    status: bom?.status ?? 'draft',
    notes: bom?.notes ?? '',
    lines: linesFromBom(bom),
  });

  const [localError, setLocalError] = useState<string | null>(null);

  const selectedBrand = useMemo(
    () => brands.find((brand) => String(brand.id) === String(data.brand_id)),
    [brands, data.brand_id]
  );

  const sizeRuns: any[] = selectedBrand?.size_runs ?? [];

  // D4: saat brand berganti, buang range size yang bukan milik brand baru.
  useEffect(() => {
    if (!sizeRuns.length) {
      return;
    }

    const valid = new Set(sizeRuns.map((size: any) => Number(size.id)));
    setData(
      'lines',
      data.lines.map((line) => {
        if (line.line_type !== 'sizerun_khusus') {
          return line;
        }

        const kept = line.size_range_ids.filter((id) => valid.has(id));

        return kept.length === line.size_range_ids.length
          ? line
          : { ...line, size_range_ids: kept };
      })
    );
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [data.brand_id]);

  const updateLine = (index: number, patch: Partial<BomLineInput>) => {
    setData(
      'lines',
      data.lines.map((line, i) => (i === index ? { ...line, ...patch } : line))
    );
  };

  const addLine = () => {
    setLocalError(null);
    setData('lines', [...data.lines, emptyLine()]);
  };

  const removeLine = (index: number) => {
    setLocalError(null);

    if (data.lines.length <= 1) {
      setLocalError('BOM wajib memiliki minimal satu baris material.');

      return;
    }

    setData(
      'lines',
      data.lines.filter((_, i) => i !== index)
    );
  };

  const toggleSize = (index: number, sizeId: number) => {
    const line = data.lines[index];
    const exists = line.size_range_ids.includes(sizeId);

    updateLine(index, {
      size_range_ids: exists
        ? line.size_range_ids.filter((id) => id !== sizeId)
        : [...line.size_range_ids, sizeId],
    });
  };

  const validate = (): boolean => {
    if (!data.brand_id) {
      setLocalError('Pilih brand terlebih dahulu.');

      return false;
    }

    if (!data.fg_item_id) {
      setLocalError('Pilih FG terlebih dahulu.');

      return false;
    }

    if (data.lines.length < 1) {
      setLocalError('BOM wajib memiliki minimal satu baris material.');

      return false;
    }

    for (const [index, line] of data.lines.entries()) {
      if (!line.item_id) {
        setLocalError(`Baris ${index + 1}: pilih item material.`);

        return false;
      }

      for (const field of ['qty_spk', 'qty_msp'] as const) {
        const value = Number(line[field]);

        if (line[field] === '' || Number.isNaN(value) || value < 0) {
          setLocalError(
            `Baris ${index + 1}: ${field === 'qty_spk' ? 'qty SPK' : 'qty MSP'} harus berupa angka ≥ 0.`
          );

          return false;
        }
      }

      const lost = Number(line.lost_pct || 0);

      if (Number.isNaN(lost) || lost < 0 || lost > 100) {
        setLocalError(`Baris ${index + 1}: lost (%) harus 0–100.`);

        return false;
      }

      if (line.line_type === 'sizerun_khusus' && line.size_range_ids.length === 0) {
        setLocalError(`Baris ${index + 1}: pilih minimal satu ukuran untuk sizerun khusus.`);

        return false;
      }
    }

    setLocalError(null);

    return true;
  };

  const submit = (event: FormEvent) => {
    event.preventDefault();

    if (!validate()) {
      return;
    }

    transform(() => ({
      ...data,
      lines: data.lines.map((line) => ({
        item_id: line.item_id,
        qty_spk: Number(line.qty_spk),
        qty_msp: Number(line.qty_msp),
        lost_pct: Number(line.lost_pct || 0),
        bsj_hfg: line.bsj_hfg === '' ? null : Number(line.bsj_hfg),
        department_id: line.department_id === '' ? null : line.department_id,
        note: line.note === '' ? null : line.note,
        line_type: line.line_type,
        size_range_ids: line.line_type === 'sizerun_khusus' ? line.size_range_ids : [],
      })),
    }));

    if (isEdit) {
      put(`/admin/bom/${bom.id}`);

      return;
    }

    post('/admin/bom');
  };

  const lineError = (index: number, field: string): string | undefined =>
    (errors as Record<string, string>)[`lines.${index}.${field}`];

  const lineErrors = (index: number): string[] =>
    Object.entries(errors as Record<string, string>)
      .filter(([key]) => key.startsWith(`lines.${index}.`))
      .map(([, message]) => message);

  return (
    <>
      <Head title={isEdit ? `Ubah BOM ${bom.bom_no}` : 'Tambah BOM'} />
      <div className="mx-auto max-w-7xl px-1 py-6 sm:px-6 lg:px-8">
        <div className="rounded-lg bg-white p-6 shadow-sm">
          <div className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <h2 className="text-xl font-semibold text-gray-800">
                {isEdit ? `Ubah BOM: ${bom.bom_no}` : 'Tambah BOM Baru'}
              </h2>
              <p className="mt-1 text-sm text-gray-500">
                Brand → FG → Tambah Material → edit nilai di tabel → Simpan.
              </p>
            </div>
            <div className="flex items-center gap-2">
              {isEdit && <DocStatusBadge status={data.status} />}
              <Button variant="outline" asChild>
                <Link href={isEdit ? `/admin/bom/${bom.id}` : '/admin/bom'}>Batal</Link>
              </Button>
            </div>
          </div>

          <form onSubmit={submit} className="space-y-6">
            <fieldset className="grid grid-cols-1 gap-4 md:grid-cols-3">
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
                <Label htmlFor="brand_id" className="mb-1 block">
                  Brand <span className="text-red-500">*</span>
                </Label>
                <select
                  id="brand_id"
                  value={data.brand_id}
                  onChange={(event) => setData('brand_id', event.target.value)}
                  className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                  required
                >
                  <option value="">-- Pilih Brand --</option>
                  {brands.map((brand) => (
                    <option key={brand.id} value={brand.id}>
                      {brand.code} — {brand.name}
                    </option>
                  ))}
                </select>
                {errors.brand_id && <p className="mt-1 text-sm text-red-600">{errors.brand_id}</p>}
              </div>
              <div>
                <Label htmlFor="fg_item_id" className="mb-1 block">
                  FG (Barang Jadi) <span className="text-red-500">*</span>
                </Label>
                <select
                  id="fg_item_id"
                  value={data.fg_item_id}
                  onChange={(event) => setData('fg_item_id', event.target.value)}
                  className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                  required
                >
                  <option value="">-- Pilih FG --</option>
                  {fg_items.map((item) => (
                    <option key={item.id} value={item.id}>
                      {item.item_code} — {item.description}
                    </option>
                  ))}
                </select>
                {errors.fg_item_id && (
                  <p className="mt-1 text-sm text-red-600">{errors.fg_item_id}</p>
                )}
              </div>
              <div>
                <Label htmlFor="revision" className="mb-1 block">
                  Revisi
                </Label>
                <Input
                  id="revision"
                  value={data.revision}
                  onChange={(event) => setData('revision', event.target.value)}
                  maxLength={20}
                  placeholder="Contoh: R1"
                />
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
                  <option value="active">Aktif</option>
                  <option value="obsolete">Obsolete</option>
                </select>
              </div>
              <div className="md:col-span-3">
                <Label htmlFor="notes" className="mb-1 block">
                  Catatan
                </Label>
                <textarea
                  id="notes"
                  value={data.notes}
                  onChange={(event) => setData('notes', event.target.value)}
                  rows={2}
                  className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                  placeholder="Catatan dokumen (opsional)"
                />
              </div>
            </fieldset>

            <div className="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
              <span className="font-medium">Size run brand:</span>{' '}
              {sizeRuns.length > 0 ? (
                sizeRuns.map((size: any) => (
                  <span
                    key={size.id}
                    className="mr-1 inline-block rounded bg-white px-2 py-0.5 text-xs"
                    title={`id ${size.id}`}
                  >
                    {size.size_name}
                  </span>
                ))
              ) : (
                <span>pilih brand terlebih dahulu</span>
              )}
              <span className="mt-1 block text-xs text-amber-700">
                Range sizerun khusus hanya boleh memilih size run milik brand ini (D4).
              </span>
            </div>

            <div>
              <div className="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <h3 className="text-base font-semibold text-gray-800">
                  Baris Material ({data.lines.length})
                </h3>
                <Button type="button" variant="outline" onClick={addLine}>
                  + Tambah Material
                </Button>
              </div>

              <div className="overflow-x-auto rounded-md border">
                <table className="w-full min-w-[1180px] border-collapse text-left">
                  <thead>
                    <tr className="border-b bg-gray-50">
                      <th className="p-2 text-sm font-semibold text-gray-700">Item Material *</th>
                      <th className="p-2 text-sm font-semibold text-gray-700">Qty SPK *</th>
                      <th className="p-2 text-sm font-semibold text-gray-700">Qty MSP *</th>
                      <th className="p-2 text-sm font-semibold text-gray-700">Lost (%)</th>
                      <th className="p-2 text-sm font-semibold text-gray-700">BSJ/HFG</th>
                      <th className="p-2 text-sm font-semibold text-gray-700">Departement</th>
                      <th className="p-2 text-sm font-semibold text-gray-700">Note</th>
                      <th className="p-2 text-sm font-semibold text-gray-700">Tipe Sizerun</th>
                      <th className="p-2 text-sm font-semibold text-gray-700">Range Size</th>
                      <th className="p-2 text-sm font-semibold text-gray-700">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    {data.lines.map((line, index) => (
                      <tr
                        key={index}
                        className="border-b align-top hover:bg-gray-50"
                        data-testid={`bom-line-${index}`}
                        data-line-type={line.line_type}
                        data-size-ids={line.size_range_ids.join(',')}
                        data-item-id={line.item_id}
                        data-qty-spk={line.qty_spk}
                        data-qty-msp={line.qty_msp}
                      >
                        <td className="p-2">
                          <select
                            aria-label={`Baris ${index + 1}: item material`}
                            value={line.item_id}
                            onChange={(event) =>
                              updateLine(index, {
                                item_id: event.target.value,
                              })
                            }
                            className={`${inputClass} min-w-56`}
                            required
                          >
                            <option value="">-- Pilih Item --</option>
                            {material_items.map((item) => (
                              <option key={item.id} value={item.id}>
                                {item.item_code} — {item.description} [{item.category_code}]
                              </option>
                            ))}
                          </select>
                        </td>
                        <td className="p-2">
                          <input
                            type="number"
                            aria-label={`Baris ${index + 1}: qty SPK`}
                            value={line.qty_spk}
                            min="0"
                            step="0.001"
                            onChange={(event) =>
                              updateLine(index, {
                                qty_spk: event.target.value,
                              })
                            }
                            className={inputClass}
                            required
                          />
                          {lineError(index, 'qty_spk') && (
                            <p className="mt-1 text-xs text-red-600">
                              {lineError(index, 'qty_spk')}
                            </p>
                          )}
                        </td>
                        <td className="p-2">
                          <input
                            type="number"
                            aria-label={`Baris ${index + 1}: qty MSP`}
                            value={line.qty_msp}
                            min="0"
                            step="0.001"
                            onChange={(event) =>
                              updateLine(index, {
                                qty_msp: event.target.value,
                              })
                            }
                            className={inputClass}
                            required
                          />
                          {lineError(index, 'qty_msp') && (
                            <p className="mt-1 text-xs text-red-600">
                              {lineError(index, 'qty_msp')}
                            </p>
                          )}
                        </td>
                        <td className="p-2">
                          <input
                            type="number"
                            aria-label={`Baris ${index + 1}: lost persen`}
                            value={line.lost_pct}
                            min="0"
                            max="100"
                            step="0.01"
                            onChange={(event) =>
                              updateLine(index, {
                                lost_pct: event.target.value,
                              })
                            }
                            className={inputClass}
                          />
                        </td>
                        <td className="p-2">
                          <input
                            type="number"
                            aria-label={`Baris ${index + 1}: BSJ/HFG`}
                            value={line.bsj_hfg}
                            step="0.001"
                            onChange={(event) =>
                              updateLine(index, {
                                bsj_hfg: event.target.value,
                              })
                            }
                            className={inputClass}
                            title="BSJ/HFG tampil apa adanya, tidak masuk rumus"
                          />
                        </td>
                        <td className="p-2">
                          <select
                            aria-label={`Baris ${index + 1}: departement`}
                            value={line.department_id}
                            onChange={(event) =>
                              updateLine(index, {
                                department_id: event.target.value,
                              })
                            }
                            className={inputClass}
                          >
                            <option value="">--</option>
                            {departments.map((department) => (
                              <option key={department.id} value={department.id}>
                                {department.name}
                              </option>
                            ))}
                          </select>
                        </td>
                        <td className="p-2">
                          <input
                            type="text"
                            aria-label={`Baris ${index + 1}: note`}
                            value={line.note}
                            onChange={(event) =>
                              updateLine(index, {
                                note: event.target.value,
                              })
                            }
                            className={inputClass}
                          />
                        </td>
                        <td className="p-2">
                          <select
                            aria-label={`Baris ${index + 1}: tipe sizerun`}
                            value={line.line_type}
                            onChange={(event) =>
                              updateLine(index, {
                                line_type: event.target.value as BomLineInput['line_type'],
                              })
                            }
                            className={inputClass}
                          >
                            <option value="normal">Normal</option>
                            <option value="sizerun_khusus">Sizerun khusus</option>
                          </select>
                        </td>
                        <td className="p-2">
                          {line.line_type === 'sizerun_khusus' ? (
                            <div className="flex flex-wrap gap-2">
                              {sizeRuns.map((size: any) => (
                                <label
                                  key={size.id}
                                  className="flex items-center gap-1 rounded border bg-white px-2 py-1 text-xs"
                                >
                                  <Checkbox
                                    checked={line.size_range_ids.includes(Number(size.id))}
                                    onCheckedChange={() => toggleSize(index, Number(size.id))}
                                    aria-label={`Baris ${index + 1}: size ${size.size_name}`}
                                  />
                                  {size.size_name}
                                </label>
                              ))}
                            </div>
                          ) : (
                            <span className="text-sm text-gray-400">—</span>
                          )}
                          {lineError(index, 'size_range_ids') && (
                            <p className="mt-1 text-xs text-red-600">
                              {lineError(index, 'size_range_ids')}
                            </p>
                          )}
                        </td>
                        <td className="p-2">
                          <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            className="text-red-600"
                            onClick={() => removeLine(index)}
                          >
                            Hapus
                          </Button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>

              {data.lines.map((_, index) =>
                lineErrors(index).length > 0 ? (
                  <p key={index} className="mt-2 text-sm text-red-600">
                    Baris {index + 1}:{' '}
                    {lineErrors(index)
                      .filter((message) => !message.includes('qty') && !message.includes('range'))
                      .join(' ')}
                  </p>
                ) : null
              )}

              {typeof errors.lines === 'string' && (
                <p className="mt-2 text-sm text-red-600">{errors.lines}</p>
              )}
            </div>

            {localError && (
              <p className="rounded-md bg-red-50 p-3 text-sm text-red-700">{localError}</p>
            )}

            <div className="flex justify-end gap-2 border-t pt-4">
              <Button type="button" variant="outline" asChild>
                <Link href={isEdit ? `/admin/bom/${bom.id}` : '/admin/bom'}>Batal</Link>
              </Button>
              <Button type="submit" disabled={processing}>
                {processing ? 'Menyimpan...' : 'Simpan BOM'}
              </Button>
            </div>
          </form>
        </div>
      </div>
    </>
  );
}
