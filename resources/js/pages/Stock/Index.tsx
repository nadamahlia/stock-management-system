import { Head, Link, router } from '@inertiajs/react';
import { ArrowDownLeft, ArrowLeftRight, ArrowUpRight, Plus, Sliders } from 'lucide-react';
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
}

interface StockBalanceRow {
    id: number;
    quantity: string | number;
    reserved_quantity: string | number;
    warehouse: WarehouseOption;
    product: ProductOption & { unit?: { symbol: string } | null };
}

interface StockMovementRow {
    id: number;
    type: 'entry' | 'exit' | 'adjustment' | 'transfer_out' | 'transfer_in' | 'reserve' | 'release';
    quantity: string | number;
    quantity_before: string | number;
    quantity_after: string | number;
    unit_cost: string | number | null;
    reference: string | null;
    reason: string | null;
    created_at: string;
    warehouse: WarehouseOption;
    target_warehouse: WarehouseOption | null;
    product: ProductOption & { unit?: { symbol: string } | null };
    user: { id: number; name: string } | null;
}

interface Props {
    movements: {
        data: StockMovementRow[];
        total: number;
    };
    balances: StockBalanceRow[];
    warehouses: WarehouseOption[];
    products: ProductOption[];
    filters: {
        warehouse_id: string;
        product_id: string;
        type: string;
    };
}

const typeMeta: Record<
    StockMovementRow['type'],
    { label: string; badge: string }
> = {
    entry: { label: 'Entrée', badge: 'bg-emerald-50 text-emerald-700' },
    exit: { label: 'Sortie', badge: 'bg-rose-50 text-rose-700' },
    adjustment: { label: 'Ajustement', badge: 'bg-amber-50 text-amber-700' },
    transfer_out: { label: 'Transfert (-)', badge: 'bg-sky-50 text-sky-700' },
    transfer_in: { label: 'Transfert (+)', badge: 'bg-indigo-50 text-indigo-700' },
    reserve: { label: 'Réservation', badge: 'bg-violet-50 text-violet-700' },
    release: { label: 'Libération', badge: 'bg-teal-50 text-teal-700' },
};

