import { MasterShow, StatusBadge, text } from '@/components/master-data/master-kit';

export default function Show({ item }: any) {
    return (
        <MasterShow
            title="Detail Item"
            resource="items"
            printHref={`/admin/items/${item.id}/print-pdf`}
            record={item}
            rows={[
                { label: 'Kode Item', value: item.item_code },
                { label: 'Deskripsi', value: item.description },
                { label: 'Kategori', value: text(item.category?.name) },
                { label: 'Satuan', value: text(item.unit?.code) },
                { label: 'Spesifikasi', value: text(item.specification) },
                { label: 'HS Code', value: text(item.hs_code) },
                {
                    label: 'Harga',
                    value: item.price
                        ? `${item.currency?.symbol ?? ''} ${item.price}`
                        : '-',
                },
                {
                    label: 'Mata Uang',
                    value: text(item.currency?.name),
                },
                { label: 'Warna', value: text(item.color) },
                { label: 'Berat Bersih (kg)', value: text(item.net_weight) },
                { label: 'Berat Kotor (kg)', value: text(item.gross_weight) },
                { label: 'Stok Minimum', value: text(item.min_stock) },
                { label: 'Catatan', value: text(item.notes) },
                {
                    label: 'Status',
                    value: <StatusBadge active={item.is_active} />,
                },
            ]}
        />
    );
}