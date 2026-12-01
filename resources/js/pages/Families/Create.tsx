import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

export default function Create() {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/families');
    };

    return (
        <StockLayout
            current="products"
            title="Ajouter une famille"
            subtitle="Créez une nouvelle catégorie principale pour vos produits."
            actions={
                <Link
                    href="/products/create"
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title="Ajouter une famille" />

            <form
                onSubmit={submit}
                className="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs"
            >
                <div>
                    <label
                        htmlFor="name"
                        className="block text-sm font-medium text-slate-700"
                    >
                        Nom de la famille *
                    </label>
                    <input
                        id="name"
                        type="text"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        required
                        placeholder="Ex. Tablettes"
                        className="mt-1.5 block w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-2xs focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    {errors.name && (
                        <p className="mt-1 text-xs font-medium text-rose-600">
                            {errors.name}
                        </p>
                    )}
                </div>

                <div className="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <Link
                        href="/products/create"
                        className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Annuler
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                    >
                        {processing ? 'Ajout...' : 'Créer la famille'}
                    </button>
                </div>
            </form>
        </StockLayout>
    );
}