export default function Index({
    movements,
    balances,
    warehouses,
    products,
    filters,
}: Props) {
    const [tab, setTab] = useState<'movements' | 'balances'>('movements');

    const applyFilter = (key: string, value: string) => {
        router.get(
            '/stock',
            { ...filters, [key]: value },
            { preserveState: true, replace: true },
        );
    };

    const fmtQty = (val: string | number) =>
        Number(val).toLocaleString('fr-DZ', { maximumFractionDigits: 4 });

    return (
        <StockLayout
            current="stock"
            title="Mouvements & Soldes de stock"
            subtitle="Journal auditable des opérations de stock par entrepôt"
            actions={
                <Link
                    href="/stock/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-slate-800"
                >
                    <Plus className="h-4 w-4" />
                    Nouveau mouvement
                </Link>
            }
        >
            <Head title="Stock & Mouvements" />

            <div className="space-y-4">
                {/* Filter & Tab Bar */}
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <div className="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1">
                        <button
                            type="button"
                            onClick={() => setTab('movements')}
                            className={`rounded-md px-3 py-1.5 text-xs font-semibold transition ${
                                tab === 'movements'
                                    ? 'bg-white text-slate-900 shadow-xs'
                                    : 'text-slate-600 hover:text-slate-900'
                            }`}
                        >
                            Historique ({movements.total})
                        </button>
                        <button
                            type="button"
                            onClick={() => setTab('balances')}
                            className={`rounded-md px-3 py-1.5 text-xs font-semibold transition ${
                                tab === 'balances'
                                    ? 'bg-white text-slate-900 shadow-xs'
                                    : 'text-slate-600 hover:text-slate-900'
                            }`}
                        >
                            Soldes ({balances.length})
                        </button>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <select
                            value={filters.warehouse_id}
                            onChange={(e) => applyFilter('warehouse_id', e.target.value)}
                            className="rounded-lg border-slate-200 bg-slate-50/70 py-1.5 pl-3 pr-8 text-sm text-slate-700"
                        >
                            <option value="">Tous les entrepôts</option>
                            {warehouses.map((w) => (
                                <option key={w.id} value={String(w.id)}>
                                    {w.name} ({w.code})
                                </option>
                            ))}
                        </select>

                        <select
                            value={filters.product_id}
                            onChange={(e) => applyFilter('product_id', e.target.value)}
                            className="rounded-lg border-slate-200 bg-slate-50/70 py-1.5 pl-3 pr-8 text-sm text-slate-700"
                        >
                            <option value="">Tous les produits</option>
                            {products.map((p) => (
                                <option key={p.id} value={String(p.id)}>
                                    {p.name}
                                </option>
                            ))}
                        </select>

                        {tab === 'movements' && (
                            <select
                                value={filters.type}
                                onChange={(e) => applyFilter('type', e.target.value)}
                                className="rounded-lg border-slate-200 bg-slate-50/70 py-1.5 pl-3 pr-8 text-sm text-slate-700"
                            >
                                <option value="">Tous les types</option>
                                <option value="entry">Entrée</option>
                                <option value="exit">Sortie</option>
                                <option value="adjustment">Ajustement</option>
                                <option value="transfer_out">Transfert (-)</option>
                                <option value="transfer_in">Transfert (+)</option>
                                <option value="reserve">Réservation</option>
                                <option value="release">Libération</option>
                            </select>
                        )}
                    </div>
                </div>

                {tab === 'movements' ? (
                    <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse text-left text-sm">
                                <thead>
                                    <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                        <th className="px-4 py-3.5">Type</th>
                                        <th className="px-4 py-3.5">Produit</th>
                                        <th className="px-4 py-3.5">Entrepôt</th>
                                        <th className="px-4 py-3.5 text-right">Variation</th>
                                        <th className="px-4 py-3.5 text-right">Solde après</th>
                                        <th className="px-4 py-3.5">Référence / Motif</th>
                                        <th className="px-4 py-3.5">Opérateur</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {movements.data.map((m) => {
                                        const meta = typeMeta[m.type];
                                        const qty = Number(m.quantity);

                                        return (
                                            <tr key={m.id} className="hover:bg-slate-50/80">
                                                <td className="px-4 py-3">
                                                    <span
                                                        className={`inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ${meta.badge}`}
                                                    >
                                                        {m.type === 'entry' && <ArrowDownLeft className="h-3 w-3" />}
                                                        {m.type === 'exit' && <ArrowUpRight className="h-3 w-3" />}
                                                        {m.type === 'adjustment' && <Sliders className="h-3 w-3" />}
                                                        {(m.type === 'transfer_in' || m.type === 'transfer_out') && (
                                                            <ArrowLeftRight className="h-3 w-3" />
                                                        )}
                                                        {meta.label}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 font-medium text-slate-900">
                                                    {m.product?.name}
                                                    {m.product?.sku && (
                                                        <span className="ml-2 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] text-slate-600">
                                                            {m.product.sku}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3 text-slate-600">
                                                    {m.warehouse?.name}
                                                    {m.target_warehouse && (
                                                        <span className="block text-xs text-slate-400">
                                                            {m.type === 'transfer_out' ? '→ ' : '← '}
                                                            {m.target_warehouse.name}
                                                        </span>
                                                    )}
                                                </td>
                                                <td
                                                    className={`px-4 py-3 text-right font-semibold tabular-nums ${
                                                        qty >= 0 ? 'text-emerald-700' : 'text-rose-700'
                                                    }`}
                                                >
                                                    {qty > 0 ? `+${fmtQty(qty)}` : fmtQty(qty)}{' '}
                                                    {m.product?.unit?.symbol ?? ''}
                                                </td>
                                                <td className="px-4 py-3 text-right font-semibold tabular-nums text-slate-900">
                                                    {fmtQty(m.quantity_after)} {m.product?.unit?.symbol ?? ''}
                                                </td>
                                                <td className="px-4 py-3 text-xs text-slate-600">
                                                    {m.reference && (
                                                        <span className="font-mono font-semibold text-slate-800">
                                                            {m.reference}
                                                        </span>
                                                    )}
                                                    {m.reason && <p className="text-slate-500">{m.reason}</p>}
                                                    {!m.reference && !m.reason && '—'}
                                                </td>
                                                <td className="px-4 py-3 text-xs text-slate-500">
                                                    {m.user?.name ?? 'Système'}
                                                </td>
                                            </tr>
                                        );
                                    })}
                                    {movements.data.length === 0 && (
                                        <tr>
                                            <td colSpan={7} className="px-6 py-12 text-center text-sm text-slate-500">
                                                Aucun mouvement de stock enregistré.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                        <table className="w-full border-collapse text-left text-sm">
                            <thead>
                                <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    <th className="px-4 py-3.5">Entrepôt</th>
                                    <th className="px-4 py-3.5">Produit</th>
                                    <th className="px-4 py-3.5 text-right">Stock physique</th>
                                    <th className="px-4 py-3.5 text-right">Réservé</th>
                                    <th className="px-4 py-3.5 text-right">Disponible</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {balances.map((b) => {
                                    const qty = Number(b.quantity);
                                    const reserved = Number(b.reserved_quantity);
                                    const available = qty - reserved;

                                    return (
                                        <tr key={b.id} className="hover:bg-slate-50/80">
                                            <td className="px-4 py-3 font-medium text-slate-700">
                                                {b.warehouse.name} ({b.warehouse.code})
                                            </td>
                                            <td className="px-4 py-3 font-semibold text-slate-900">
                                                {b.product.name}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums text-slate-900">
                                                {fmtQty(qty)} {b.product.unit?.symbol ?? ''}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums text-amber-700">
                                                {fmtQty(reserved)}
                                            </td>
                                            <td className="px-4 py-3 text-right font-semibold tabular-nums text-emerald-700">
                                                {fmtQty(available)} {b.product.unit?.symbol ?? ''}
                                            </td>
                                        </tr>
                                    );
                                })}
                                {balances.length === 0 && (
                                    <tr>
                                        <td colSpan={5} className="px-6 py-12 text-center text-sm text-slate-500">
                                            Aucun solde de stock disponible.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </StockLayout>
    );
}
