import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Barcode } from 'lucide-react';
import { useState } from 'react';
import StockLayout from '@/layouts/StockLayout';

interface WarehouseOption {
    id: number;
    name: string;
    code: string;
}

interface ProductOption {
    id: number;
    name: string;
    sku: string | null;
    product_type: string;
    purchase_cost: string | number | null;
    unit?: { symbol: string } | null;
}

interface InStockSerial {
    id: number;
    product_id: number;
    warehouse_id: number | null;
    serial_number: string;
    imei: string | null;
}

interface Props {
    warehouses: WarehouseOption[];
    products: ProductOption[];
    inStockSerials: InStockSerial[];
}

export default function Create({ warehouses, products, inStockSerials }: Props) {
    const [scanCode, setScanCode] = useState('');
    const [scanError, setScanError] = useState<string | null>(null);

    const { data, setData, post, processing, errors } = useForm({
        operation: 'entry' as 'entry' | 'exit' | 'adjustment' | 'transfer' | 'reserve' | 'release',
        warehouse_id: warehouses[0] ? String(warehouses[0].id) : '',
        target_warehouse_id: warehouses[1] ? String(warehouses[1].id) : '',
        product_id: products[0] ? String(products[0].id) : '',
        quantity: '1',
        unit_cost: '',
        reference: '',
        reason: '',
        allow_negative: false,
        lot_number: '',
        expiration_date: '',
        serial_number: '',
        imei: '',
        product_serial_id: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/stock');
    };

    const handleBarcodeLookup = async () => {
        const code = scanCode.trim();
        if (!code) return;
        setScanError(null);

        try {
            const res = await fetch(`/barcodes/lookup?code=${encodeURIComponent(code)}`);
            if (!res.ok) {
                setScanError('Code-barres introuvable.');
                return;
            }
            const json = (await res.json()) as { product?: { id: number } };
            if (json.product?.id) {
                setData('product_id', String(json.product.id));
                setData('product_serial_id', '');
                setScanCode('');
            }
        } catch {
            setScanError('Erreur lors du scan.');
        }
    };

    const selectedProduct = products.find(
        (p) => String(p.id) === data.product_id,
    );

    const isBatch = selectedProduct?.product_type === 'batch';
    const isSerialized = selectedProduct?.product_type === 'serialized';

    const availableSerials = inStockSerials.filter(
        (s) =>
            String(s.product_id) === data.product_id &&
            String(s.warehouse_id) === data.warehouse_id,
    );

    return (
        <StockLayout
            current="stock"
            title="Nouveau mouvement de stock"
            subtitle="Entrée, sortie (FEFO / série), ajustement ou transfert inter-entrepôts."
            actions={
                <Link
                    href="/stock"
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title="Nouveau mouvement de stock" />

            <form
                onSubmit={submit}
                className="mx-auto max-w-2xl space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-xs"
            >
                {/* Quick Barcode Scan */}
                <div className="rounded-lg border border-slate-200 bg-slate-50/70 p-3">
                    <div className="flex items-center gap-2">
                        <Barcode className="h-4 w-4 text-slate-500" />
                        <input
                            type="text"
                            value={scanCode}
                            onChange={(e) => setScanCode(e.target.value)}
                            onKeyDown={(e) => {
                                if (e.key === 'Enter') {
                                    e.preventDefault();
                                    handleBarcodeLookup();
                                }
                            }}
                            placeholder="Scanner un code-barres pour sélectionner le produit..."
                            className="flex-1 rounded-lg border-slate-300 bg-white py-1.5 px-3 font-mono text-xs"
                        />
                        <button
                            type="button"
                            onClick={handleBarcodeLookup}
                            className="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700"
                        >
                            Scanner
                        </button>
                    </div>
                    {scanError && <p className="mt-1 text-xs text-rose-600">{scanError}</p>}
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">
                            Type d&apos;opération
                        </label>
                        <select
                            value={data.operation}
                            onChange={(e) =>
                                setData(
                                    'operation',
                                    e.target.value as 'entry' | 'exit' | 'adjustment' | 'transfer' | 'reserve' | 'release',
                                )
                            }
                            className="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="entry">Entrée de stock (+)</option>
                            <option value="exit">Sortie de stock (-)</option>
                            <option value="adjustment">Ajustement (nouveau solde)</option>
                            <option value="transfer">Transfert inter-entrepôts</option>
                            <option value="reserve">Réserver du stock</option>
                            <option value="release">Libérer une réservation</option>
                        </select>
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">
                            Produit (physique)
                        </label>
                        <select
                            value={data.product_id}
                            onChange={(e) => {
                                setData('product_id', e.target.value);
                                setData('product_serial_id', '');
                            }}
                            className="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            {products.map((p) => (
                                <option key={p.id} value={String(p.id)}>
                                    {p.name} {p.sku ? `(${p.sku})` : ''}
                                </option>
                            ))}
                        </select>
                        {errors.product_id && (
                            <p className="mt-1 text-xs text-rose-600">{errors.product_id}</p>
                        )}
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">
                            {data.operation === 'transfer' ? 'Entrepôt source' : 'Entrepôt'}
                        </label>
                        <select
                            value={data.warehouse_id}
                            onChange={(e) => {
                                setData('warehouse_id', e.target.value);
                                setData('product_serial_id', '');
                            }}
                            className="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            {warehouses.map((w) => (
                                <option key={w.id} value={String(w.id)}>
                                    {w.name} ({w.code})
                                </option>
                            ))}
                        </select>
                        {errors.warehouse_id && (
                            <p className="mt-1 text-xs text-rose-600">{errors.warehouse_id}</p>
                        )}
                    </div>

                    {data.operation === 'transfer' && (
                        <div>
                            <label className="mb-1 block text-sm font-medium text-slate-700">
                                Entrepôt destination
                            </label>
                            <select
                                value={data.target_warehouse_id}
                                onChange={(e) => setData('target_warehouse_id', e.target.value)}
                                className="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {warehouses.map((w) => (
                                    <option key={w.id} value={String(w.id)}>
                                        {w.name} ({w.code})
                                    </option>
                                ))}
                            </select>
                            {errors.target_warehouse_id && (
                                <p className="mt-1 text-xs text-rose-600">
                                    {errors.target_warehouse_id}
                                </p>
                            )}
                        </div>
                    )}
                </div>

                {/* Batch / Lot fields on entry */}
                {isBatch && data.operation === 'entry' && (
                    <div className="grid grid-cols-1 gap-4 rounded-lg border border-amber-200 bg-amber-50/50 p-4 sm:grid-cols-2">
                        <div>
                            <label className="mb-1 block text-xs font-semibold text-amber-900">
                                Numéro de lot
                            </label>
                            <input
                                type="text"
                                value={data.lot_number}
                                onChange={(e) => setData('lot_number', e.target.value)}
                                placeholder="Ex : LOT-2026-A"
                                className="w-full rounded-lg border-amber-200 bg-white text-sm"
                            />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-semibold text-amber-900">
                                Date d&apos;expiration (FEFO)
                            </label>
                            <input
                                type="date"
                                value={data.expiration_date}
                                onChange={(e) => setData('expiration_date', e.target.value)}
                                className="w-full rounded-lg border-amber-200 bg-white text-sm"
                            />
                        </div>
                    </div>
                )}

                {isBatch && data.operation === 'exit' && (
                    <div className="rounded-lg border border-amber-200 bg-amber-50/50 px-4 py-3 text-xs text-amber-900">
                        Allocation <strong>FEFO</strong> automatique : la sortie prélèvera en priorité les lots dont la date d&apos;expiration est la plus proche.
                    </div>
                )}

                {/* Serialized fields on entry */}
                {isSerialized && data.operation === 'entry' && (
                    <div className="grid grid-cols-1 gap-4 rounded-lg border border-violet-200 bg-violet-50/50 p-4 sm:grid-cols-2">
                        <div>
                            <label className="mb-1 block text-xs font-semibold text-violet-900">
                                Numéro de série (S/N) *
                            </label>
                            <input
                                type="text"
                                value={data.serial_number}
                                onChange={(e) => {
                                    setData('serial_number', e.target.value);
                                    setData('quantity', '1');
                                }}
                                placeholder="Ex : SN-987654321"
                                className="w-full rounded-lg border-violet-200 bg-white font-mono text-sm"
                            />
                            {errors.serial_number && (
                                <p className="mt-1 text-xs text-rose-600">{errors.serial_number}</p>
                            )}
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-semibold text-violet-900">
                                IMEI (optionnel)
                            </label>
                            <input
                                type="text"
                                value={data.imei}
                                onChange={(e) => setData('imei', e.target.value)}
                                placeholder="15 chiffres"
                                className="w-full rounded-lg border-violet-200 bg-white font-mono text-sm"
                            />
                            {errors.imei && (
                                <p className="mt-1 text-xs text-rose-600">{errors.imei}</p>
                            )}
                        </div>
                    </div>
                )}

                {/* Serialized selector on exit / transfer */}
                {isSerialized && (data.operation === 'exit' || data.operation === 'transfer') && (
                    <div className="rounded-lg border border-violet-200 bg-violet-50/50 p-4">
                        <label className="mb-1 block text-xs font-semibold text-violet-900">
                            Sélectionner le numéro de série / IMEI *
                        </label>
                        <select
                            value={data.product_serial_id}
                            onChange={(e) => {
                                setData('product_serial_id', e.target.value);
                                setData('quantity', '1');
                            }}
                            className="w-full rounded-lg border-violet-200 bg-white font-mono text-sm"
                        >
                            <option value="">-- Choisir un n° de série en stock --</option>
                            {availableSerials.map((s) => (
                                <option key={s.id} value={String(s.id)}>
                                    {s.serial_number} {s.imei ? `(IMEI: ${s.imei})` : ''}
                                </option>
                            ))}
                        </select>
                        {errors.product_serial_id && (
                            <p className="mt-1 text-xs text-rose-600">{errors.product_serial_id}</p>
                        )}
                    </div>
                )}

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">
                            {data.operation === 'adjustment'
                                ? `Nouveau solde compté (${selectedProduct?.unit?.symbol ?? 'unité'})`
                                : `Quantité (${selectedProduct?.unit?.symbol ?? 'unité'})`}
                        </label>
                        <input
                            type="number"
                            step="0.0001"
                            value={isSerialized && data.operation !== 'adjustment' ? '1' : data.quantity}
                            readOnly={isSerialized && data.operation !== 'adjustment'}
                            onChange={(e) => setData('quantity', e.target.value)}
                            placeholder="Ex : 10"
                            className="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 read-only:bg-slate-100"
                        />
                        {errors.quantity && (
                            <p className="mt-1 text-xs text-rose-600">{errors.quantity}</p>
                        )}
                    </div>

                    {data.operation === 'entry' && (
                        <div>
                            <label className="mb-1 block text-sm font-medium text-slate-700">
                                Coût unitaire DZD (optionnel)
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                value={data.unit_cost}
                                onChange={(e) => setData('unit_cost', e.target.value)}
                                placeholder={
                                    selectedProduct?.purchase_cost
                                        ? String(selectedProduct.purchase_cost)
                                        : '0.00'
                                }
                                className="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                    )}
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">
                            Référence document (optionnel)
                        </label>
                        <input
                            type="text"
                            value={data.reference}
                            onChange={(e) => setData('reference', e.target.value)}
                            placeholder="Ex : BL-2026-001"
                            className="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">
                            Motif / Remarque
                        </label>
                        <input
                            type="text"
                            value={data.reason}
                            onChange={(e) => setData('reason', e.target.value)}
                            placeholder="Ex : Inventaire mensuel, réapprovisionnement..."
                            className="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                    </div>
                </div>

                {data.operation !== 'entry' && (
                    <label className="inline-flex items-center gap-2 text-xs text-slate-600">
                        <input
                            type="checkbox"
                            checked={data.allow_negative}
                            onChange={(e) => setData('allow_negative', e.target.checked)}
                            className="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        Autoriser exceptionnellement un solde négatif
                    </label>
                )}

                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4">
                    <Link
                        href="/stock"
                        className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Annuler
                    </Link>
                    <button
                        type="submit"
                        disabled={processing || warehouses.length === 0 || products.length === 0}
                        className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                    >
                        {processing ? 'Enregistrement...' : 'Valider le mouvement'}
                    </button>
                </div>
            </form>
        </StockLayout>
    );
}
