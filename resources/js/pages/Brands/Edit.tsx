import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface Brand {
    id: number;
    name: string;
    is_active: boolean;
}

interface Props {
    brand: Brand;
}

export default function Edit({ brand }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        name: brand.name,
        is_active: brand.is_active,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(`/brands/${brand.id}`);
    };

    return (
        <StockLayout
            current="brands"
            title={`Modifier : ${brand.name}`}
            actions={
                <Link
                    href="/brands"
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title="Modifier une marque" />

            <form
                onSubmit={submit}
                className="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs"
            >
                <div className="space-y-4">
                    <div>
                        <label
                            htmlFor="name"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Nom de la marque *
                        </label>
                        <input
                            id="name"
                            type="text"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            required
                            maxLength={255}
                            className="mt-1.5 block w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-2xs focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        {errors.name && (
                            <p className="mt-1 text-xs font-medium text-rose-600">
                                {errors.name}
                            </p>
                        )}
                    </div>

                    <label className="inline-flex cursor-pointer items-center gap-2.5 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            checked={data.is_active}
                            onChange={(e) =>
                                setData('is_active', e.target.checked)
                            }
                            className="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span>Marque active</span>
                    </label>
                </div>

                <div className="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <Link
                        href="/brands"
                        className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Annuler
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                    >
                        {processing
                            ? 'Enregistrement...'
                            : 'Enregistrer les modifications'}
                    </button>
                </div>
            </form>
        </StockLayout>
    );
}
