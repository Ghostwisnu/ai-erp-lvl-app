import { MasterForm } from '@/components/master-data/master-kit';
import { departmentFields } from './Create';

export default function Edit({ department }: any) {
    return (
        <MasterForm
            title="Edit Departement"
            resource="departments"
            record={department}
            fields={departmentFields}
        />
    );
}