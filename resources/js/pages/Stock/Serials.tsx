import { Head, Link, router } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';
import StockLayout from '@/layouts/StockLayout';

interface SerialRow {
    id: number;
    serial_number: string;
    imei: string | null;
    status: 'in_stock' | 'reserved' | 'sold' | 'damaged';
    purchase_cost: string | number | null;
    warehouse: { id: number; name: string; code: string } | null;
    product: { id: number; name: string; sku: string | null };
}

interface Props {
    serials: {
        data: SerialRow[];
        total: number;
    };
    warehouses: Array<{ id: number; name: string; code: string }>;
    filters: {
        search: string;
        status: string;
        warehouse_id: string;
    };
}

const statusMeta: Record<SerialRow['status'], { label: string; cls: string }> = {
    in_stock: { label: 'En stock', cls: 'bg-emerald-50 text-emerald-700' },
    reserved: { label: 'Réservé', cls: 'bg-amber-50 text-amber-700' },
    sold: { label: 'Vendu / Sorti', cls: 'bg-rose-50 text-rose-700' },
    damaged: { label: 'Endommagé', cls: 'bg-slate-200 text-slate-700' },
};

export default function Serials({ serials, warehouses, filters }: Props) {
    const [search, setSearch] = useState(filters.search);

    const applyFilter = (patch: Record<string, string>) => {
        router.get('/stock/serials', { ...filters, search, ...patch }, { preserveState: true, replace: true });
    };

    return (
        <StockLayout
            current="stock-serials"
            title="Numéros de série & IMEI"
            subtitle={`${serials.total} unité(s) suivie(s) individuellement`}
            actions={
                <Link
                    href="/stock/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                >
                    <Plus className="h-4 w-4" />
                    Enregistrer un n° de série
                </Link>
            }
        >
            <Head title="Numéros de série & IMEI" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <div className="relative min-w-[220px] flex-1 sm:max-w-xs">
                        <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => {
                                setSearch(e.target.value);
                                applyFilter({ search: e.target.value });
                            }}
                            placeholder="Rechercher S/N ou IMEI..."
                            className="w-full rounded-lg border-slate-200 bg-slate-50/70 py-1.5 pl-9 pr-3 text-sm text-slate-900"
                        />
                    </div>

                    <select
                        value={filters.warehouse_id}
                        onChange={(e) => applyFilter({ warehouse_id: e.target.value })}
                        className="rounded-lg border-slate-200 bg-slate-50/70 py-1.5 pl-3 pr-8 text-sm text-slate-700"
                    >
                        <option value="">Tous les entrepôts</option>
                        {warehouses.map((w) => (
                            <option key={w.id} value={String(w.id)}>
                                {w.name}
                            </option>
                        ))}
                    </select>

                    <select
                        value={filters.status}
                        onChange={(e) => applyFilter({ status: e.target.value })}
                        className="rounded-lg border-slate-200 bg-slate-50/70 py-1.5 pl-3 pr-8 text-sm text-slate-700"
                    >
                        <option value="">Tous les statuts</option>
                        <option value="in_stock">En stock</option>
                        <option value="reserved">Réservé</option>
                        <option value="sold">Vendu / Sorti</option>
                        <option value="damaged">Endommagé</option>
                    </select>
                </div>

                <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table className="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th className="px-4 py-3.5">N° de série</th>
                                <th className="px-4 py-3.5">IMEI</th>
                                <th className="px-4 py-3.5">Produit</th>
                                <th className="px-4 py-3.5">Entrepôt</th>
                                <th className="px-4 py-3.5">Statut</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {serials.data.map((s) => (
                                <tr key={s.id} className="hover:bg-slate-50/80">
                                    <td className="px-4 py-3 font-mono text-xs font-semibold text-slate-900">
                                        {s.serial_number}
                                    </td>
                                    <td className="px-4 py-3 font-mono text-xs text-slate-600">
                                        {s.imei ?? '—'}
                                    </td>
                                    <td className="px-4 py-3 font-medium text-slate-900">
                                        {s.product.name}
                                    </td>
                                    <td className="px-4 py-3 text-slate-600">
                                        {s.warehouse?.name ?? '—'}
                                    </td>
                                    <td className="px-4 py-3">
                                        <span
                                            className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ${statusMeta[s.status].cls}`}
                                        >
                                            {statusMeta[s.status].label}
                                        </span>
                                    </td>
                                </tr>
                            ))}
                            {serials.data.length === 0 && (
                                <tr>
                                    <td colSpan={5} className="px-6 py-12 text-center text-sm text-slate-500">
                                        Aucun numéro de série enregistré.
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
