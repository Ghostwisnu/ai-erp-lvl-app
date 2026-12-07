import { MasterForm } from '@/components/master-data/master-kit';
import { customerFields } from './Create';

export default function Edit({ customer }: any) {
    return (
        <MasterForm
            title="Edit Customer"
            resource="customers"
            record={customer}
            fields={customerFields}
        />
    );
}