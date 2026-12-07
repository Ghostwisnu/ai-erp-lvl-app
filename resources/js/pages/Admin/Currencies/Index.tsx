import { BaseBadge, MasterIndex, number, text } from '@/components/master-data/master-kit';

/**
 * Currency — props backend: `currencies` (semua, urut is_base desc, eager-load `rates`),
 * `currencyRates` (histori kurs terbaru). Halaman ini bukan paginator.
 */
export default function Index({ currencies, currencyRates }: any) {
    const rows: any[] = currencies ?? [];
    const rates: any[] = currencyRates ?? [];

    return (
        <MasterIndex
            title="Mata Uang"
            description="Mata uang aktif dan histori kurs per tanggal berlaku."
            resource="currencies"
            printHref="/admin/currencies/print-pdf"
            exportHref="/admin/currencies/export-excel"
            addLabel="Tambah Mata Uang"
            rows={rows}
            searchable={false}
            emptyText="Belum ada mata uang."
            columns={[
                {
                    key: 'code',
                    label: 'Kode',
                    render: (row) => (
                        <span className="font-medium">{row.code}</span>
                    ),
                },
                { key: 'name', label: 'Nama', render: (row) => row.name },
                {
                    key: 'symbol',
                    label: 'Simbol',
                    render: (row) => text(row.symbol),
                },
                {
                    key: 'exchange_rate',
                    label: 'Kurs',
                    render: (row) => number(row.exchange_rate),
                },
                {
                    key: 'is_base',
                    label: 'Dasar',
                    render: (row) => <BaseBadge isBase={row.is_base} />,
                },
                {
                    key: 'effective_date',
                    label: 'Berlaku Sejak',
                    render: (row) => text(row.effective_date),
                },
            ]}
            extra={
                <div className="mt-8 border-t pt-6">
                    <h3 className="mb-1 text-lg font-semibold text-gray-800">
                        Histori Kurs
                    </h3>
                    <p className="mb-4 text-sm text-gray-500">
                        Riwayat perubahan kurs per mata uang dan tanggal
                        berlaku. Dokumen lama tetap memakai kurs saat dibuat.
                    </p>
                    <div className="overflow-x-auto">
                        <table className="w-full border-collapse text-left">
                            <thead>
                                <tr className="border-b bg-gray-50">
                                    <th className="p-2 text-sm font-semibold text-gray-700">
                                        Tanggal Berlaku
                                    </th>
                                    <th className="p-2 text-sm font-semibold text-gray-700">
                                        Mata Uang
                                    </th>
                                    <th className="p-2 text-sm font-semibold text-gray-700">
                                        Kurs
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {rates.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={3}
                                            className="p-6 text-center text-sm text-gray-500"
                                        >
                                            Belum ada histori kurs.
                                        </td>
                                    </tr>
                                ) : (
                                    rates.map((rate) => (
                                        <tr
                                            key={rate.id}
                                            className="border-b hover:bg-gray-50"
                                        >
                                            <td className="p-2 text-sm text-gray-700">
                                                {text(rate.effective_date)}
                                            </td>
                                            <td className="p-2 text-sm text-gray-700">
                                                {rate.currency?.code
                                                    ? `${rate.currency.code} - ${rate.currency.name}`
                                                    : '-'}
                                            </td>
                                            <td className="p-2 text-sm text-gray-700">
                                                {number(rate.rate)}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            }
        />
    );
}