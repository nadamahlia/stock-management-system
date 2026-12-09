import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Ban, CheckCircle2, Printer } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface Props {
    purchase: {
        id: number;
        reference: string;
        status: 'draft' | 'validated' | 'cancelled';
        purchase_date: string;
        subtotal: string | number;
        discount_amount: string | number;
        tax_amount?: string | number;
        additional_costs: string | number;
        total_amount: string | number;
        paid_amount: string | number;
        supplier: { id: number; name: string };
        warehouse: { id: number; name: string };
        lines: Array<{
            id: number;
            quantity: string | number;
            unit_cost: string | number;
            discount_amount: string | number;
            line_total: string | number;
            product: { id: number; name: string; unit?: { symbol: string } | null };
        }>;
        payments: Array<{
            id: number;
            amount: string | number;
            payment_date: string;
            method: string;
            reference: string | null;
        }>;
    };
}

export default function Show({ purchase }: Props) {
    const fmt = (v: string | number) =>
        `${Number(v).toLocaleString('fr-DZ', { maximumFractionDigits: 2 })} DA`;

    const remaining = Math.max(0, Number(purchase.total_amount) - Number(purchase.paid_amount));

    const { data, setData, post, processing, reset } = useForm({
        amount: remaining > 0 ? String(remaining) : '',
        payment_date: new Date().toISOString().slice(0, 10),
        method: 'cash',
        reference: '',
    });

    const validateDoc = () => {
        if (!confirm('Valider cet achat et augmenter le stock physique ?')) return;
        router.post(`/purchases/${purchase.id}/validate`);
    };

    const cancelDoc = () => {
        if (!confirm('Annuler cet achat et régulariser le stock ?')) return;
        router.post(`/purchases/${purchase.id}/cancel`);
    };

    const submitPayment = (e: React.FormEvent) => {
        e.preventDefault();
        post(`/purchases/${purchase.id}/payments`, {
            onSuccess: () => reset('amount', 'reference'),
        });
    };

    return (
        <StockLayout
            current="purchases"
            title={`Achat ${purchase.reference}`}
            subtitle={`${purchase.supplier.name} · Entrepôt ${purchase.warehouse.name}`}
            actions={
                <div className="flex flex-wrap items-center gap-2 print:hidden">
                    <button
                        type="button"
                        onClick={() => window.print()}
                        className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        <Printer className="h-4 w-4" />
                        Imprimer
                    </button>
                    {purchase.status === 'draft' && (
                        <button
                            type="button"
                            onClick={validateDoc}
                            className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500"
                        >
                            <CheckCircle2 className="h-4 w-4" />
                            Valider &amp; Entrer en stock
                        </button>
                    )}
                    {purchase.status !== 'cancelled' && (
                        <button
                            type="button"
                            onClick={cancelDoc}
                            className="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2 text-sm font-medium text-rose-700 hover:bg-rose-100"
                        >
                            <Ban className="h-4 w-4" />
                            Annuler
                        </button>
                    )}
                    <Link href="/purchases" className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        <ArrowLeft className="h-4 w-4" />
                        Retour
                    </Link>
                </div>
            }
        >
            <Head title={`Achat ${purchase.reference}`} />

            <div className="space-y-6">
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <p className="text-xs text-slate-500">Statut</p>
                        <p className="mt-1 text-base font-bold text-slate-900">
                            {purchase.status === 'validated' ? 'Validé (stock reçu)' : purchase.status === 'cancelled' ? 'Annulé' : 'Brouillon'}
                        </p>
                    </div>
                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <p className="text-xs text-slate-500">Total achat</p>
                        <p className="mt-1 text-xl font-bold text-slate-900">{fmt(purchase.total_amount)}</p>
                    </div>
                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <p className="text-xs text-slate-500">Payé</p>
                        <p className="mt-1 text-xl font-bold text-emerald-700">{fmt(purchase.paid_amount)}</p>
                    </div>
                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <p className="text-xs text-slate-500">Reste à payer</p>
                        <p className={`mt-1 text-xl font-bold ${remaining > 0 ? 'text-rose-700' : 'text-slate-900'}`}>
                            {fmt(remaining)}
                        </p>
                    </div>
                </div>

                {/* Lines table */}
                <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table className="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th className="px-4 py-3">Produit</th>
                                <th className="px-4 py-3 text-right">Qté</th>
                                <th className="px-4 py-3 text-right">Coût unit.</th>
                                <th className="px-4 py-3 text-right">Total ligne</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {purchase.lines.map((l) => (
                                <tr key={l.id}>
                                    <td className="px-4 py-3 font-medium text-slate-900">{l.product.name}</td>
                                    <td className="px-4 py-3 text-right tabular-nums">{Number(l.quantity)} {l.product.unit?.symbol ?? ''}</td>
                                    <td className="px-4 py-3 text-right tabular-nums">{fmt(l.unit_cost)}</td>
                                    <td className="px-4 py-3 text-right font-semibold tabular-nums">{fmt(l.line_total)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {/* Payments */}
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <h2 className="mb-3 text-sm font-semibold text-slate-900">Paiements enregistrés</h2>
                        <div className="divide-y divide-slate-100 text-sm">
                            {purchase.payments.map((pay) => (
                                <div key={pay.id} className="flex items-center justify-between py-2">
                                    <span>{pay.payment_date.slice(0, 10)} · {pay.method}</span>
                                    <span className="font-semibold text-emerald-700">{fmt(pay.amount)}</span>
                                </div>
                            ))}
                            {purchase.payments.length === 0 && <p className="text-xs text-slate-500">Aucun paiement.</p>}
                        </div>
                    </div>

                    <form onSubmit={submitPayment} className="space-y-3 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <h2 className="text-sm font-semibold text-slate-900">Enregistrer un paiement fournisseur</h2>
                        <div className="grid grid-cols-2 gap-3">
                            <input type="number" step="0.01" min="0.01" value={data.amount} onChange={(e) => setData('amount', e.target.value)} placeholder="Montant (DA)" className="rounded-lg border-slate-300 text-sm" />
                            <input type="date" value={data.payment_date} onChange={(e) => setData('payment_date', e.target.value)} className="rounded-lg border-slate-300 text-sm" />
                        </div>
                        <div className="grid grid-cols-2 gap-3">
                            <select value={data.method} onChange={(e) => setData('method', e.target.value)} className="rounded-lg border-slate-300 text-sm">
                                <option value="cash">Espèces</option>
                                <option value="bank_transfer">Virement</option>
                                <option value="check">Chèque</option>
                                <option value="other">Autre</option>
                            </select>
                            <input type="text" value={data.reference} onChange={(e) => setData('reference', e.target.value)} placeholder="Référence" className="rounded-lg border-slate-300 text-sm" />
                        </div>
                        <button type="submit" disabled={processing || !data.amount} className="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-50">
                            Ajouter le paiement
                        </button>
                    </form>
                </div>
            </div>
        </StockLayout>
    );
}
