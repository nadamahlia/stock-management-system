import { Head, Link } from '@inertiajs/react';
import { Plus, RotateCcw } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface ReturnRow {
    id: number;
    reference: string;
    type: 'customer_return' | 'supplier_return';
    return_date: string;
    total_amount: string | number;
    reason: string | null;
    warehouse: { name: string };
    sale?: { reference: string; customer?: { name: string } | null } | null;
    purchase?: { reference: string; supplier?: { name: string } | null } | null;
}

export default function Index({ returns }: { returns: { data: ReturnRow[]; total: number } }) {
    const fmt = (v: string | number) =>
        `${Number(v).toLocaleString('fr-DZ', { maximumFractionDigits: 2 })} DA`;

    return (
        <StockLayout
            current="returns"
            title="Retours clients & fournisseurs"
            subtitle={`${returns.total} retour(s) enregistré(s)`}
            actions={
                <Link
                    href="/returns/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                >
                    <Plus className="h-4 w-4" />
                    Nouveau retour
                </Link>
            }
        >
            <Head title="Retours" />

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <table className="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th className="px-4 py-3.5">Référence</th>
                            <th className="px-4 py-3.5">Type</th>
                            <th className="px-4 py-3.5">Document / Tiers</th>
                            <th className="px-4 py-3.5">Entrepôt</th>
                            <th className="px-4 py-3.5">Date</th>
                            <th className="px-4 py-3.5 text-right">Montant</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {returns.data.map((r) => (
                            <tr key={r.id} className="hover:bg-slate-50/80">
                                <td className="px-4 py-3.5 font-mono text-xs font-semibold text-slate-900">
                                    <span className="inline-flex items-center gap-1.5">
                                        <RotateCcw className="h-3.5 w-3.5 text-slate-400" />
                                        {r.reference}
                                    </span>
                                </td>
                                <td className="px-4 py-3.5">
                                    <span
                                        className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                            r.type === 'customer_return'
                                                ? 'bg-emerald-50 text-emerald-700'
                                                : 'bg-amber-50 text-amber-700'
                                        }`}
                                    >
                                        {r.type === 'customer_return' ? 'Retour client (+stock)' : 'Retour fournisseur (-stock)'}
                                    </span>
                                </td>
                                <td className="px-4 py-3.5 text-xs text-slate-600">
                                    {r.sale ? `${r.sale.reference} (${r.sale.customer?.name ?? ''})` : ''}
                                    {r.purchase ? `${r.purchase.reference} (${r.purchase.supplier?.name ?? ''})` : ''}
                                    {!r.sale && !r.purchase && (r.reason ?? '—')}
                                </td>
                                <td className="px-4 py-3.5 text-slate-600">{r.warehouse.name}</td>
                                <td className="px-4 py-3.5 text-slate-600">{r.return_date.slice(0, 10)}</td>
                                <td className="px-4 py-3.5 text-right font-semibold tabular-nums">{fmt(r.total_amount)}</td>
                            </tr>
                        ))}
                        {returns.data.length === 0 && (
                            <tr>
                                <td colSpan={6} className="px-6 py-12 text-center text-sm text-slate-500">
                                    Aucun retour enregistré.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
        </StockLayout>
    );
}
