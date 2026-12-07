import { MasterShow, StatusBadge, text } from '@/components/master-data/master-kit';

export default function Show({ itemCategory }: any) {
    return (
        <MasterShow
            title="Detail Kategori Item"
            resource="item-categories"
            record={itemCategory}
            rows={[
                { label: 'Kode', value: itemCategory.code },
                { label: 'Nama', value: itemCategory.name },
                { label: 'Deskripsi', value: text(itemCategory.description) },
                {
                    label: 'Status',
                    value: (
                        <StatusBadge active={itemCategory.is_active} />
                    ),
                },
            ]}
        />
    );
}