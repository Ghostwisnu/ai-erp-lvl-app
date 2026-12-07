import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import { index as overtimeIndexRoute } from '@/routes/admin/overtimes';

type OvertimeRow = {
    id: number;
    date: string;
    department: string | null;
    purpose: string | null;
    pic: string | null;
    employees_count: number;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Paginator = {
    data: OvertimeRow[];
    links: PaginationLink[];
    total: number;
    current_page: number;
    last_page: number;
};

type OvertimeFilters = {
    from: string | null;
    to: string | null;
    department: string | null;
};

type Props = {
    overtimes: Paginator;
    filters?: OvertimeFilters;
    departments?: string[];
    filterError?: string | null;
};

export default function Index({
    overtimes,
    filters = { from: null, to: null, department: null },
    departments = [],
    filterError = null,
}: Props) {
    // State filter (diproses server-side, lihat OvertimeController::index).
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');
    const [department, setDepartment] = useState(filters.department ?? '');

    const hasActiveFilter = Boolean(
        filters.from || filters.to || filters.department,
    );

    // Form GET ke route('admin.overtimes.index'):
    // ?from=&to=&department= (nilai kosong dinormalisasi backend).
    const handleFilter = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        router.get(
            overtimeIndexRoute.url(),
            { from, to, department },
            { preserveScroll: true },
        );
    };

    // Reset: bersihkan input + kembali ke route tanpa query string.
    const handleReset = () => {
        setFrom('');
        setTo('');
        setDepartment('');
        router.get(overtimeIndexRoute.url(), {}, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Data Lembur" />
            <div className="py-8">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <div className="bg-white p-6 shadow-sm sm:rounded-lg">
                        {/* Header & Tombol Tambah */}
                        <div className="mb-6 flex items-center justify-between">
                            <h2 className="text-xl font-semibold text-gray-800">
                                Data Lembur
                            </h2>
                            <Link
                                href="/admin/overtimes/create"
                                className="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                            >
                                + Buat Form Lembur
                            </Link>
                        </div>

                        {/* Filter Tanggal & Departement */}
                        <form
                            onSubmit={handleFilter}
                            className="mb-6 flex flex-col gap-4 rounded-lg border bg-gray-50 p-4 md:flex-row md:items-end"
                        >
                            <div className="flex flex-col gap-1">
                                <label
                                    htmlFor="filter-from"
                                    className="text-sm font-medium text-gray-700"
                                >
                                    Tanggal Dari
                                </label>
                                <input
                                    id="filter-from"
                                    name="from"
                                    type="date"
                                    value={from}
                                    onChange={(e) => setFrom(e.target.value)}
                                    className="rounded-md border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                />
                            </div>
                            <div className="flex flex-col gap-1">
                                <label
                                    htmlFor="filter-to"
                                    className="text-sm font-medium text-gray-700"
                                >
                                    Tanggal Sampai
                                </label>
                                <input
                                    id="filter-to"
                                    name="to"
                                    type="date"
                                    value={to}
                                    onChange={(e) => setTo(e.target.value)}
                                    className="rounded-md border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                />
                            </div>
                            <div className="flex flex-col gap-1">
                                <label
                                    htmlFor="filter-department"
                                    className="text-sm font-medium text-gray-700"
                                >
                                    Departement
                                </label>
                                <select
                                    id="filter-department"
                                    name="department"
                                    value={department}
                                    onChange={(e) =>
                                        setDepartment(e.target.value)
                                    }
                                    className="rounded-md border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                >
                                    <option value="">Semua</option>
                                    {departments.map((dept) => (
                                        <option key={dept} value={dept}>
                                            {dept}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="flex gap-2">
                                <button
                                    type="submit"
                                    className="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                                >
                                    Filter
                                </button>
                                <button
                                    type="button"
                                    onClick={handleReset}
                                    className="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100"
                                >
                                    Reset
                                </button>
                            </div>
                        </form>

                        {/* Pesan rentang tanggal tidak valid (from > to) */}
                        {filterError && (
                            <div className="mb-4 rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                                {filterError}
                            </div>
                        )}

                        {/* Info jumlah data */}
                        <p className="mb-2 text-sm text-gray-500">
                            Total {overtimes.total} data lembur.
                        </p>

                        {/* Tabel Data Lembur */}
                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse text-left">
                                <thead>
                                    <tr className="border-b bg-gray-50">
                                        <th className="px-3 py-3 text-sm font-semibold text-gray-600">
                                            Tanggal
                                        </th>
                                        <th className="px-3 py-3 text-sm font-semibold text-gray-600">
                                            Departement
                                        </th>
                                        <th className="px-3 py-3 text-sm font-semibold text-gray-600">
                                            Tujuan Lembur
                                        </th>
                                        <th className="px-3 py-3 text-sm font-semibold text-gray-600">
                                            PIC
                                        </th>
                                        <th className="px-3 py-3 text-center text-sm font-semibold text-gray-600">
                                            Jml Peserta
                                        </th>
                                        <th className="px-3 py-3 text-sm font-semibold text-gray-600">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {overtimes.data.map((ot) => (
                                        <tr
                                            key={ot.id}
                                            className="border-b hover:bg-gray-50"
                                        >
                                            <td className="px-3 py-2 text-sm">
                                                {ot.date}
                                            </td>
                                            <td className="px-3 py-2 text-sm">
                                                {ot.department ?? '-'}
                                            </td>
                                            <td className="px-3 py-2 text-sm">
                                                {ot.purpose ?? '-'}
                                            </td>
                                            <td className="px-3 py-2 text-sm">
                                                {ot.pic ?? '-'}
                                            </td>
                                            <td className="px-3 py-2 text-center text-sm">
                                                {ot.employees_count} Orang
                                            </td>
                                            <td className="space-x-3 px-3 py-2 text-sm">
                                                <Link
                                                    href={`/admin/overtimes/${ot.id}`}
                                                    className="font-medium text-gray-600 hover:underline"
                                                >
                                                    Lihat
                                                </Link>
                                                <Link
                                                    href={`/admin/overtimes/${ot.id}/edit`}
                                                    className="font-medium text-blue-600 hover:underline"
                                                >
                                                    Ubah
                                                </Link>

                                                {/* TOMBOL PRINT: Membuka Tab Baru */}
                                                <a
                                                    href={`/admin/overtimes/${ot.id}/print`}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="font-medium text-green-600 hover:underline"
                                                >
                                                    Print
                                                </a>

                                                <Link
                                                    href={`/admin/overtimes/${ot.id}`}
                                                    method="delete"
                                                    as="button"
                                                    className="font-medium text-red-600 hover:underline"
                                                >
                                                    Hapus
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                    {overtimes.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={6}
                                                className="px-3 py-4 text-center text-sm text-gray-500"
                                            >
                                                {hasActiveFilter
                                                    ? 'Tidak ada data lembur yang sesuai dengan filter yang dipilih.'
                                                    : 'Belum ada data form lembur.'}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {/* Pagination — pakai links[] paginator (URL sudah membawa
                            query string dari withQueryString(), jangan di-strip). */}
                        <div className="mt-4">
                            {overtimes.links &&
                                overtimes.links.map((link, i) =>
                                    link.url ? (
                                        <a
                                            key={i}
                                            href={link.url}
                                            className={`mr-1 rounded border px-3 py-1 text-sm ${link.active ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-100'}`}
                                            dangerouslySetInnerHTML={{
                                                __html: link.label,
                                            }}
                                        />
                                    ) : (
                                        <span
                                            key={i}
                                            className="mr-1 rounded border bg-gray-100 px-3 py-1 text-sm text-gray-400"
                                            dangerouslySetInnerHTML={{
                                                __html: link.label,
                                            }}
                                        />
                                    ),
                                )}
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
