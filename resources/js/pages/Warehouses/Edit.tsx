import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface WarehouseModel {
    id: number;
    name: string;
    code: string;
    address: string | null;
    is_default: boolean;
    is_active: boolean;
}

export default function Edit({ warehouse }: { warehouse: WarehouseModel }) {
    const { data, setData, put, processing, errors } = useForm({
        name: warehouse.name,
        code: warehouse.code,
        address: warehouse.address ?? '',
        is_default: warehouse.is_default,
        is_active: warehouse.is_active,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(`/warehouses/${warehouse.id}`);
    };

    return (
        <StockLayout
            current="warehouses"
            title={`Modifier : ${warehouse.name}`}
            subtitle="Mettez à jour les informations de cet entrepôt."
            actions={
                <Link
                    href="/warehouses"
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title={`Modifier ${warehouse.name}`} />

            <form
                onSubmit={submit}
                className="mx-auto max-w-xl space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-xs"
            >
                <div>
                    <label className="mb-1 block text-sm font-medium text-slate-700">
                        Nom de l&apos;entrepôt
                    </label>
                    <input
                        type="text"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        className="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    {errors.name && <p className="mt-1 text-xs text-rose-600">{errors.name}</p>}
                </div>

                <div>
                    <label className="mb-1 block text-sm font-medium text-slate-700">
                        Code
                    </label>
                    <input
                        type="text"
                        value={data.code}
                        onChange={(e) => setData('code', e.target.value)}
                        className="w-full rounded-lg border-slate-300 font-mono text-sm uppercase focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    {errors.code && <p className="mt-1 text-xs text-rose-600">{errors.code}</p>}
                </div>

                <div>
                    <label className="mb-1 block text-sm font-medium text-slate-700">
                        Adresse (optionnel)
                    </label>
                    <input
                        type="text"
                        value={data.address}
                        onChange={(e) => setData('address', e.target.value)}
                        className="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                </div>

                <div className="flex flex-wrap gap-6 pt-1">
                    <label className="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            checked={data.is_default}
                            onChange={(e) => setData('is_default', e.target.checked)}
                            className="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        Entrepôt par défaut
                    </label>

                    <label className="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            checked={data.is_active}
                            onChange={(e) => setData('is_active', e.target.checked)}
                            className="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        Actif
                    </label>
                </div>

                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4">
                    <Link
                        href="/warehouses"
                        className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Annuler
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                    >
                        {processing ? 'Enregistrement...' : 'Enregistrer'}
                    </button>
                </div>
            </form>
        </StockLayout>
    );
}
