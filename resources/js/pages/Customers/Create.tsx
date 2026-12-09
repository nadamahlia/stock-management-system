import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import TierForm, { type TierFormData } from '@/components/Tiers/TierForm';
import StockLayout from '@/layouts/StockLayout';

export default function Create() {
    const { data, setData, post, processing, errors } = useForm<TierFormData>({
        name: '',
        company_name: '',
        phone: '',
        email: '',
        address: '',
        city: '',
        tax_id: '',
        notes: '',
        is_active: true,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/customers');
    };

    return (
        <StockLayout
            current="customers"
            title="Nouveau client"
            actions={
                <Link href="/customers" className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title="Nouveau client" />
            <TierForm
                data={data}
                errors={errors}
                processing={processing}
                cancelHref="/customers"
                submitLabel="Créer le client"
                setData={setData}
                onSubmit={submit}
            />
        </StockLayout>
    );
}
