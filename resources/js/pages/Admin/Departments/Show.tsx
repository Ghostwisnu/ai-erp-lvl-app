import { MasterShow, StatusBadge, text } from '@/components/master-data/master-kit';

export default function Show({ department }: any) {
    return (
        <MasterShow
            title="Detail Departement"
            resource="departments"
            printHref={`/admin/departments/${department.id}/print-pdf`}
            record={department}
            rows={[
                { label: 'Kode', value: department.code },
                { label: 'Nama', value: department.name },
                { label: 'Catatan', value: text(department.notes) },
                {
                    label: 'Status',
                    value: <StatusBadge active={department.is_active} />,
                },
            ]}
        />
    );
}