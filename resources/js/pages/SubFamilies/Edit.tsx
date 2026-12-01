import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface Family {
    id: number;
    name: string;
}

interface SubFamily {
    id: number;
    name: string;
    family_id: number;
}

interface Props {
    subFamily: SubFamily;
    families: Family[];
}

export default function Edit({ subFamily, families }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        name: subFamily.name,
        family_id: String(subFamily.family_id),
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(`/sub-families/${subFamily.id}`);
    };

    return (
        <StockLayout
            current="sub-families"
            title={`Modifier : ${subFamily.name}`}
            subtitle="Modifiez le nom ou la famille associée."
            actions={
                <Link
                    href="/sub-families"
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title="Modifier une sous-famille" />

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
                            Nom de la sous-famille *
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

                    <div>
                        <label
                            htmlFor="family_id"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Famille *
                        </label>
                        <select
                            id="family_id"
                            value={data.family_id}
                            onChange={(e) =>
                                setData('family_id', e.target.value)
                            }
                            required
                            className="mt-1.5 block w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-2xs focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">-- Choisir une famille --</option>
                            {families.map((family) => (
                                <option key={family.id} value={family.id}>
                                    {family.name}
                                </option>
                            ))}
                        </select>
                        {errors.family_id && (
                            <p className="mt-1 text-xs font-medium text-rose-600">
                                {errors.family_id}
                            </p>
                        )}
                    </div>
                </div>

                <div className="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <Link
                        href="/sub-families"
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
