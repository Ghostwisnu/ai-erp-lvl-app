import { MasterForm } from '@/components/master-data/master-kit';
import { itemCategoryFields } from './Create';

export default function Edit({ itemCategory }: any) {
    return (
        <MasterForm
            title="Edit Kategori Item"
            resource="item-categories"
            record={itemCategory}
            fields={itemCategoryFields}
        />
    );
}