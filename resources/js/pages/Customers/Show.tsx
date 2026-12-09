import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface Props {
    customer: {
        id: number;
        name: string;
        company_name: string | null;
        phone: string | null;
        email: string | null;
        address: string | null;
        tax_id: string | null;
    };
    sales: Array<{
        id: number;
        reference: string;
        status: string;
        sale_date: string;
        total_amount: string | number;
        paid_amount: string | number;
    }>;
    payments: Array<{
        id: number;
        amount: string | number;
        payment_date: string;
        method: string;
        reference: string | null;
        sale?: { id: number; reference: string } | null;
    }>;
    summary: {
        total_sold: number;
        total_paid: number;
        balance_due: number;
    };
}

export default function Show({ customer, sales, payments, summary }: Props) {
    const fmt = (v: string | number) =>
        `${Number(v).toLocaleString('fr-DZ', { maximumFractionDigits: 2 })} DA`;

    return (
        <StockLayout
            current="customers"
            title={customer.name}
            subtitle={customer.company_name ?? 'Fiche client'}
            actions={
                <Link href="/customers" className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title={customer.name} />

            <div className="space-y-6">
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <p className="text-xs text-slate-500">Total ventes validées</p>
                        <p className="mt-1 text-xl font-bold text-slate-900">{fmt(summary.total_sold)}</p>
                    </div>
                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <p className="text-xs text-slate-500">Total encaissé</p>
                        <p className="mt-1 text-xl font-bold text-emerald-700">{fmt(summary.total_paid)}</p>
                    </div>
                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <p className="text-xs text-slate-500">Dette client (à recevoir)</p>
                        <p className={`mt-1 text-xl font-bold ${summary.balance_due > 0 ? 'text-amber-700' : 'text-slate-900'}`}>
                            {fmt(summary.balance_due)}
                        </p>
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <h2 className="mb-3 text-sm font-semibold text-slate-900">Historique des ventes</h2>
                        <div className="divide-y divide-slate-100 text-sm">
                            {sales.map((s) => (
                                <div key={s.id} className="flex items-center justify-between py-2.5">
                                    <div>
                                        <Link href={`/sales/${s.id}`} className="font-mono font-semibold text-indigo-600 hover:underline">
                                            {s.reference}
                                        </Link>
                                        <p className="text-xs text-slate-500">{s.sale_date.slice(0, 10)} · {s.status}</p>
                                    </div>
                                    <div className="text-right font-semibold tabular-nums">{fmt(s.total_amount)}</div>
                                </div>
                            ))}
                            {sales.length === 0 && <p className="py-4 text-xs text-slate-500">Aucune vente.</p>}
                        </div>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <h2 className="mb-3 text-sm font-semibold text-slate-900">Historique des paiements</h2>
                        <div className="divide-y divide-slate-100 text-sm">
                            {payments.map((pay) => (
                                <div key={pay.id} className="flex items-center justify-between py-2.5">
                                    <div>
                                        <span className="font-medium text-slate-900">{pay.payment_date.slice(0, 10)}</span>
                                        <p className="text-xs text-slate-500">{pay.method}{pay.sale ? ` · ${pay.sale.reference}` : ''}</p>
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
