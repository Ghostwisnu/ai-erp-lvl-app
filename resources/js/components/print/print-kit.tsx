import { FileSpreadsheet, Printer } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';

/**
 * Kit tombol Cetak PDF & Ekspor Excel (Fase 4).
 *
 * Konvensi:
 * - PDF dibuka di tab baru (`target="_blank"`) supaya user bisa preview dulu.
 * - Excel langsung download (`download` + route mengembalikan attachment).
 * - Semua label Bahasa Indonesia (D17).
 *
 * URL dibangun sebagai string path (pola halaman Admin lain) — route TS
 * wayfinder untuk cetak tidak di-generate, jadi jangan bergantung padanya.
 */

export interface PrintTargetProps {
    /** Path relatif dari root, mis. `/admin/po/4/print-pdf`. */
    href: string;
    /** Teks tombol; default "Cetak PDF". */
    label?: string;
    disabled?: boolean;
    className?: string;
}

function appendQuery(href: string, query?: Record<string, string | number | undefined>): string {
    if (!query) {
        return href;
    }

    const params = new URLSearchParams();

    Object.entries(query).forEach(([key, value]) => {
        if (value !== undefined && value !== null && `${value}` !== '') {
            params.set(key, String(value));
        }
    });

    const serialized = params.toString();

    if (serialized === '') {
        return href;
    }

    return `${href}${href.includes('?') ? '&' : '?'}${serialized}`;
}

/** Tombol "Cetak PDF" (membuka PDF di tab baru). */
export function PrintPdfButton({ href, label = 'Cetak PDF', disabled, className }: PrintTargetProps) {
    if (disabled) {
        return (
            <Button type="button" variant="outline" size="sm" disabled className={className}>
                <Printer className="size-4" aria-hidden="true" />
                {label}
            </Button>
        );
    }

    return (
        <Button variant="outline" size="sm" asChild className={className}>
            <a href={href} target="_blank" rel="noreferrer">
                <Printer className="size-4" aria-hidden="true" />
                {label}
            </a>
        </Button>
    );
}

/** Tombol "Ekspor Excel" (langsung download). */
export function ExportExcelButton({
    href,
    label = 'Ekspor Excel',
    disabled,
    className,
}: PrintTargetProps) {
    if (disabled) {
        return (
            <Button type="button" variant="outline" size="sm" disabled className={className}>
                <FileSpreadsheet className="size-4" aria-hidden="true" />
                {label}
            </Button>
        );
    }

    return (
        <Button variant="outline" size="sm" asChild className={className}>
            <a href={href} download>
                <FileSpreadsheet className="size-4" aria-hidden="true" />
                {label}
            </a>
        </Button>
    );
}

/** Ikon cetak ringkas untuk kolom Aksi di tabel. */
export function PrintPdfIconLink({ href, label = 'Cetak PDF' }: PrintTargetProps) {
    return (
        <a
            href={href}
            target="_blank"
            rel="noreferrer"
            title={label}
            aria-label={label}
            className="inline-flex items-center gap-1 text-sm font-medium text-gray-600 hover:underline"
        >
            <Printer className="size-4" aria-hidden="true" />
            PDF
        </a>
    );
}

/** Ikon ekspor ringkas untuk kolom Aksi di tabel. */
export function ExportExcelIconLink({ href, label = 'Ekspor Excel' }: PrintTargetProps) {
    return (
        <a
            href={href}
            download
            title={label}
            aria-label={label}
            className="inline-flex items-center gap-1 text-sm font-medium text-emerald-700 hover:underline"
        >
            <FileSpreadsheet className="size-4" aria-hidden="true" />
            Excel
        </a>
    );
}

/** Grup tombol cetak + ekspor untuk header halaman (PageCard actions). */
export function PrintExportGroup({
    printHref,
    printLabel = 'Cetak PDF',
    exportHref,
    exportLabel = 'Ekspor Excel',
    query,
    extra,
}: {
    printHref?: string;
    printLabel?: string;
    exportHref?: string;
    exportLabel?: string;
    /** Filter aktif yang ikut dikirim ke server (mis. search/low di halaman stok). */
    query?: Record<string, string | number | undefined>;
    extra?: ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-center gap-2">
            {printHref && (
                <PrintPdfButton href={appendQuery(printHref, query)} label={printLabel} />
            )}
            {exportHref && (
                <ExportExcelButton href={appendQuery(exportHref, query)} label={exportLabel} />
            )}
            {extra}
        </div>
    );
}
