import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Barcode, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import StockLayout from '@/layouts/StockLayout';

interface ProductOption {
    id: number;
    name: string;
    sku: string | null;
    product_type: string;
    selling_price: string | number | null;
    price: string | number | null;
}

interface SerialOption {
    id: number;
    product_id: number;
    warehouse_id: number | null;
    serial_number: string;
    imei: string | null;
}

interface SaleLineForm {
    product_id: string;
    product_serial_id: string;
    quantity: string;
    unit_price: string;
    discount_amount: string;
    tax_rate: string;
}

interface Props {
    customers: Array<{ id: number; name: string }>;
    warehouses: Array<{ id: number; name: string; code: string }>;
    products: ProductOption[];
    inStockSerials: SerialOption[];
}

export default function Create({ customers, warehouses, products, inStockSerials }: Props) {
    const [scanCode, setScanCode] = useState('');
    const [scanError, setScanError] = useState<string | null>(null);
    const defaultProduct = products[0];
    const defaultPrice = defaultProduct?.selling_price ?? defaultProduct?.price ?? '0';

    const { data, setData, post, processing, errors } = useForm({
        customer_id: customers[0] ? String(customers[0].id) : '',
        warehouse_id: warehouses[0] ? String(warehouses[0].id) : '',
        sale_date: new Date().toISOString().slice(0, 10),
        discount_amount: '0',
        notes: '',
        lines: [
            {
                product_id: defaultProduct ? String(defaultProduct.id) : '',
                product_serial_id: '',
                quantity: '1',
                unit_price: String(defaultPrice),
                discount_amount: '0',
                tax_rate: '0',
            },
        ] as SaleLineForm[],
    });

    const addLine = () => {
        setData('lines', [
            ...data.lines,
            {
                product_id: defaultProduct ? String(defaultProduct.id) : '',
                product_serial_id: '',
                quantity: '1',
                unit_price: String(defaultPrice),
                discount_amount: '0',
                tax_rate: '0',
            },
        ]);
    };

    const updateLine = (idx: number, key: keyof SaleLineForm, val: string) => {
        const next = [...data.lines];
        next[idx] = { ...next[idx], [key]: val };

        if (key === 'product_id') {
            const p = products.find((item) => String(item.id) === val);
            next[idx].unit_price = String(p?.selling_price ?? p?.price ?? '0');
            next[idx].product_serial_id = '';
            if (p?.product_type === 'serialized') next[idx].quantity = '1';
        }

        setData('lines', next);
    };

    const removeLine = (idx: number) => {
        if (data.lines.length <= 1) return;
        setData('lines', data.lines.filter((_, i) => i !== idx));
    };

    const subtotal = data.lines.reduce((acc, l) => {
        const net = Math.max(0, Number(l.quantity || 0) * Number(l.unit_price || 0) - Number(l.discount_amount || 0));
        return acc + net;
    }, 0);

    const taxTotal = data.lines.reduce((acc, l) => {
        const net = Math.max(0, Number(l.quantity || 0) * Number(l.unit_price || 0) - Number(l.discount_amount || 0));
        return acc + net * (Number(l.tax_rate || 0) / 100);
    }, 0);

    const total = Math.max(0, subtotal - Number(data.discount_amount || 0) + taxTotal);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/sales');
    };

    const handleBarcodeScan = async () => {
        const code = scanCode.trim();
        if (!code) return;
        setScanError(null);

        try {
            const res = await fetch(`/barcodes/lookup?code=${encodeURIComponent(code)}`);
            if (!res.ok) {
                setScanError('Code-barres introuvable.');
                return;
            }
            const json = (await res.json()) as {
                product?: { id: number; selling_price?: string | number | null; price?: string | number | null };
            };
            if (json.product?.id) {
                const pid = String(json.product.id);
                const existingIdx = data.lines.findIndex((l) => l.product_id === pid);
                if (existingIdx >= 0) {
                    const next = [...data.lines];
                    next[existingIdx].quantity = String(Number(next[existingIdx].quantity || 0) + 1);
                    setData('lines', next);
                } else {
                    setData('lines', [
                        ...data.lines,
                        {
                            product_id: pid,
                            product_serial_id: '',
                            quantity: '1',
                            unit_price: String(json.product.selling_price ?? json.product.price ?? '0'),
                            discount_amount: '0',
                            tax_rate: '0',
                        },
                    ]);
                }
                setScanCode('');
            }
        } catch {
            setScanError('Erreur lors du scan.');
        }
    };

    return (
        <StockLayout
            current="sales"
            title="Nouvelle vente commerciale"
            subtitle="Créée en brouillon — la déduction de stock (FEFO / S/N) s'effectue à la validation."
            actions={
                <Link href="/sales" className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title="Nouvelle vente" />

            <form onSubmit={submit} className="space-y-6">
                <div className="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs sm:grid-cols-3">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">Client *</label>
                        <select value={data.customer_id} onChange={(e) => setData('customer_id', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm">
                            {customers.map((c) => (
                                <option key={c.id} value={String(c.id)}>{c.name}</option>
                            ))}
                        </select>
                        {errors.customer_id && <p className="mt-1 text-xs text-rose-600">{errors.customer_id}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">Entrepôt d&apos;expédition *</label>
                        <select value={data.warehouse_id} onChange={(e) => setData('warehouse_id', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm">
                            {warehouses.map((w) => (
                                <option key={w.id} value={String(w.id)}>{w.name} ({w.code})</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">Date de vente *</label>
                        <input type="date" value={data.sale_date} onChange={(e) => setData('sale_date', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                </div>

                {/* Lines */}
                <div className="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-sm font-semibold text-slate-900">Lignes de vente</h2>
                        <div className="flex items-center gap-2">
                            <div className="flex items-center gap-1.5">
                                <Barcode className="h-4 w-4 text-slate-400" />
                                <input
                                    type="text"
                                    value={scanCode}
                                    onChange={(e) => setScanCode(e.target.value)}
                                    onKeyDown={(e) => {
                                        if (e.key === 'Enter') {
                                            e.preventDefault();
                                            handleBarcodeScan();
                                        }
                                    }}
                                    placeholder="Scanner code-barres..."
                                    className="w-48 rounded-lg border-slate-200 py-1 px-2.5 font-mono text-xs"
                                />
                                <button
                                    type="button"
                                    onClick={handleBarcodeScan}
                                    className="rounded-lg bg-slate-800 px-2.5 py-1 text-xs font-semibold text-white hover:bg-slate-700"
                                >
                                    OK
                                </button>
                            </div>
                            <button type="button" onClick={addLine} className="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                <Plus className="h-3.5 w-3.5" />
                                Ajouter une ligne
                            </button>
                        </div>
                    </div>
                    {scanError && <p className="text-xs text-rose-600">{scanError}</p>}

                    {data.lines.map((line, idx) => {
                        const prod = products.find((p) => String(p.id) === line.product_id);
                        const isSerialized = prod?.product_type === 'serialized';
                        const serialChoices = inStockSerials.filter(
                            (s) => String(s.product_id) === line.product_id && String(s.warehouse_id) === data.warehouse_id,
                        );

                        return (
                            <div key={idx} className="space-y-2 rounded-lg border border-slate-200 bg-slate-50/60 p-3.5">
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
                                    <div className="sm:col-span-4">
                                        <label className="mb-1 block text-xs font-medium text-slate-600">Produit / Service</label>
                                        <select value={line.product_id} onChange={(e) => updateLine(idx, 'product_id', e.target.value)} className="w-full rounded-lg border-slate-300 bg-white text-sm">
                                            {products.map((p) => (
                                                <option key={p.id} value={String(p.id)}>{p.name}</option>
                                            ))}
                                        </select>
                                    </div>
                                    <div className="sm:col-span-2">
                                        <label className="mb-1 block text-xs font-medium text-slate-600">Qté</label>
                                        <input type="number" step="0.0001" min="0.0001" readOnly={isSerialized} value={isSerialized ? '1' : line.quantity} onChange={(e) => updateLine(idx, 'quantity', e.target.value)} className="w-full rounded-lg border-slate-300 bg-white text-sm read-only:bg-slate-100" />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <label className="mb-1 block text-xs font-medium text-slate-600">Prix unit. (DA)</label>
                                        <input type="number" step="0.01" min="0" value={line.unit_price} onChange={(e) => updateLine(idx, 'unit_price', e.target.value)} className="w-full rounded-lg border-slate-300 bg-white text-sm" />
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

                                {isSerialized && (
                                    <select value={line.product_serial_id} onChange={(e) => updateLine(idx, 'product_serial_id', e.target.value)} className="w-full rounded-lg border-violet-200 bg-white font-mono text-xs">
                                        <option value="">-- Sélectionner S/N / IMEI en stock --</option>
                                        {serialChoices.map((s) => (
                                            <option key={s.id} value={String(s.id)}>
                                                {s.serial_number} {s.imei ? `(IMEI: ${s.imei})` : ''}
                                            </option>
                                        ))}
                                    </select>
                                )}
                            </div>
                        );
                    })}
                </div>

                {/* Totals */}
                <div className="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-600">Remise globale (DA)</label>
                        <input type="number" step="0.01" min="0" value={data.discount_amount} onChange={(e) => setData('discount_amount', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                    <div className="flex flex-col justify-end text-right">
                        <span className="text-xs text-slate-500">Total TTC</span>
                        <span className="text-2xl font-bold text-slate-900">
                            {total.toLocaleString('fr-DZ', { maximumFractionDigits: 2 })} DA
                        </span>
                    </div>
                </div>

                <div className="flex justify-end gap-3">
                    <Link href="/sales" className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Annuler
                    </Link>
                    <button type="submit" disabled={processing || customers.length === 0 || warehouses.length === 0} className="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50">
                        {processing ? 'Enregistrement...' : 'Enregistrer le brouillon'}
                    </button>
                </div>
            </form>
        </StockLayout>
    );
}
