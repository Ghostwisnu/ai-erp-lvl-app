import { MasterForm } from '@/components/master-data/master-kit';
import { currencyFields } from './Create';

export default function Edit({ currency }: any) {
    return (
        <MasterForm
            title="Edit Mata Uang"
            resource="currencies"
            record={currency}
            fields={currencyFields}
        />
    );
}