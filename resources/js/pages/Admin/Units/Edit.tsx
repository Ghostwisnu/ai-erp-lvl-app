import { MasterForm } from '@/components/master-data/master-kit';
import { unitFields } from './Create';

export default function Edit({ unit }: any) {
    return (
        <MasterForm
            title="Edit Satuan"
            resource="units"
            record={unit}
            fields={unitFields}
        />
    );
}