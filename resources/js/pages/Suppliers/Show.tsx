import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface Props {
    supplier: {
        id: number;
        name: string;
        company_name: string | null;
        phone: string | null;
        email: string | null;
        address: string | null;
        tax_id: string | null;
    };
    purchases: Array<{
        id: number;
        reference: string;
        status: string;
        purchase_date: string;
        total_amount: string | number;
        paid_amount: string | number;
    }>;
    payments: Array<{
        id: number;
        amount: string | number;
        payment_date: string;
        method: string;
        reference: string | null;
        purchase?: { id: number; reference: string } | null;
    }>;
    summary: {
        total_purchased: number;
        total_paid: number;
        balance_due: number;
    };
}

export default function Show({ supplier, purchases, payments, summary }: Props) {
    const fmt = (v: string | number) =>
        `${Number(v).toLocaleString('fr-DZ', { maximumFractionDigits: 2 })} DA`;

    return (
        <StockLayout
            current="suppliers"
            title={supplier.name}
            subtitle={supplier.company_name ?? 'Fiche fournisseur'}
            actions={
                <Link href="/suppliers" className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title={supplier.name} />

            <div className="space-y-6">
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <p className="text-xs text-slate-500">Total achats validés</p>
                        <p className="mt-1 text-xl font-bold text-slate-900">{fmt(summary.total_purchased)}</p>
                    </div>
                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <p className="text-xs text-slate-500">Total payé</p>
                        <p className="mt-1 text-xl font-bold text-emerald-700">{fmt(summary.total_paid)}</p>
                    </div>
                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <p className="text-xs text-slate-500">Dette fournisseur</p>
                        <p className={`mt-1 text-xl font-bold ${summary.balance_due > 0 ? 'text-rose-700' : 'text-slate-900'}`}>
                            {fmt(summary.balance_due)}
                        </p>
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <h2 className="mb-3 text-sm font-semibold text-slate-900">Historique des achats</h2>
                        <div className="divide-y divide-slate-100 text-sm">
                            {purchases.map((p) => (
                                <div key={p.id} className="flex items-center justify-between py-2.5">
                                    <div>
                                        <Link href={`/purchases/${p.id}`} className="font-mono font-semibold text-indigo-600 hover:underline">
                                            {p.reference}
                                        </Link>
                                        <p className="text-xs text-slate-500">{p.purchase_date.slice(0, 10)} · {p.status}</p>
                                    </div>
                                    <div className="text-right font-semibold tabular-nums">{fmt(p.total_amount)}</div>
                                </div>
                            ))}
                            {purchases.length === 0 && <p className="py-4 text-xs text-slate-500">Aucun achat.</p>}
                        </div>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <h2 className="mb-3 text-sm font-semibold text-slate-900">Historique des paiements</h2>
                        <div className="divide-y divide-slate-100 text-sm">
                            {payments.map((pay) => (
                                <div key={pay.id} className="flex items-center justify-between py-2.5">
                                    <div>
                                        <span className="font-medium text-slate-900">{pay.payment_date.slice(0, 10)}</span>
                                        <p className="text-xs text-slate-500">{pay.method}{pay.purchase ? ` · ${pay.purchase.reference}` : ''}</p>
                                    </div>
                                    <div className="font-semibold tabular-nums text-emerald-700">{fmt(pay.amount)}</div>
                                </div>
                            ))}
                            {payments.length === 0 && <p className="py-4 text-xs text-slate-500">Aucun paiement.</p>}
                        </div>
                    </div>
                </div>
            </div>
        </StockLayout>
    );
}
