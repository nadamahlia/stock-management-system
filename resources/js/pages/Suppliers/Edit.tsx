import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import TierForm, { type TierFormData } from '@/components/Tiers/TierForm';
import StockLayout from '@/layouts/StockLayout';

interface SupplierModel extends TierFormData {
    id: number;
}

export default function Edit({ supplier }: { supplier: SupplierModel }) {
    const { data, setData, put, processing, errors } = useForm<TierFormData>({
        name: supplier.name,
        company_name: supplier.company_name ?? '',
        phone: supplier.phone ?? '',
        email: supplier.email ?? '',
        address: supplier.address ?? '',
        city: supplier.city ?? '',
        tax_id: supplier.tax_id ?? '',
        notes: supplier.notes ?? '',
        is_active: supplier.is_active,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(`/suppliers/${supplier.id}`);
    };

    return (
        <StockLayout
            current="suppliers"
            title={`Modifier : ${supplier.name}`}
            actions={
                <Link href="/suppliers" className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title={`Modifier ${supplier.name}`} />
            <TierForm
                data={data}
                errors={errors}
                processing={processing}
                cancelHref="/suppliers"
                submitLabel="Enregistrer"
                setData={setData}
                onSubmit={submit}
            />
        </StockLayout>
    );
}
