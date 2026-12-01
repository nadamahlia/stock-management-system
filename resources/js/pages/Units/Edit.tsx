import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface Unit {
    id: number;
    name: string;
    symbol: string;
    allows_decimal: boolean;
    is_active: boolean;
}

interface Props {
    unit: Unit;
}

export default function Edit({ unit }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        name: unit.name,
        symbol: unit.symbol,
        allows_decimal: unit.allows_decimal,
        is_active: unit.is_active,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(`/units/${unit.id}`);
    };

    return (
        <StockLayout
            current="units"
            title={`Modifier : ${unit.name}`}
            actions={
                <Link
                    href="/units"
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title="Modifier une unité" />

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
                            Nom de l'unité *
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
                            htmlFor="symbol"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Symbole *
                        </label>
                        <input
                            id="symbol"
                            type="text"
                            value={data.symbol}
                            onChange={(e) => setData('symbol', e.target.value)}
                            required
                            maxLength={20}
                            className="mt-1.5 block w-full rounded-lg border-slate-300 px-3 py-2 font-mono text-sm shadow-2xs focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        {errors.symbol && (
                            <p className="mt-1 text-xs font-medium text-rose-600">
                                {errors.symbol}
                            </p>
                        )}
                    </div>

                    <label className="flex cursor-pointer items-center gap-2.5 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            checked={data.allows_decimal}
                            onChange={(e) =>
                                setData('allows_decimal', e.target.checked)
                            }
                            className="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span>
                            Autoriser les quantités décimales (vrac / mesuré)
                        </span>
                    </label>

                    <label className="flex cursor-pointer items-center gap-2.5 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            checked={data.is_active}
                            onChange={(e) =>
                                setData('is_active', e.target.checked)
                            }
                            className="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span>Unité active</span>
                    </label>
                </div>

                <div className="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <Link
                        href="/units"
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
