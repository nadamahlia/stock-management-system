import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowDownLeft,
    ArrowUpRight,
    BarChart3,
    Boxes,
    Calendar,
    TrendingUp,
    Users,
    Wallet,
} from 'lucide-react';
import { useState } from 'react';
import StockLayout from '@/layouts/StockLayout';

interface Props {
    kpis: {
        stock_value: number;
        revenue: number;
        total_purchases: number;
        cogs: number;
        gross_profit: number;
        actual_expenses: number;
        net_operating_result: number;
        estimated_losses: number;
        profit_margin: number;
        customer_debts: number;
        supplier_debts: number;
        entries_count: number;
        exits_count: number;
        total_products?: number;
        total_customers?: number;
        total_suppliers?: number;
        out_of_stock_count?: number;
        low_stock_count?: number;
    };
    bestSellingProducts: Array<{
        id: number;
        name: string;
        sku: string | null;
        total_qty: string | number;
        total_revenue: string | number;
        total_profit: string | number;
        sales_count: number;
    }>;
    mostProfitableProducts: Array<{
        id: number;
        name: string;
        total_revenue: string | number;
        total_profit: string | number;
    }>;
    leastSellingProducts: Array<{
        id: number;
        name: string;
        total_qty: string | number;
    }>;
    salesByCategory: Array<{
        id: number;
        name: string;
        total_revenue: string | number;
        total_qty: string | number;
    }>;
    salesByCustomer: Array<{
        id: number;
        name: string;
        total_revenue: string | number;
        sales_count: number;
    }>;
    chartSeries: Array<{
        date: string;
        sales_total: number;
        purchases_total: number;
    }>;
    expiringLots: Array<{
        id: number;
        lot_number: string;
        expiration_date: string;
        quantity: string | number;
        product: { name: string };
        warehouse: { name: string };
    }>;
    recentMovements: Array<{
        id: number;
        type: string;
        quantity: string | number;
        product: { name: string };
        warehouse: { name: string };
    }>;
    filters: {
        period: string;
        date_from: string;
        date_to: string;
    };
}

const periodOptions = [
    { value: 'all', label: 'Tout' },
    { value: 'today', label: "Aujourd'hui" },
    { value: 'week', label: 'Cette semaine' },
    { value: 'month', label: 'Ce mois' },
    { value: 'year', label: 'Cette année' },
    { value: 'custom', label: 'Personnalisé' },
];

