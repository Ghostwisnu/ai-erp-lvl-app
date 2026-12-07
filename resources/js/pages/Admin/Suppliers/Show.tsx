import { MasterShow, text } from '@/components/master-data/master-kit';

export default function Show({ supplier }: any) {
    return (
        <MasterShow
            title="Detail Supplier"
            resource="suppliers"
            printHref={`/admin/suppliers/${supplier.id}/print-pdf`}
            record={supplier}
            rows={[
                { label: 'Kode Supplier', value: supplier.supplier_code },
                { label: 'Nama Supplier', value: supplier.supplier_name },
                { label: 'Kontak Person', value: text(supplier.contact_person) },
                { label: 'Telepon', value: text(supplier.phone) },
                { label: 'Email', value: text(supplier.email) },
                { label: 'NPWP', value: text(supplier.npwp) },
                { label: 'Termin Pembayaran', value: text(supplier.payment_term) },
                { label: 'Batas Kredit', value: text(supplier.credit_limit) },
                { label: 'Rekening Bank', value: text(supplier.bank_account) },
                {
                    label: 'Lead Time (hari)',
                    value: text(supplier.lead_time_days),
                },
                { label: 'Alamat', value: text(supplier.address) },
                { label: 'Kota', value: text(supplier.city) },
                { label: 'Provinsi', value: text(supplier.province) },
                { label: 'Kode Pos', value: text(supplier.postal_code) },
                { label: 'Negara', value: text(supplier.country) },
                { label: 'Catatan', value: text(supplier.notes) },
            ]}
        />
    );
}