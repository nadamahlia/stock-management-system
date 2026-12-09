import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface Props {
    warehouses: Array<{ id: number; name: string; code: string }>;
    products: Array<{
        id: number;
        name: string;
        selling_price: string | number | null;
        purchase_cost: string | number | null;
    }>;
    sales: Array<{ id: number; reference: string; customer?: { name: string } | null }>;
    purchases: Array<{ id: number; reference: string; supplier?: { name: string } | null }>;
}

export default function Create({ warehouses, products, sales, purchases }: Props) {
    const defaultProduct = products[0];

    const { data, setData, post, processing, errors } = useForm({
        type: 'customer_return' as 'customer_return' | 'supplier_return',
        warehouse_id: warehouses[0] ? String(warehouses[0].id) : '',
        sale_id: '',
        purchase_id: '',
        return_date: new Date().toISOString().slice(0, 10),
        reason: '',
        lines: [
            {
                product_id: defaultProduct ? String(defaultProduct.id) : '',
                quantity: '1',
                unit_price: String(defaultProduct?.selling_price ?? 0),
            },
        ],
    });

    const addLine = () => {
        setData('lines', [
            ...data.lines,
            {
                product_id: defaultProduct ? String(defaultProduct.id) : '',
                quantity: '1',
                unit_price: String(defaultProduct?.selling_price ?? 0),
            },
        ]);
    };

    const updateLine = (idx: number, key: 'product_id' | 'quantity' | 'unit_price', val: string) => {
        const next = [...data.lines];
        next[idx] = { ...next[idx], [key]: val };
        setData('lines', next);
    };

    const removeLine = (idx: number) => {
        if (data.lines.length <= 1) return;
        setData('lines', data.lines.filter((_, i) => i !== idx));
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/returns');
    };

    return (
        <StockLayout
            current="returns"
            title="Nouveau retour"
            subtitle="Un retour client réintègre le stock ; un retour fournisseur déduit le stock."
            actions={
                <Link href="/returns" className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title="Nouveau retour" />

            <form onSubmit={submit} className="space-y-6">
                <div className="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs sm:grid-cols-4">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">Type *</label>
                        <select value={data.type} onChange={(e) => setData('type', e.target.value as 'customer_return' | 'supplier_return')} className="w-full rounded-lg border-slate-300 text-sm">
                            <option value="customer_return">Retour client (+stock)</option>
                            <option value="supplier_return">Retour fournisseur (-stock)</option>
                        </select>
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">Entrepôt *</label>
                        <select value={data.warehouse_id} onChange={(e) => setData('warehouse_id', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm">
                            {warehouses.map((w) => (
                                <option key={w.id} value={String(w.id)}>{w.name} ({w.code})</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            {data.type === 'customer_return' ? 'Vente associée (optionnel)' : 'Achat associé (optionnel)'}
                        </label>
                        {data.type === 'customer_return' ? (
                            <select value={data.sale_id} onChange={(e) => setData('sale_id', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm">
                                <option value="">-- Aucune --</option>
                                {sales.map((s) => (
                                    <option key={s.id} value={String(s.id)}>{s.reference} ({s.customer?.name})</option>
                                ))}
                            </select>
                        ) : (
                            <select value={data.purchase_id} onChange={(e) => setData('purchase_id', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm">
                                <option value="">-- Aucun --</option>
                                {purchases.map((p) => (
                                    <option key={p.id} value={String(p.id)}>{p.reference} ({p.supplier?.name})</option>
                                ))}
                            </select>
                        )}
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">Date *</label>
                        <input type="date" value={data.return_date} onChange={(e) => setData('return_date', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                </div>

                <div className="space-y-3 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-semibold text-slate-900">Articles retournés</h2>
                        <button type="button" onClick={addLine} className="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                            <Plus className="h-3.5 w-3.5" />
                            Ajouter
                        </button>
                    </div>

                    {data.lines.map((line, idx) => (
                        <div key={idx} className="grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3 sm:grid-cols-12 sm:items-end">
                            <div className="sm:col-span-6">
                                <label className="mb-1 block text-xs font-medium text-slate-600">Produit</label>
                                <select value={line.product_id} onChange={(e) => updateLine(idx, 'product_id', e.target.value)} className="w-full rounded-lg border-slate-300 bg-white text-sm">
                                    {products.map((p) => (
                                        <option key={p.id} value={String(p.id)}>{p.name}</option>
                                    ))}
                                </select>
                            </div>
                            <div className="sm:col-span-2">
                                <label className="mb-1 block text-xs font-medium text-slate-600">Qté</label>
                                <input type="number" step="0.0001" min="0.0001" value={line.quantity} onChange={(e) => updateLine(idx, 'quantity', e.target.value)} className="w-full rounded-lg border-slate-300 bg-white text-sm" />
                            </div>
                            <div className="sm:col-span-3">
                                <label className="mb-1 block text-xs font-medium text-slate-600">Prix unit. (DA)</label>
                                <input type="number" step="0.01" min="0" value={line.unit_price} onChange={(e) => updateLine(idx, 'unit_price', e.target.value)} className="w-full rounded-lg border-slate-300 bg-white text-sm" />
                            </div>
                            <div className="sm:col-span-1 text-right">
                                <button type="button" onClick={() => removeLine(idx)} className="rounded-lg p-2 text-rose-600 hover:bg-rose-50">
                                    <Trash2 className="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    ))}
                    {errors['lines.0.quantity'] && <p className="text-xs text-rose-600">{errors['lines.0.quantity']}</p>}
                </div>

                <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <label className="mb-1 block text-xs font-medium text-slate-600">Motif du retour</label>
                    <input type="text" value={data.reason} onChange={(e) => setData('reason', e.target.value)} placeholder="Ex : Article défectueux, erreur de commande..." className="w-full rounded-lg border-slate-300 text-sm" />
                </div>

                <div className="flex justify-end gap-3">
                    <Link href="/returns" className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700">
                        Annuler
                    </Link>
                    <button type="submit" disabled={processing} className="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50">
                        {processing ? 'Enregistrement...' : 'Valider le retour'}
                    </button>
                </div>
            </form>
        </StockLayout>
    );
}
