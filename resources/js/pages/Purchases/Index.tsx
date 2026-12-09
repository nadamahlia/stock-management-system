import { Head, Link } from '@inertiajs/react';
import { Eye, Plus } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface PurchaseRow {
    id: number;
    reference: string;
    status: 'draft' | 'validated' | 'cancelled';
    purchase_date: string;
    total_amount: string | number;
    paid_amount: string | number;
    supplier: { id: number; name: string };
    warehouse: { id: number; name: string };
}

export default function Index({ purchases }: { purchases: { data: PurchaseRow[]; total: number } }) {
    const fmt = (v: string | number) =>
        `${Number(v).toLocaleString('fr-DZ', { maximumFractionDigits: 2 })} DA`;

    return (
        <StockLayout
            current="purchases"
            title="Achats fournisseurs"
            subtitle={`${purchases.total} document(s) d'achat`}
            actions={
                <Link
                    href="/purchases/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                >
                    <Plus className="h-4 w-4" />
                    Nouvel achat
                </Link>
            }
        >
            <Head title="Achats" />

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <table className="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th className="px-4 py-3.5">Référence</th>
                            <th className="px-4 py-3.5">Fournisseur</th>
                            <th className="px-4 py-3.5">Entrepôt</th>
                            <th className="px-4 py-3.5">Date</th>
                            <th className="px-4 py-3.5">Statut</th>
                            <th className="px-4 py-3.5 text-right">Total</th>
                            <th className="px-4 py-3.5 text-right">Payé</th>
                            <th className="px-4 py-3.5 text-right">Détails</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {purchases.data.map((p) => (
                            <tr key={p.id} className="hover:bg-slate-50/80">
                                <td className="px-4 py-3.5 font-mono text-xs font-semibold text-slate-900">
                                    <Link href={`/purchases/${p.id}`} className="hover:text-indigo-600">
                                        {p.reference}
                                    </Link>
                                </td>
                                <td className="px-4 py-3.5 font-medium text-slate-900">{p.supplier.name}</td>
                                <td className="px-4 py-3.5 text-slate-600">{p.warehouse.name}</td>
                                <td className="px-4 py-3.5 text-slate-600">{p.purchase_date.slice(0, 10)}</td>
                                <td className="px-4 py-3.5">
                                    <span
                                        className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                            p.status === 'validated'
                                                ? 'bg-emerald-50 text-emerald-700'
                                                : 'bg-amber-50 text-amber-700'
                                        }`}
                                    >
                                        {p.status === 'validated' ? 'Validé' : 'Brouillon'}
                                    </span>
                                </td>
                                <td className="px-4 py-3.5 text-right font-semibold tabular-nums">{fmt(p.total_amount)}</td>
                                <td className="px-4 py-3.5 text-right tabular-nums text-emerald-700">{fmt(p.paid_amount)}</td>
                                <td className="px-4 py-3.5 text-right">
                                    <Link href={`/purchases/${p.id}`} className="inline-flex rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-slate-50">
                                        <Eye className="h-4 w-4" />
                                    </Link>
                                </td>
                            </tr>
                        ))}
                        {purchases.data.length === 0 && (
                            <tr>
                                <td colSpan={8} className="px-6 py-12 text-center text-sm text-slate-500">
                                    Aucun bon d&apos;achat enregistré.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
        </StockLayout>
    );
}
