import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface ProductOption {
    id: number;
    name: string;
    sku: string | null;
    product_type: string;
    purchase_cost: string | number | null;
}

interface PurchaseLineForm {
    product_id: string;
    quantity: string;
    unit_cost: string;
    discount_amount: string;
    tax_rate: string;
    lot_number: string;
    expiration_date: string;
    serial_number: string;
    imei: string;
}

interface Props {
    suppliers: Array<{ id: number; name: string }>;
    warehouses: Array<{ id: number; name: string; code: string }>;
    products: ProductOption[];
}

export default function Create({ suppliers, warehouses, products }: Props) {
    const defaultProduct = products[0];

    const { data, setData, post, processing, errors } = useForm({
        supplier_id: suppliers[0] ? String(suppliers[0].id) : '',
        warehouse_id: warehouses[0] ? String(warehouses[0].id) : '',
        purchase_date: new Date().toISOString().slice(0, 10),
        discount_amount: '0',
        additional_costs: '0',
        notes: '',
        lines: [
            {
                product_id: defaultProduct ? String(defaultProduct.id) : '',
                quantity: '1',
                unit_cost: defaultProduct?.purchase_cost ? String(defaultProduct.purchase_cost) : '0',
                discount_amount: '0',
                tax_rate: '0',
                lot_number: '',
                expiration_date: '',
                serial_number: '',
                imei: '',
            },
        ] as PurchaseLineForm[],
    });

    const addLine = () => {
        setData('lines', [
            ...data.lines,
            {
                product_id: defaultProduct ? String(defaultProduct.id) : '',
                quantity: '1',
                unit_cost: defaultProduct?.purchase_cost ? String(defaultProduct.purchase_cost) : '0',
                discount_amount: '0',
                tax_rate: '0',
                lot_number: '',
                expiration_date: '',
                serial_number: '',
                imei: '',
            },
        ]);
    };

    const updateLine = (idx: number, key: keyof PurchaseLineForm, val: string) => {
        const next = [...data.lines];
        next[idx] = { ...next[idx], [key]: val };

        if (key === 'product_id') {
            const p = products.find((item) => String(item.id) === val);
            if (p?.purchase_cost) next[idx].unit_cost = String(p.purchase_cost);
        }

        setData('lines', next);
    };

    const removeLine = (idx: number) => {
        if (data.lines.length <= 1) return;
        setData('lines', data.lines.filter((_, i) => i !== idx));
    };

    const subtotal = data.lines.reduce((acc, l) => {
        const net = Math.max(0, Number(l.quantity || 0) * Number(l.unit_cost || 0) - Number(l.discount_amount || 0));
        return acc + net;
    }, 0);

    const taxTotal = data.lines.reduce((acc, l) => {
        const net = Math.max(0, Number(l.quantity || 0) * Number(l.unit_cost || 0) - Number(l.discount_amount || 0));
        return acc + net * (Number(l.tax_rate || 0) / 100);
    }, 0);

    const total = Math.max(0, subtotal - Number(data.discount_amount || 0) + taxTotal + Number(data.additional_costs || 0));

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/purchases');
    };

    return (
        <StockLayout
            current="purchases"
            title="Nouveau bon d'achat"
            subtitle="Créé en brouillon — le stock augmente uniquement après validation."
            actions={
                <Link href="/purchases" className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title="Nouvel achat" />

            <form onSubmit={submit} className="space-y-6">
                <div className="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs sm:grid-cols-3">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">Fournisseur *</label>
                        <select value={data.supplier_id} onChange={(e) => setData('supplier_id', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm">
                            {suppliers.map((s) => (
                                <option key={s.id} value={String(s.id)}>{s.name}</option>
                            ))}
                        </select>
                        {errors.supplier_id && <p className="mt-1 text-xs text-rose-600">{errors.supplier_id}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">Entrepôt de réception *</label>
                        <select value={data.warehouse_id} onChange={(e) => setData('warehouse_id', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm">
                            {warehouses.map((w) => (
                                <option key={w.id} value={String(w.id)}>{w.name} ({w.code})</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">Date d&apos;achat *</label>
                        <input type="date" value={data.purchase_date} onChange={(e) => setData('purchase_date', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                </div>

                {/* Lines */}
                <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-semibold text-slate-900">Lignes d&apos;achat</h2>
                        <button type="button" onClick={addLine} className="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            <Plus className="h-3.5 w-3.5" />
                            Ajouter une ligne
                        </button>
                    </div>

                    {data.lines.map((line, idx) => {
                        const prod = products.find((p) => String(p.id) === line.product_id);
                        const isBatch = prod?.product_type === 'batch';
                        const isSerialized = prod?.product_type === 'serialized';

                        return (
                            <div key={idx} className="space-y-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3.5">
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
                                    <div className="sm:col-span-4">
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
                                    <div className="sm:col-span-2">
                                        <label className="mb-1 block text-xs font-medium text-slate-600">Coût unit. (DA)</label>
                                        <input type="number" step="0.01" min="0" value={line.unit_cost} onChange={(e) => updateLine(idx, 'unit_cost', e.target.value)} className="w-full rounded-lg border-slate-300 bg-white text-sm" />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <label className="mb-1 block text-xs font-medium text-slate-600">Remise (DA)</label>
                                        <input type="number" step="0.01" min="0" value={line.discount_amount} onChange={(e) => updateLine(idx, 'discount_amount', e.target.value)} className="w-full rounded-lg border-slate-300 bg-white text-sm" />
                                    </div>
                                    <div className="sm:col-span-1">
                                        <label className="mb-1 block text-xs font-medium text-slate-600">TVA %</label>
                                        <input type="number" step="0.01" min="0" max="100" value={line.tax_rate} onChange={(e) => updateLine(idx, 'tax_rate', e.target.value)} className="w-full rounded-lg border-slate-300 bg-white text-sm" />
                                    </div>
                                    <div className="sm:col-span-1 text-right">
                                        <button type="button" onClick={() => removeLine(idx)} className="rounded-lg p-2 text-rose-600 hover:bg-rose-50">
                                            <Trash2 className="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>

                                {isBatch && (
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <input type="text" value={line.lot_number} onChange={(e) => updateLine(idx, 'lot_number', e.target.value)} placeholder="N° de lot" className="rounded-lg border-amber-200 bg-white text-xs" />
                                        <input type="date" value={line.expiration_date} onChange={(e) => updateLine(idx, 'expiration_date', e.target.value)} className="rounded-lg border-amber-200 bg-white text-xs" />
                                    </div>
                                )}

                                {isSerialized && (
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <input type="text" value={line.serial_number} onChange={(e) => updateLine(idx, 'serial_number', e.target.value)} placeholder="Numéro de série (S/N)" className="rounded-lg border-violet-200 bg-white font-mono text-xs" />
                                        <input type="text" value={line.imei} onChange={(e) => updateLine(idx, 'imei', e.target.value)} placeholder="IMEI (optionnel)" className="rounded-lg border-violet-200 bg-white font-mono text-xs" />
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </div>

                {/* Totals */}
                <div className="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs sm:grid-cols-3">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-600">Remise globale (DA)</label>
                        <input type="number" step="0.01" min="0" value={data.discount_amount} onChange={(e) => setData('discount_amount', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-600">Frais additionnels (transport, etc.)</label>
                        <input type="number" step="0.01" min="0" value={data.additional_costs} onChange={(e) => setData('additional_costs', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                    <div className="flex flex-col justify-end text-right">
                        <span className="text-xs text-slate-500">Total TTC</span>
                        <span className="text-2xl font-bold text-slate-900">
                            {total.toLocaleString('fr-DZ', { maximumFractionDigits: 2 })} DA
                        </span>
                    </div>
                </div>

                <div className="flex justify-end gap-3">
                    <Link href="/purchases" className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Annuler
                    </Link>
                    <button type="submit" disabled={processing || suppliers.length === 0 || warehouses.length === 0} className="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50">
                        {processing ? 'Enregistrement...' : 'Enregistrer le brouillon'}
                    </button>
                </div>
            </form>
        </StockLayout>
    );
}
