import { Head, Link, router, usePage } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface Unit {
    id: number;
    name: string;
    symbol: string;
    allows_decimal: boolean;
    is_active: boolean;
    products_count: number;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    units: {
        data: Unit[];
        links: PaginationLink[];
    };
}

export default function Index({ units }: Props) {
    const { errors } = usePage().props;

    const deleteUnit = (id: number) => {
        if (confirm('Voulez-vous vraiment supprimer cette unité ?')) {
            router.delete(`/units/${id}`);
        }
    };

    return (
        <StockLayout
            current="units"
            title="Unités de mesure"
            subtitle="Définissez les unités de gestion du stock (pièce, mètre, kilogramme, litre)."
            actions={
                <Link
                    href="/units/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-slate-800"
                >
                    <Plus className="h-4 w-4" />
                    Nouvelle unité
                </Link>
            }
        >
            <Head title="Unités de mesure" />

            <div className="space-y-4">
                {errors.delete && (
                    <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
                        {errors.delete}
                    </div>
                )}

                <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    <div className="overflow-x-auto">
                        <table className="w-full border-collapse text-left text-sm">
                            <thead>
                                <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    <th className="px-4 py-3.5">ID</th>
                                    <th className="px-4 py-3.5">Nom</th>
                                    <th className="px-4 py-3.5">Symbole</th>
                                    <th className="px-4 py-3.5">Précision</th>
                                    <th className="px-4 py-3.5">Produits</th>
                                    <th className="px-4 py-3.5">Statut</th>
                                    <th className="px-4 py-3.5 text-right">
                                        Actions
                                    </th>
                                </tr>
                            </thead>

                            <tbody className="divide-y divide-slate-100">
                                {units.data.length > 0 ? (
                                    units.data.map((unit) => (
                                        <tr
                                            key={unit.id}
                                            className="transition-colors hover:bg-slate-50/80"
                                        >
                                            <td className="px-4 py-3.5 text-slate-500">
                                                #{unit.id}
                                            </td>
                                            <td className="px-4 py-3.5 font-semibold text-slate-900">
                                                {unit.name}
                                            </td>
                                            <td className="px-4 py-3.5">
                                                <span className="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-medium text-slate-700">
                                                    {unit.symbol}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3.5">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                                        unit.allows_decimal
                                                            ? 'bg-sky-50 text-sky-700'
                                                            : 'bg-slate-100 text-slate-600'
                                                    }`}
                                                >
                                                    {unit.allows_decimal
                                                        ? 'Décimale'
                                                        : 'Entière'}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3.5 tabular-nums text-slate-600">
                                                {unit.products_count}
                                            </td>
                                            <td className="px-4 py-3.5">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                                        unit.is_active
                                                            ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'
                                                            : 'bg-slate-100 text-slate-600'
                                                    }`}
                                                >
                                                    {unit.is_active
                                                        ? 'Active'
                                                        : 'Inactive'}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3.5 text-right">
                                                <div className="inline-flex items-center gap-2">
                                                    <Link
                                                        href={`/units/${unit.id}/edit`}
                                                        className="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
                                                        Modifier
                                                    </Link>
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            deleteUnit(unit.id)
                                                        }
                                                        className="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50"
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                        Supprimer
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="px-6 py-12 text-center text-sm text-slate-500"
                                        >
                                            Aucune unité pour le moment.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {units.links.length > 3 && (
                        <div className="flex flex-wrap justify-end gap-1.5 border-t border-slate-200 bg-slate-50/50 px-4 py-3">
                            {units.links.map((link, index) => (
                                <button
                                    key={index}
                                    type="button"
                                    disabled={!link.url}
                                    onClick={() =>
                                        link.url && router.get(link.url)
                                    }
                                    className={`rounded-lg px-3 py-1.5 text-xs font-medium transition ${
                                        link.active
                                            ? 'bg-slate-900 text-white'
                                            : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                    } ${!link.url ? 'cursor-not-allowed opacity-45' : ''}`}
                                >
                                    {link.label
                                        .replace(/&laquo;/g, '‹')
                                        .replace(/&raquo;/g, '›')}
                                </button>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </StockLayout>
    );
}
