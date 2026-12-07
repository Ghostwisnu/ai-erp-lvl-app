import { MasterShow, text } from '@/components/master-data/master-kit';

export default function Show({ purchaseType }: any) {
    return (
        <MasterShow
            title="Detail Jenis Pembelian"
            resource="purchase-types"
            printHref={`/admin/purchase-types/${purchaseType.id}/print-pdf`}
            record={purchaseType}
            rows={[
                { label: 'Nama', value: purchaseType.name },
                { label: 'Catatan', value: text(purchaseType.notes) },
            ]}
        />
    );
}