export default function Dashboard({
    kpis,
    bestSellingProducts,
    mostProfitableProducts,
    leastSellingProducts,
    salesByCategory,
    salesByCustomer,
    chartSeries,
    expiringLots,
    recentMovements,
    filters,
}: Props) {
    const [dateFrom, setDateFrom] = useState(filters.date_from);
    const [dateTo, setDateTo] = useState(filters.date_to);

    const fmt = (v: number | string) =>
        `${Number(v).toLocaleString('fr-DZ', { maximumFractionDigits: 2 })} DA`;

    const selectPeriod = (period: string) => {
        router.get(
            '/dashboard',
            period === 'custom'
                ? { period, date_from: dateFrom, date_to: dateTo }
                : { period },
            { preserveState: true, replace: true },
        );
    };

    const maxChartVal = Math.max(
        1,
        ...chartSeries.flatMap((c) => [c.sales_total, c.purchases_total]),
    );

    const maxCatRev = Math.max(
        1,
        ...salesByCategory.map((c) => Number(c.total_revenue)),
    );

    return (
        <StockLayout
            current="dashboard"
            title="Tableau de bord & Statistiques"
            subtitle="Pilotage commercial, rentabilité et état du stock en DZD"
        >
            <Head title="Tableau de bord" />

            <div className="space-y-6">
                {/* Period Filter Bar */}
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs">
                    <div className="flex flex-wrap items-center gap-1.5">
                        <Calendar className="mr-1 h-4 w-4 text-slate-400" />
                        {periodOptions.map((opt) => (
                            <button
                                key={opt.value}
                                type="button"
                                onClick={() => selectPeriod(opt.value)}
                                className={`rounded-lg px-3 py-1.5 text-xs font-semibold transition ${
                                    filters.period === opt.value
                                        ? 'bg-slate-900 text-white'
                                        : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                }`}
                            >
                                {opt.label}
                            </button>
                        ))}
                    </div>

                    {filters.period === 'custom' && (
                        <div className="flex flex-wrap items-center gap-2">
                            <input
                                type="date"
                                value={dateFrom}
                                onChange={(e) => setDateFrom(e.target.value)}
                                className="rounded-lg border-slate-200 py-1 px-2.5 text-xs"
                            />
                            <span className="text-xs text-slate-400">→</span>
                            <input
                                type="date"
                                value={dateTo}
                                onChange={(e) => setDateTo(e.target.value)}
                                className="rounded-lg border-slate-200 py-1 px-2.5 text-xs"
                            />
                            <button
                                type="button"
                                onClick={() => selectPeriod('custom')}
                                className="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500"
                            >
                                Appliquer
                            </button>
                        </div>
                    )}
                </div>

                {/* Financial KPIs */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <KpiCard
                        label="Chiffre d'affaires (ventes)"
                        value={fmt(kpis.revenue)}
                        sub={`Achats période : ${fmt(kpis.total_purchases)}`}
                        icon={TrendingUp}
                    />
                    <KpiCard
                        label="Marge brute"
                        value={fmt(kpis.gross_profit)}
                        sub={`Marge : ${kpis.profit_margin}% · COGS : ${fmt(kpis.cogs)}`}
                        icon={Wallet}
                    />
                    <KpiCard
                        label="Résultat net d'exploitation"
                        value={fmt(kpis.net_operating_result)}
                        sub={`Charges réelles : ${fmt(kpis.actual_expenses)}`}
                        valueClass={kpis.net_operating_result >= 0 ? 'text-emerald-700' : 'text-rose-700'}
                        icon={Wallet}
                    />
                    <KpiCard
                        label="Valeur totale du stock"
                        value={fmt(kpis.stock_value)}
                        sub={`${kpis.entries_count} entrées · ${kpis.exits_count} sorties`}
                        icon={Boxes}
                    />
                </div>

                {/* Debts, Alerts & Estimated Losses */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-slate-500">Créances clients</span>
                            <Users className="h-4 w-4 text-amber-500" />
                        </div>
                        <p className="mt-1.5 text-xl font-bold text-amber-700">{fmt(kpis.customer_debts)}</p>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-slate-500">Dettes fournisseurs</span>
                            <Users className="h-4 w-4 text-rose-500" />
                        </div>
                        <p className="mt-1.5 text-xl font-bold text-rose-700">{fmt(kpis.supplier_debts)}</p>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-slate-500">Alertes Stock</span>
                            <AlertTriangle className="h-4 w-4 text-rose-500" />
                        </div>
                        <p className="mt-1.5 text-sm font-semibold text-slate-900">
                            <Link href="/products?stock_level=out_of_stock" className="text-rose-700 hover:underline">
                                {kpis.out_of_stock_count ?? 0} rupture(s)
                            </Link>
                            {' · '}
                            <Link href="/products?stock_level=low_stock" className="text-amber-700 hover:underline">
                                {kpis.low_stock_count ?? 0} faible(s)
                            </Link>
                        </p>
                        <p className="mt-0.5 text-[11px] text-slate-400">
                            {kpis.total_products ?? 0} produits · {kpis.total_customers ?? 0} clients · {kpis.total_suppliers ?? 0} fourn.
                        </p>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-medium text-slate-500">Pertes économiques estimées</span>
                            <AlertTriangle className="h-4 w-4 text-slate-400" />
                        </div>
                        <p className="mt-1.5 text-xl font-bold text-slate-700">{fmt(kpis.estimated_losses)}</p>
                        <p className="mt-0.5 text-[11px] text-slate-400">Hors charges financières réelles</p>
                    </div>
                </div>

                {/* Purchases vs Sales Comparison Chart */}
                <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div className="flex items-center gap-2">
                            <BarChart3 className="h-4 w-4 text-indigo-600" />
                            <h2 className="text-sm font-semibold text-slate-900">
                                Évolution Achats vs Ventes (14 derniers jours actifs)
                            </h2>
                        </div>
                        <div className="flex items-center gap-4 text-xs">
                            <span className="inline-flex items-center gap-1.5">
                                <span className="h-2.5 w-2.5 rounded-sm bg-indigo-600" />
                                Ventes
                            </span>
                            <span className="inline-flex items-center gap-1.5">
                                <span className="h-2.5 w-2.5 rounded-sm bg-slate-300" />
                                Achats
                            </span>
                        </div>
                    </div>

                    {chartSeries.length === 0 ? (
                        <p className="py-8 text-center text-xs text-slate-500">
                            Aucune donnée d&apos;achat ou de vente sur cette période.
                        </p>
                    ) : (
                        <div className="flex h-48 items-end gap-2 overflow-x-auto pb-2 pt-4">
                            {chartSeries.map((pt) => {
                                const salesH = Math.max(4, Math.round((pt.sales_total / maxChartVal) * 140));
                                const purchH = Math.max(4, Math.round((pt.purchases_total / maxChartVal) * 140));

                                return (
                                    <div
                                        key={pt.date}
                                        className="flex min-w-[44px] flex-1 flex-col items-center gap-1.5"
                                        title={`${pt.date} | Ventes: ${fmt(pt.sales_total)} | Achats: ${fmt(pt.purchases_total)}`}
                                    >
                                        <div className="flex h-36 items-end gap-1">
                                            <div
                                                className="w-3.5 rounded-t bg-indigo-600 transition-all hover:bg-indigo-500"
                                                style={{ height: `${salesH}px` }}
                                            />
                                            <div
                                                className="w-3.5 rounded-t bg-slate-300 transition-all hover:bg-slate-400"
                                                style={{ height: `${purchH}px` }}
                                            />
                                        </div>
                                        <span className="text-[10px] font-mono text-slate-500">
                                            {pt.date.slice(5)}
                                        </span>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>

                {/* Top 10 Best Selling + Most Profitable / Least Selling */}
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div className="mb-3 flex items-center justify-between">
                            <h2 className="text-sm font-semibold text-slate-900">Top 10 des articles les plus vendus</h2>
                            <Link href="/sales" className="text-xs font-medium text-indigo-600 hover:underline">
                                Voir ventes
                            </Link>
                        </div>
                        <div className="divide-y divide-slate-100 text-sm">
                            {bestSellingProducts.map((p, idx) => (
                                <div key={p.id} className="flex items-center justify-between py-2">
                                    <div>
                                        <span className="mr-2 font-mono text-xs text-slate-400">#{idx + 1}</span>
                                        <span className="font-medium text-slate-900">{p.name}</span>
                                        <p className="text-xs text-slate-500">
                                            Qté : {Number(p.total_qty).toLocaleString('fr-DZ')} · {p.sales_count} vente(s)
                                        </p>
                                    </div>
                                    <div className="text-right tabular-nums">
                                        <div className="font-semibold text-slate-900">{fmt(p.total_revenue)}</div>
                                        <div className="text-xs text-emerald-700">Bén. {fmt(p.total_profit)}</div>
                                    </div>
                                </div>
                            ))}
                            {bestSellingProducts.length === 0 && (
                                <p className="py-4 text-xs text-slate-500">Aucune vente validée sur cette période.</p>
                            )}
                        </div>
                    </div>

                    <div className="space-y-6">
                        <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                            <h2 className="mb-3 text-sm font-semibold text-slate-900">Articles les plus rentables</h2>
                            <div className="divide-y divide-slate-100 text-sm">
                                {mostProfitableProducts.map((p) => (
                                    <div key={p.id} className="flex items-center justify-between py-2">
                                        <span className="font-medium text-slate-900">{p.name}</span>
                                        <span className="font-semibold tabular-nums text-emerald-700">
                                            +{fmt(p.total_profit)}
                                        </span>
                                    </div>
                                ))}
                                {mostProfitableProducts.length === 0 && (
                                    <p className="py-3 text-xs text-slate-500">Aucune donnée.</p>
                                )}
                            </div>
                        </div>

                        <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                            <h2 className="mb-3 text-sm font-semibold text-slate-900">Articles les moins vendus</h2>
                            <div className="divide-y divide-slate-100 text-sm">
                                {leastSellingProducts.map((p) => (
                                    <div key={p.id} className="flex items-center justify-between py-2">
                                        <span className="font-medium text-slate-700">{p.name}</span>
                                        <span className="rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-600">
                                            {Number(p.total_qty).toLocaleString('fr-DZ')} vendu(s)
                                        </span>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>

                {/* Breakdown by Category & Customer */}
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <h2 className="mb-3 text-sm font-semibold text-slate-900">Répartition des ventes par catégorie</h2>
                        <div className="space-y-3">
                            {salesByCategory.map((cat) => {
                                const pct = Math.round((Number(cat.total_revenue) / maxCatRev) * 100);

                                return (
                                    <div key={cat.id}>
                                        <div className="mb-1 flex justify-between text-xs">
                                            <span className="font-medium text-slate-800">{cat.name}</span>
                                            <span className="font-semibold tabular-nums text-slate-900">{fmt(cat.total_revenue)}</span>
                                        </div>
                                        <div className="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                            <div className="h-full rounded-full bg-indigo-600" style={{ width: `${pct}%` }} />
                                        </div>
                                    </div>
                                );
                            })}
                            {salesByCategory.length === 0 && (
                                <p className="py-3 text-xs text-slate-500">Aucune vente par catégorie.</p>
                            )}
                        </div>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <h2 className="mb-3 text-sm font-semibold text-slate-900">Répartition des ventes par client</h2>
                        <div className="divide-y divide-slate-100 text-sm">
                            {salesByCustomer.map((c) => (
                                <div key={c.id} className="flex items-center justify-between py-2">
                                    <div>
                                        <Link href={`/customers/${c.id}`} className="font-medium text-slate-900 hover:text-indigo-600">
                                            {c.name}
                                        </Link>
                                        <span className="ml-2 text-xs text-slate-400">({c.sales_count} facture(s))</span>
                                    </div>
                                    <span className="font-semibold tabular-nums text-slate-900">{fmt(c.total_revenue)}</span>
                                </div>
                            ))}
                            {salesByCustomer.length === 0 && (
                                <p className="py-3 text-xs text-slate-500">Aucune vente client.</p>
                            )}
                        </div>
                    </div>
                </div>

                {/* Expiring lots & Recent movements */}
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div className="mb-3 flex items-center justify-between">
                            <h2 className="text-sm font-semibold text-slate-900">Lots proches de l&apos;expiration (&le; 30j)</h2>
                            <Link href="/stock/lots?expiry=expiring_soon" className="text-xs font-medium text-indigo-600 hover:underline">
                                Tout voir
                            </Link>
                        </div>
                        <div className="divide-y divide-slate-100 text-sm">
                            {expiringLots.map((lot) => (
                                <div key={lot.id} className="flex items-center justify-between py-2">
                                    <div>
                                        <span className="font-medium text-slate-900">{lot.product.name}</span>
                                        <p className="text-xs text-slate-500">Lot {lot.lot_number} · {lot.warehouse.name}</p>
                                    </div>
                                    <div className="text-right">
                                        <span className="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">
                                            {lot.expiration_date.slice(0, 10)}
                                        </span>
                                        <p className="mt-0.5 text-xs text-slate-500">Qté : {Number(lot.quantity)}</p>
                                    </div>
                                </div>
                            ))}
                            {expiringLots.length === 0 && (
                                <p className="py-4 text-xs text-slate-500">Aucun lot proche de l&apos;expiration.</p>
                            )}
                        </div>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div className="mb-3 flex items-center justify-between">
                            <h2 className="text-sm font-semibold text-slate-900">Derniers mouvements de stock</h2>
                            <Link href="/stock" className="text-xs font-medium text-indigo-600 hover:underline">
                                Journal complet
                            </Link>
                        </div>
                        <div className="divide-y divide-slate-100 text-sm">
                            {recentMovements.map((m) => {
                                const qty = Number(m.quantity);

                                return (
                                    <div key={m.id} className="flex items-center justify-between py-2">
                                        <div className="flex items-center gap-2">
                                            {qty >= 0 ? (
                                                <ArrowDownLeft className="h-4 w-4 text-emerald-600" />
                                            ) : (
                                                <ArrowUpRight className="h-4 w-4 text-rose-600" />
                                            )}
                                            <span className="font-medium text-slate-900">{m.product.name}</span>
                                            <span className="text-xs text-slate-500">({m.warehouse.name})</span>
                                        </div>
                                        <span className={`font-semibold tabular-nums ${qty >= 0 ? 'text-emerald-700' : 'text-rose-700'}`}>
                                            {qty > 0 ? `+${qty}` : qty}
                                        </span>
                                    </div>
                                );
                            })}
                            {recentMovements.length === 0 && (
                                <p className="py-4 text-xs text-slate-500">Aucun mouvement récent.</p>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </StockLayout>
    );
}

function KpiCard({
    label,
    value,
    sub,
    icon: Icon,
    valueClass = 'text-slate-900',
}: {
    label: string;
    value: string;
    sub: string;
    icon: typeof Wallet;
    valueClass?: string;
}) {
    return (
        <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div className="flex items-center justify-between">
                <span className="text-xs font-medium text-slate-500">{label}</span>
                <Icon className="h-4 w-4 text-slate-400" />
            </div>
            <p className={`mt-1.5 text-xl font-bold tabular-nums ${valueClass}`}>{value}</p>
            <p className="mt-0.5 text-xs text-slate-400">{sub}</p>
        </div>
    );
}
