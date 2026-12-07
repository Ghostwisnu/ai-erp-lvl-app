import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import { PrintExportGroup } from '@/components/print/print-kit';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { toast } from 'sonner';

/**
 * Kit UI Master Data (Fase 1).
 * Dipakai 8 submenu: Kategori Item, Satuan, Item, Customer, Supplier,
 * Currency, Jenis Pembelian, Departement.
 * Pola mengikuti halaman Admin lain (card putih + tabel), toast lewat
 * `flashToast` global (Sonner), memakai komponen shadcn `components/ui/*`.
 */

export type Row = Record<string, any>;

export interface PageLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginator {
    data: Row[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    links?: PageLink[];
}

export interface IndexColumn {
    key?: string;
    label: string;
    render: (row: Row) => ReactNode;
    className?: string;
}

export interface SelectOption {
    value: string | number;
    label: string;
}

export interface SelectFilter {
    name: string;
    label: string;
    options: SelectOption[];
    allLabel: string;
}

export function PageCard({
    title,
    description,
    actions,
    children,
}: {
    title: string;
    description?: string;
    actions?: ReactNode;
    children: ReactNode;
}) {
    return (
        <>
            <Head title={title} />
            <div className="mx-auto max-w-7xl px-1 py-6 sm:px-6 lg:px-8">
                <div className="rounded-lg bg-white p-6 shadow-sm">
                    <div className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 className="text-xl font-semibold text-gray-800">
                                {title}
                            </h2>
                            {description && (
                                <p className="mt-1 text-sm text-gray-500">
                                    {description}
                                </p>
                            )}
                        </div>
                        {actions}
                    </div>
                    {children}
                </div>
            </div>
        </>
    );
}

export function StatusBadge({ active }: { active: boolean }) {
    return (
        <Badge variant={active ? 'default' : 'secondary'}>
            {active ? 'Aktif' : 'Nonaktif'}
        </Badge>
    );
}

export function BaseBadge({ isBase }: { isBase: boolean }) {
    return isBase ? <Badge>Dasar</Badge> : null;
}

export function YesNoBadge({ value }: { value: boolean }) {
    return (
        <Badge variant={value ? 'default' : 'secondary'}>
            {value ? 'Ya' : 'Tidak'}
        </Badge>
    );
}

/** Tampilkan nilai apa adanya, '-' bila kosong. */
export function text(value: any): string {
    if (value === null || value === undefined || value === '') {
        return '-';
    }

    return String(value);
}

/** Format angka dengan pemisah ribuan Indonesia. */
export function number(value: any, fractionDigits?: number): string {
    if (value === null || value === undefined || value === '') {
        return '-';
    }

    const parsed = Number(value);

    if (Number.isNaN(parsed)) {
        return String(value);
    }

    return parsed.toLocaleString('id-ID', {
        maximumFractionDigits: fractionDigits ?? 6,
    });
}

function DeleteDialog({
    url,
    label,
    description,
}: {
    url: string;
    label: string;
    description?: string;
}) {
    const [processing, setProcessing] = useState(false);

    return (
        <Dialog>
            <DialogTrigger asChild>
                <button
                    type="button"
                    className="text-sm font-medium text-red-600 hover:underline"
                >
                    Hapus
                </button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Hapus {label}?</DialogTitle>
                    <DialogDescription>
                        {description ??
                            `Data ${label} akan dihapus. Tindakan ini tidak dapat dibatalkan.`}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose asChild>
                        <Button type="button" variant="outline">
                            Batal
                        </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        variant="destructive"
                        disabled={processing}
                        onClick={() => {
                            router.delete(url, {
                                onStart: () => setProcessing(true),
                                onFinish: () => setProcessing(false),
                                // `router.delete` berjalan dengan preserveState sehingga event
                                // `inertia:navigate` TIDAK dipancarkan (hanya `inertia:success`);
                                // hook `useFlashToast` global hanya mendengarkan `navigate`,
                                // sehingga flash dari server tidak muncul untuk hapus. Ambil
                                // `flashToast` dari props halaman hasil respons di sini
                                // (mencakup flash `error`, mis. mata uang dasar ditolak).
                                onSuccess: (page) => {
                                    const flash = (page as { props?: { flashToast?: { type: 'success' | 'error'; message: string } | null } })?.props?.flashToast;

                                    if (flash?.message) {
                                        toast[flash.type](flash.message);

                                        return;
                                    }

                                    toast.success('Data berhasil dihapus.');
                                },
                            });
                        }}
                    >
                        {processing ? 'Menghapus...' : 'Hapus'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

export function RowActions({
    resource,
    row,
    label,
}: {
    resource: string;
    row: Row;
    label: string;
}) {
    return (
        <div className="flex items-center gap-3">
            <Link
                href={`/admin/${resource}/${row.id}`}
                className="text-sm font-medium text-gray-600 hover:underline"
            >
                Lihat
            </Link>
            <Link
                href={`/admin/${resource}/${row.id}/edit`}
                className="text-sm font-medium text-blue-600 hover:underline"
            >
                Edit
            </Link>
            <DeleteDialog url={`/admin/${resource}/${row.id}`} label={label} />
        </div>
    );
}

export function MasterIndex({
    title,
    description,
    resource,
    addLabel,
    paginator,
    rows,
    filters,
    searchable = true,
    searchPlaceholder = 'Cari...',
    selectFilters = [],
    columns,
    emptyText = 'Belum ada data.',
    extra,
    addHref,
    rowActions,
    printHref,
    exportHref,
    printLabel,
    exportLabel,
}: {
    title: string;
    description?: string;
    resource?: string;
    addLabel?: string;
    paginator?: Paginator;
    rows?: Row[];
    filters?: Row;
    searchable?: boolean;
    searchPlaceholder?: string;
    selectFilters?: SelectFilter[];
    columns: IndexColumn[];
    emptyText?: string;
    extra?: ReactNode;
    addHref?: string;
    /** Aksi kustom per baris; default Lihat/Edit/Hapus. `null` = tanpa kolom Aksi. */
    rowActions?: ((row: Row) => ReactNode) | null;
    /** Fase 4: tombol cetak daftar (PDF, tab baru). Filter aktif ikut terkirim. */
    printHref?: string;
    /** Fase 4: tombol ekspor daftar (XLSX, langsung download). */
    exportHref?: string;
    printLabel?: string;
    exportLabel?: string;
}) {
    const data: Row[] = paginator?.data ?? rows ?? [];
    const basePath = resource ? `/admin/${resource}` : '';
    const hasActions = rowActions !== null;
    const [search, setSearch] = useState<string>(filters?.search ?? '');
    const [selected, setSelected] = useState<Record<string, string>>(() => {
        const initial: Record<string, string> = {};

        selectFilters.forEach((filter) => {
            const value = filters?.[filter.name];
            initial[filter.name] =
                value === null || value === undefined ? '' : String(value);
        });

        return initial;
    });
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

            Object.entries(selected).forEach(([key, value]) => {
                if (value !== '') {
                    params[key] = value;
                }
            });

            router.get(basePath, params, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        }, 300);

        return () => clearTimeout(timer);
        // only re-run when the typed filters change
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search, selected]);

    const buildParams = (): Record<string, any> => {
        const params: Record<string, any> = {};

        if (search) {
            params.search = search;
        }

        Object.entries(selected).forEach(([key, value]) => {
            if (value !== '') {
                params[key] = value;
            }
        });

        return params;
    };

    const goToPage = (page: number) => {
        const params = buildParams();

        if (page > 1) {
            params.page = page;
        }

        router.get(basePath, params, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    return (
        <PageCard
            title={title}
            description={description}
            actions={
                addLabel || printHref || exportHref ? (
                    <div className="flex flex-wrap items-center gap-2">
                        {(printHref || exportHref) && (
                            <PrintExportGroup
                                printHref={printHref}
                                printLabel={printLabel}
                                exportHref={exportHref}
                                exportLabel={exportLabel}
                                query={buildParams()}
                            />
                        )}
                        {addLabel && (
                            <Button asChild>
                                <Link href={addHref ?? `${basePath}/create`}>
                                    + {addLabel}
                                </Link>
                            </Button>
                        )}
                    </div>
                ) : undefined
            }
        >
            {(searchable || selectFilters.length > 0) && (
                <div className="mb-4 flex flex-col gap-3 md:flex-row">
                    {searchable && (
                        <Input
                            type="text"
                            placeholder={searchPlaceholder}
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            className="w-full md:max-w-sm"
                        />
                    )}
                    {selectFilters.map((filter) => (
                        <select
                            key={filter.name}
                            aria-label={filter.label}
                            value={selected[filter.name] ?? ''}
                            onChange={(event) =>
                                setSelected((current) => ({
                                    ...current,
                                    [filter.name]: event.target.value,
                                }))
                            }
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        >
                            <option value="">{filter.allLabel}</option>
                            {filter.options.map((option) => (
                                <option
                                    key={option.value}
                                    value={option.value}
                                >
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    ))}
                </div>
            )}
            <div className="overflow-x-auto">
                <table className="w-full border-collapse text-left">
                    <thead>
                        <tr className="border-b bg-gray-50">
                            {columns.map((column) => (
                                <th
                                    key={column.key ?? column.label}
                                    className="p-2 text-sm font-semibold text-gray-700"
                                >
                                    {column.label}
                                </th>
                            ))}
                            {hasActions && (
                                <th className="p-2 text-sm font-semibold text-gray-700">
                                    Aksi
                                </th>
                            )}
                        </tr>
                    </thead>
                    <tbody>
                        {data.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={columns.length + (hasActions ? 1 : 0)}
                                    className="p-6 text-center text-sm text-gray-500"
                                >
                                    {emptyText}
                                </td>
                            </tr>
                        ) : (
                            data.map((row) => (
                                <tr
                                    key={row.id}
                                    className="border-b hover:bg-gray-50"
                                >
                                    {columns.map((column) => (
                                        <td
                                            key={column.key ?? column.label}
                                            className={
                                                column.className ??
                                                'p-2 text-sm text-gray-700'
                                            }
                                        >
                                            {column.render(row)}
                                        </td>
                                    ))}
                                    {hasActions && (
                                        <td className="p-2">
                                            {rowActions ? (
                                                rowActions(row)
                                            ) : (
                                                <RowActions
                                                    resource={resource ?? ''}
                                                    row={row}
                                                    label={(addLabel ?? '').replace(
                                                        /^Tambah\s+/,
                                                        '',
                                                    )}
                                                />
                                            )}
                                        </td>
                                    )}
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>
            {paginator && paginator.last_page > 1 && (
                <div className="mt-4 flex flex-col items-center justify-between gap-3 text-sm text-gray-600 sm:flex-row">
                    <p>
                        Menampilkan {paginator.from ?? 0}–{paginator.to ?? 0}{' '}
                        dari {paginator.total} data
                    </p>
                    <div className="flex items-center gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={paginator.current_page <= 1}
                            onClick={() => goToPage(paginator.current_page - 1)}
                        >
                            Sebelumnya
                        </Button>
                        <span className="px-2">
                            Halaman {paginator.current_page} dari{' '}
                            {paginator.last_page}
                        </span>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={
                                paginator.current_page >= paginator.last_page
                            }
                            onClick={() => goToPage(paginator.current_page + 1)}
                        >
                            Berikutnya
                        </Button>
                    </div>
                </div>
            )}
            {extra}
        </PageCard>
    );
}

export interface FormField {
    name: string;
    label: string;
    type?: 'text' | 'textarea' | 'number' | 'date' | 'select' | 'checkbox';
    options?: SelectOption[];
    required?: boolean;
    placeholder?: string;
    rows?: number;
    full?: boolean;
    help?: string;
    step?: string;
    maxLength?: number;
    defaultValue?: string | number | boolean;
}

export function MasterForm({
    title,
    resource,
    record,
    fields,
}: {
    title: string;
    resource: string;
    record?: Row;
    fields: FormField[];
}) {
    const isEdit = record?.id !== undefined && record?.id !== null;
    const initial: Record<string, any> = {};

    fields.forEach((field) => {
        const raw = record?.[field.name];

        if (field.type === 'checkbox') {
            initial[field.name] =
                raw === undefined || raw === null
                    ? Boolean(field.defaultValue)
                    : Boolean(raw);
        } else if (raw === undefined || raw === null) {
            initial[field.name] = field.defaultValue ?? '';
        } else {
            initial[field.name] = String(raw);
        }
    });

    const { data, setData, post, put, processing, errors } = useForm(initial);

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (isEdit) {
            put(`/admin/${resource}/${record?.id}`);

            return;
        }

        post(`/admin/${resource}`);
    };

    return (
        <PageCard title={title}>
            <form onSubmit={submit} className="space-y-4">
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    {fields.map((field) => (
                        <div
                            key={field.name}
                            className={
                                field.full || field.type === 'textarea'
                                    ? 'md:col-span-2'
                                    : undefined
                            }
                        >
                            {field.type === 'checkbox' ? (
                                <div className="flex items-center gap-2 pt-2">
                                    <Checkbox
                                        id={field.name}
                                        checked={Boolean(data[field.name])}
                                        onCheckedChange={(checked) =>
                                            setData(field.name, checked === true)
                                        }
                                    />
                                    <Label htmlFor={field.name}>
                                        {field.label}
                                    </Label>
                                </div>
                            ) : (
                                <>
                                    <Label
                                        htmlFor={field.name}
                                        className="mb-1 block"
                                    >
                                        {field.label}
                                        {field.required && (
                                            <span className="ml-1 text-red-500">
                                                *
                                            </span>
                                        )}
                                    </Label>
                                    {field.type === 'textarea' ? (
                                        <textarea
                                            id={field.name}
                                            value={data[field.name] ?? ''}
                                            onChange={(event) =>
                                                setData(
                                                    field.name,
                                                    event.target.value,
                                                )
                                            }
                                            rows={field.rows ?? 3}
                                            placeholder={field.placeholder}
                                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                        />
                                    ) : field.type === 'select' ? (
                                        <select
                                            id={field.name}
                                            value={data[field.name] ?? ''}
                                            onChange={(event) =>
                                                setData(
                                                    field.name,
                                                    event.target.value,
                                                )
                                            }
                                            className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                        >
                                            <option value="">
                                                {field.placeholder ??
                                                    '-- Pilih --'}
                                            </option>
                                            {(field.options ?? []).map(
                                                (option) => (
                                                    <option
                                                        key={option.value}
                                                        value={option.value}
                                                    >
                                                        {option.label}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                    ) : (
                                        <Input
                                            id={field.name}
                                            type={field.type ?? 'text'}
                                            value={data[field.name] ?? ''}
                                            onChange={(event) =>
                                                setData(
                                                    field.name,
                                                    event.target.value,
                                                )
                                            }
                                            step={field.step}
                                            placeholder={field.placeholder}
                                            maxLength={field.maxLength}
                                        />
                                    )}
                                </>
                            )}
                            {field.help && (
                                <p className="mt-1 text-xs text-gray-500">
                                    {field.help}
                                </p>
                            )}
                            {errors[field.name] && (
                                <p className="mt-1 text-sm text-red-600">
                                    {errors[field.name]}
                                </p>
                            )}
                        </div>
                    ))}
                </div>
                <div className="flex justify-end gap-2 border-t pt-4">
                    <Button type="button" variant="outline" asChild>
                        <Link href={`/admin/${resource}`}>Batal</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Menyimpan...' : 'Simpan'}
                    </Button>
                </div>
            </form>
        </PageCard>
    );
}

export interface ShowRow {
    label: string;
    value?: ReactNode;
}

export function MasterShow({
    title,
    resource,
    record,
    rows,
    extra,
    printHref,
    exportHref,
}: {
    title: string;
    resource: string;
    record: Row;
    rows: ShowRow[];
    extra?: ReactNode;
    /** Fase 4: cetak PDF detail (tab baru). */
    printHref?: string;
    /** Fase 4: ekspor Excel detail bila route-nya tersedia. */
    exportHref?: string;
}) {
    return (
        <PageCard
            title={title}
            actions={
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" asChild>
                        <Link href={`/admin/${resource}`}>Kembali</Link>
                    </Button>
                    <Button asChild>
                        <Link href={`/admin/${resource}/${record.id}/edit`}>
                            Edit
                        </Link>
                    </Button>
                    <PrintExportGroup printHref={printHref} exportHref={exportHref} />
                </div>
            }
        >
            <table className="w-full border-collapse">
                <tbody>
                    {rows.map((row) => (
                        <tr key={row.label} className="border-b">
                            <th className="w-56 p-2 text-left align-top text-sm font-medium text-gray-600">
                                {row.label}
                            </th>
                            <td className="p-2 text-sm text-gray-800">
                                {row.value ?? '-'}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
            {extra}
        </PageCard>
    );
}
