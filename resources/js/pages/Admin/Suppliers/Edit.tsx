import { MasterForm } from '@/components/master-data/master-kit';
import { supplierFields } from './Create';

export default function Edit({ supplier }: any) {
    return (
        <MasterForm
            title="Edit Supplier"
            resource="suppliers"
            record={supplier}
            fields={supplierFields}
        />
    );
}