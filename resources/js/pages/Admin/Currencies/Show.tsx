import { BaseBadge, MasterShow, number, text } from '@/components/master-data/master-kit';

export default function Show({ currency }: any) {
    const rates: any[] = currency?.rates ?? [];

    return (
        <MasterShow
            title="Detail Mata Uang"
            resource="currencies"
            printHref={`/admin/currencies/${currency.id}/print-pdf`}
            record={currency}
            rows={[
                { label: 'Kode', value: currency.code },
                { label: 'Nama', value: currency.name },
                { label: 'Simbol', value: text(currency.symbol) },
                { label: 'Kurs', value: number(currency.exchange_rate) },
                {
                    label: 'Mata Uang Dasar',
                    value: <BaseBadge isBase={currency.is_base} />,
                },
                { label: 'Tanggal Berlaku', value: text(currency.effective_date) },
            ]}
            extra={
                <div className="mt-6 border-t pt-6">
                    <h3 className="mb-4 text-lg font-semibold text-gray-800">
                        Histori Kurs
                    </h3>
                    <div className="overflow-x-auto">
                        <table className="w-full border-collapse text-left">
                            <thead>
                                <tr className="border-b bg-gray-50">
                                    <th className="p-2 text-sm font-semibold text-gray-700">
                                        Tanggal Berlaku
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
                                            colSpan={2}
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