import { Head, Link } from '@inertiajs/react';
import { Eye, Plus } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface SaleRow {
    id: number;
    reference: string;
    status: 'draft' | 'validated' | 'cancelled';
    sale_date: string;
    total_amount: string | number;
    paid_amount: string | number;
    customer: { id: number; name: string };
    warehouse: { id: number; name: string };
}

export default function Index({ sales }: { sales: { data: SaleRow[]; total: number } }) {
    const fmt = (v: string | number) =>
        `${Number(v).toLocaleString('fr-DZ', { maximumFractionDigits: 2 })} DA`;

    return (
        <StockLayout
            current="sales"
            title="Ventes commerciales"
            subtitle={`${sales.total} document(s) de vente (séparé du marketplace)`}
            actions={
                <Link
                    href="/sales/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                >
                    <Plus className="h-4 w-4" />
                    Nouvelle vente
                </Link>
            }
        >
            <Head title="Ventes commerciales" />

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <table className="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th className="px-4 py-3.5">Référence</th>
                            <th className="px-4 py-3.5">Client</th>
                            <th className="px-4 py-3.5">Entrepôt</th>
                            <th className="px-4 py-3.5">Date</th>
                            <th className="px-4 py-3.5">Statut</th>
                            <th className="px-4 py-3.5 text-right">Total</th>
                            <th className="px-4 py-3.5 text-right">Encaissé</th>
                            <th className="px-4 py-3.5 text-right">Détails</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {sales.data.map((s) => (
                            <tr key={s.id} className="hover:bg-slate-50/80">
                                <td className="px-4 py-3.5 font-mono text-xs font-semibold text-slate-900">
                                    <Link href={`/sales/${s.id}`} className="hover:text-indigo-600">
                                        {s.reference}
                                    </Link>
                                </td>
                                <td className="px-4 py-3.5 font-medium text-slate-900">{s.customer.name}</td>
                                <td className="px-4 py-3.5 text-slate-600">{s.warehouse.name}</td>
                                <td className="px-4 py-3.5 text-slate-600">{s.sale_date.slice(0, 10)}</td>
                                <td className="px-4 py-3.5">
                                    <span
                                        className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                            s.status === 'validated'
                                                ? 'bg-emerald-50 text-emerald-700'
                                                : 'bg-amber-50 text-amber-700'
                                        }`}
                                    >
                                        {s.status === 'validated' ? 'Validée' : 'Brouillon'}
                                    </span>
                                </td>
                                <td className="px-4 py-3.5 text-right font-semibold tabular-nums">{fmt(s.total_amount)}</td>
                                <td className="px-4 py-3.5 text-right tabular-nums text-emerald-700">{fmt(s.paid_amount)}</td>
                                <td className="px-4 py-3.5 text-right">
                                    <Link href={`/sales/${s.id}`} className="inline-flex rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-slate-50">
                                        <Eye className="h-4 w-4" />
                                    </Link>
                                </td>
                            </tr>
                        ))}
                        {sales.data.length === 0 && (
                            <tr>
                                <td colSpan={8} className="px-6 py-12 text-center text-sm text-slate-500">
                                    Aucune vente commerciale enregistrée.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
        </StockLayout>
    );
}
