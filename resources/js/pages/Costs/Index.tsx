import { Head, Link, router } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface CostRow {
    id: number;
    title: string;
    category: string;
    nature: 'actual_expense' | 'estimated_loss';
    amount: string | number;
    incurred_date: string;
    reference: string | null;
}

interface Props {
    entries: {
        data: CostRow[];
        total: number;
    };
    categories: Record<string, string>;
    natures: Record<string, string>;
    summary: {
        actual_expenses: number;
        estimated_losses: number;
    };
    filters: {
        nature: string;
        category: string;
    };
}

export default function Index({ entries, categories, natures, summary, filters }: Props) {
    const fmt = (v: string | number) =>
        `${Number(v).toLocaleString('fr-DZ', { maximumFractionDigits: 2 })} DA`;

    const applyFilter = (key: string, value: string) => {
        router.get('/costs', { ...filters, [key]: value }, { preserveState: true, replace: true });
    };

    const removeEntry = (id: number) => {
        if (!confirm('Supprimer cette entrée ?')) return;
        router.delete(`/costs/${id}`);
    };

    return (
        <StockLayout
            current="costs"
            title="Coûts, Charges & Pertes estimées"
            subtitle="Distinction stricte entre dépenses financières réelles et pertes économiques estimées"
            actions={
                <Link
                    href="/costs/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                >
                    <Plus className="h-4 w-4" />
                    Nouvelle entrée
                </Link>
            }
        >
            <Head title="Coûts & Pertes" />

            <div className="space-y-4">
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <p className="text-xs text-slate-500">Dépenses financières réelles (impactent le résultat net)</p>
                        <p className="mt-1 text-2xl font-bold text-rose-700">{fmt(summary.actual_expenses)}</p>
                    </div>
                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <p className="text-xs text-slate-500">Pertes économiques estimées (commandes perdues, réputation...)</p>
                        <p className="mt-1 text-2xl font-bold text-amber-700">{fmt(summary.estimated_losses)}</p>
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <select
                        value={filters.nature}
                        onChange={(e) => applyFilter('nature', e.target.value)}
                        className="rounded-lg border-slate-200 bg-slate-50/70 py-1.5 pl-3 pr-8 text-sm text-slate-700"
                    >
                        <option value="">Toutes les natures</option>
                        {Object.entries(natures).map(([k, label]) => (
                            <option key={k} value={k}>{label}</option>
                        ))}
                    </select>

                    <select
                        value={filters.category}
                        onChange={(e) => applyFilter('category', e.target.value)}
                        className="rounded-lg border-slate-200 bg-slate-50/70 py-1.5 pl-3 pr-8 text-sm text-slate-700"
                    >
                        <option value="">Toutes les catégories</option>
                        {Object.entries(categories).map(([k, label]) => (
                            <option key={k} value={k}>{label}</option>
                        ))}
                    </select>
                </div>

                <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table className="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th className="px-4 py-3.5">Libellé</th>
                                <th className="px-4 py-3.5">Catégorie</th>
                                <th className="px-4 py-3.5">Nature</th>
                                <th className="px-4 py-3.5">Date</th>
                                <th className="px-4 py-3.5 text-right">Montant (DA)</th>
                                <th className="px-4 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {entries.data.map((e) => (
                                <tr key={e.id} className="hover:bg-slate-50/80">
                                    <td className="px-4 py-3 font-medium text-slate-900">
                                        {e.title}
                                        {e.reference && <span className="ml-2 font-mono text-xs text-slate-400">({e.reference})</span>}
                                    </td>
                                    <td className="px-4 py-3 text-xs text-slate-600">
                                        {categories[e.category] ?? e.category}
                                    </td>
                                    <td className="px-4 py-3">
                                        <span
                                            className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                                e.nature === 'actual_expense'
                                                    ? 'bg-rose-50 text-rose-700'
                                                    : 'bg-amber-50 text-amber-700'
                                            }`}
                                        >
                                            {e.nature === 'actual_expense' ? 'Dépense réelle' : 'Perte estimée'}
                                        </span>
                                    </td>
                                    <td className="px-4 py-3 text-slate-600">{e.incurred_date.slice(0, 10)}</td>
                                    <td className="px-4 py-3 text-right font-semibold tabular-nums text-slate-900">
                                        {fmt(e.amount)}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <button
                                            type="button"
                                            onClick={() => removeEntry(e.id)}
                                            className="rounded-lg border border-slate-200 bg-white p-1.5 text-rose-600 hover:bg-rose-50"
                                        >
                                            <Trash2 className="h-4 w-4" />
                                        </button>
                                    </td>
                                </tr>
                            ))}
                            {entries.data.length === 0 && (
                                <tr>
                                    <td colSpan={6} className="px-6 py-12 text-center text-sm text-slate-500">
                                        Aucune charge ou perte enregistrée.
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
