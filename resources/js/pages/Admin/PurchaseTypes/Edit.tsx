import { MasterForm } from '@/components/master-data/master-kit';
import { purchaseTypeFields } from './Create';

export default function Edit({ purchaseType }: any) {
    return (
        <MasterForm
            title="Edit Jenis Pembelian"
            resource="purchase-types"
            record={purchaseType}
            fields={purchaseTypeFields}
        />
    );
}