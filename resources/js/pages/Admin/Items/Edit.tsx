import { MasterForm } from '@/components/master-data/master-kit';
import { itemFields } from './Create';

export default function Edit({ item, categories, units, currencies }: any) {
    return (
        <MasterForm
            title="Edit Item"
            resource="items"
            record={item}
            fields={itemFields(categories, units, currencies)}
        />
    );
}