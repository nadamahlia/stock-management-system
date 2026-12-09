import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, CalendarClock, Plus } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface LotRow {
    id: number;
    lot_number: string;
    expiration_date: string | null;
    quantity: string | number;
    reserved_quantity: string | number;
    warehouse: { id: number; name: string; code: string };
    product: { id: number; name: string; sku: string | null; unit?: { symbol: string } | null };
}

interface Props {
    lots: {
        data: LotRow[];
        total: number;
    };
    warehouses: Array<{ id: number; name: string; code: string }>;
    filters: {
        warehouse_id: string;
        expiry: string;
    };
}

export default function Lots({ lots, warehouses, filters }: Props) {
    const applyFilter = (key: string, value: string) => {
        router.get('/stock/lots', { ...filters, [key]: value }, { preserveState: true, replace: true });
    };

    const getExpiryBadge = (dateStr: string | null) => {
        if (!dateStr) return <span className="text-xs text-slate-400">Sans expiration</span>;

        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const exp = new Date(dateStr);
        const diffDays = Math.ceil((exp.getTime() - today.getTime()) / (1000 * 60 * 60 * 24));

        if (diffDays < 0) {
            return (
                <span className="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                    <AlertTriangle className="h-3 w-3" />
                    Expiré ({dateStr.slice(0, 10)})
                </span>
            );
        }

        if (diffDays <= 30) {
            return (
                <span className="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">
                    <CalendarClock className="h-3 w-3" />
                    J-{diffDays} ({dateStr.slice(0, 10)})
                </span>
            );
        }

        return <span className="text-xs font-medium text-slate-700">{dateStr.slice(0, 10)}</span>;
    };

    return (
        <StockLayout
            current="stock-lots"
            title="Lots & Péremption (FEFO)"
            subtitle="Ordre de sortie automatique : premier expiré, premier sorti"
            actions={
                <Link
                    href="/stock/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                >
                    <Plus className="h-4 w-4" />
                    Entrée / Sortie de lot
                </Link>
            }
        >
            <Head title="Lots & Péremption" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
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
                        value={filters.expiry}
                        onChange={(e) => applyFilter('expiry', e.target.value)}
                        className="rounded-lg border-slate-200 bg-slate-50/70 py-1.5 pl-3 pr-8 text-sm text-slate-700"
                    >
                        <option value="">Toutes les dates</option>
                        <option value="expiring_soon">Expire sous 30 jours (à liquider)</option>
                        <option value="expired">Lots expirés</option>
                    </select>
                </div>

                <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table className="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th className="px-4 py-3.5">N° Lot</th>
                                <th className="px-4 py-3.5">Produit</th>
                                <th className="px-4 py-3.5">Entrepôt</th>
                                <th className="px-4 py-3.5">Expiration</th>
                                <th className="px-4 py-3.5 text-right">Disponible</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {lots.data.map((lot) => {
                                const available = Number(lot.quantity) - Number(lot.reserved_quantity);

                                return (
                                    <tr key={lot.id} className="hover:bg-slate-50/80">
                                        <td className="px-4 py-3">
                                            <span className="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-800">
                                                {lot.lot_number}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 font-medium text-slate-900">
                                            {lot.product.name}
                                        </td>
                                        <td className="px-4 py-3 text-slate-600">
                                            {lot.warehouse.name}
                                        </td>
                                        <td className="px-4 py-3">{getExpiryBadge(lot.expiration_date)}</td>
                                        <td className="px-4 py-3 text-right font-semibold tabular-nums text-slate-900">
                                            {available.toLocaleString('fr-DZ', { maximumFractionDigits: 4 })}{' '}
                                            {lot.product.unit?.symbol ?? ''}
                                        </td>
                                    </tr>
                                );
                            })}
                            {lots.data.length === 0 && (
                                <tr>
                                    <td colSpan={5} className="px-6 py-12 text-center text-sm text-slate-500">
                                        Aucun lot actif trouvé.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </StockLayout>
    );
}
