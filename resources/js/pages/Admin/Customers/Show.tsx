import { MasterShow, text } from '@/components/master-data/master-kit';

export default function Show({ customer }: any) {
    return (
        <MasterShow
            title="Detail Customer"
            resource="customers"
            printHref={`/admin/customers/${customer.id}/print-pdf`}
            record={customer}
            rows={[
                { label: 'Kode Customer', value: customer.customer_code },
                { label: 'Nama Customer', value: customer.customer_name },
                { label: 'Kontak Person', value: text(customer.contact_person) },
                { label: 'Telepon', value: text(customer.phone) },
                { label: 'Email', value: text(customer.email) },
                { label: 'NPWP', value: text(customer.npwp) },
                { label: 'Termin Pembayaran', value: text(customer.payment_term) },
                { label: 'Batas Kredit', value: text(customer.credit_limit) },
                { label: 'Alamat', value: text(customer.address) },
                { label: 'Kota', value: text(customer.city) },
                { label: 'Provinsi', value: text(customer.province) },
                { label: 'Kode Pos', value: text(customer.postal_code) },
                { label: 'Negara', value: text(customer.country) },
                { label: 'Catatan', value: text(customer.notes) },
            ]}
        />
    );
}