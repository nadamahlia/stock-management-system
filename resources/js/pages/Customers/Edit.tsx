import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import TierForm, { type TierFormData } from '@/components/Tiers/TierForm';
import StockLayout from '@/layouts/StockLayout';

interface CustomerModel extends TierFormData {
    id: number;
}

export default function Edit({ customer }: { customer: CustomerModel }) {
    const { data, setData, put, processing, errors } = useForm<TierFormData>({
        name: customer.name,
        company_name: customer.company_name ?? '',
        phone: customer.phone ?? '',
        email: customer.email ?? '',
        address: customer.address ?? '',
        city: customer.city ?? '',
        tax_id: customer.tax_id ?? '',
        notes: customer.notes ?? '',
        is_active: customer.is_active,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(`/customers/${customer.id}`);
    };

    return (
        <StockLayout
            current="customers"
            title={`Modifier : ${customer.name}`}
            actions={
                <Link href="/customers" className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title={`Modifier ${customer.name}`} />
            <TierForm
                data={data}
                errors={errors}
                processing={processing}
                cancelHref="/customers"
                submitLabel="Enregistrer"
                setData={setData}
                onSubmit={submit}
            />
        </StockLayout>
    );
}
