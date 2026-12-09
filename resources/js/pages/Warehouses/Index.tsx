import { Head, Link, router, usePage } from '@inertiajs/react';
import { Pencil, Plus, Star, Trash2, Warehouse } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface WarehouseItem {
    id: number;
    name: string;
    code: string;
    address: string | null;
    is_default: boolean;
    is_active: boolean;
    balances_count: number;
    balances_sum_quantity: string | number | null;
}

interface Props {
    warehouses: {
        data: WarehouseItem[];
        total: number;
    };
}

export default function Index({ warehouses }: Props) {
    const pageProps = usePage().props as { errors?: Record<string, string> };
    const deleteError = pageProps.errors?.delete;

    const removeWarehouse = (id: number) => {
        if (!confirm('Supprimer cet entrepôt ?')) return;
        router.delete(`/warehouses/${id}`);
    };

    return (
        <StockLayout
            current="warehouses"
            title="Entrepôts"
            subtitle={`${warehouses.total} entrepôt(s) configuré(s)`}
            actions={
                <Link
                    href="/warehouses/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-slate-800"
                >
                    <Plus className="h-4 w-4" />
                    Nouvel entrepôt
                </Link>
            }
        >
            <Head title="Entrepôts" />

            <div className="space-y-4">
                {deleteError && (
                    <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        {deleteError}
                    </div>
                )}

                <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table className="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th className="px-4 py-3.5">Entrepôt</th>
                                <th className="px-4 py-3.5">Code</th>
                                <th className="px-4 py-3.5">Adresse</th>
                                <th className="px-4 py-3.5 text-right">Références</th>
                                <th className="px-4 py-3.5 text-right">Unités en stock</th>
                                <th className="px-4 py-3.5">Statut</th>
                                <th className="px-4 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {warehouses.data.map((w) => (
                                <tr key={w.id} className="hover:bg-slate-50/80">
                                    <td className="px-4 py-3.5">
                                        <div className="flex items-center gap-2 font-semibold text-slate-900">
                                            <Warehouse className="h-4 w-4 text-slate-400" />
                                            <span>{w.name}</span>
                                            {w.is_default && (
                                                <span className="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700">
                                                    <Star className="h-3 w-3 fill-amber-500 text-amber-500" />
                                                    Par défaut
                                                </span>
                                            )}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3.5">
                                        <span className="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-medium text-slate-700">
                                            {w.code}
                                        </span>
                                    </td>
                                    <td className="px-4 py-3.5 text-slate-600">
                                        {w.address ?? '—'}
                                    </td>
                                    <td className="px-4 py-3.5 text-right tabular-nums text-slate-700">
                                        {w.balances_count}
                                    </td>
                                    <td className="px-4 py-3.5 text-right font-semibold tabular-nums text-slate-900">
                                        {Number(w.balances_sum_quantity ?? 0).toLocaleString('fr-DZ', {
                                            maximumFractionDigits: 4,
                                        })}
                                    </td>
                                    <td className="px-4 py-3.5">
                                        <span
                                            className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                                w.is_active
                                                    ? 'bg-emerald-50 text-emerald-700'
                                                    : 'bg-slate-100 text-slate-500'
                                            }`}
                                        >
                                            {w.is_active ? 'Actif' : 'Inactif'}
                                        </span>
                                    </td>
                                    <td className="px-4 py-3.5 text-right">
                                        <div className="inline-flex items-center gap-1.5">
                                            <Link
                                                href={`/warehouses/${w.id}/edit`}
                                                className="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-slate-50"
                                                aria-label={`Modifier ${w.name}`}
                                            >
                                                <Pencil className="h-4 w-4" />
                                            </Link>
                                            <button
                                                type="button"
                                                onClick={() => removeWarehouse(w.id)}
                                                className="rounded-lg border border-slate-200 bg-white p-1.5 text-rose-600 hover:bg-rose-50"
                                                aria-label={`Supprimer ${w.name}`}
                                            >
                                                <Trash2 className="h-4 w-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {warehouses.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="px-6 py-12 text-center text-sm text-slate-500"
                                    >
                                        Aucun entrepôt enregistré. Créez votre premier entrepôt pour gérer vos stocks.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </StockLayout>
    );
}
