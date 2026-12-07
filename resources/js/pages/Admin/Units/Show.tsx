import { MasterShow, StatusBadge, YesNoBadge } from '@/components/master-data/master-kit';

export default function Show({ unit }: any) {
    return (
        <MasterShow
            title="Detail Satuan"
            resource="units"
            record={unit}
            rows={[
                { label: 'Kode', value: unit.code },
                { label: 'Nama', value: unit.name },
                {
                    label: 'Izinkan Desimal',
                    value: <YesNoBadge value={unit.allow_decimal} />,
                },
                {
                    label: 'Status',
                    value: <StatusBadge active={unit.is_active} />,
                },
            ]}
        />
    );
}