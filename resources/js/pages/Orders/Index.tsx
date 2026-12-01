import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ShoppingBag } from 'lucide-react';
import { useState } from 'react';
import StockLayout from '@/layouts/StockLayout';

interface Person {
    id: number;
    name: string;
    email: string;
}

interface Product {
    id: number;
    name: string;
}

interface Order {
    id: number;
    product_name: string;
    price: string | number;
    status: string;
    created_at: string;
    buyer: Person | null;
    seller: Person | null;
    product: Product | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedOrders {
    data: Order[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

interface Props {
    purchases: PaginatedOrders;
    sales: PaginatedOrders;
}

type Tab = 'purchases' | 'sales';

export default function OrdersIndex({ purchases, sales }: Props) {
    const [activeTab, setActiveTab] = useState<Tab>('purchases');

    const currentOrders = activeTab === 'purchases' ? purchases : sales;

    const formatPrice = (price: string | number) => {
        return `${new Intl.NumberFormat('fr-DZ', {
            maximumFractionDigits: 2,
        }).format(Number(price))} DA`;
    };

    const formatDate = (date: string) => {
        return new Date(date).toLocaleDateString('fr-DZ', {
            day: '2-digit',
            month: 'long',
            year: 'numeric',
        });
    };

    const statusLabel = (status: string) => {
        switch (status) {
            case 'pending':
                return 'En attente';
            case 'completed':
                return 'Terminée';
            case 'cancelled':
                return 'Annulée';
            default:
                return status;
        }
    };

    const statusBadgeClass = (status: string) => {
        switch (status) {
            case 'pending':
                return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20';
            case 'completed':
                return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20';
            default:
                return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20';
        }
    };

    return (
        <StockLayout
            current="orders"
            title="Commandes marketplace"
            subtitle="Retrouvez vos achats et les ventes de vos annonces."
            actions={
                <Link
                    href="/products"
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    <ArrowLeft className="h-4 w-4" />
                    Catalogue produits
                </Link>
            }
        >
            <Head title="Mes commandes" />

            <div className="space-y-5">
                {/* Tabs */}
                <div className="inline-flex rounded-xl border border-slate-200 bg-white p-1 shadow-2xs">
                    <button
                        type="button"
                        onClick={() => setActiveTab('purchases')}
                        className={`rounded-lg px-4 py-2 text-sm font-medium transition ${
                            activeTab === 'purchases'
                                ? 'bg-slate-900 text-white shadow-2xs'
                                : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        Mes achats ({purchases.total})
                    </button>

                    <button
                        type="button"
                        onClick={() => setActiveTab('sales')}
                        className={`rounded-lg px-4 py-2 text-sm font-medium transition ${
                            activeTab === 'sales'
                                ? 'bg-slate-900 text-white shadow-2xs'
                                : 'text-slate-600 hover:text-slate-900'
                        }`}
                    >
                        Mes ventes ({sales.total})
                    </button>
                </div>

                {/* Orders List */}
                {currentOrders.data.length > 0 ? (
                    <div className="space-y-3">
                        {currentOrders.data.map((order) => (
                            <article
                                key={order.id}
                                className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs"
                            >
                                <div className="min-w-[220px] flex-1">
                                    <h3 className="text-base font-semibold text-slate-900">
                                        {order.product_name}
                                    </h3>
                                    <p className="mt-1 text-sm text-slate-600">
                                        {activeTab === 'purchases'
                                            ? `Vendeur : ${order.seller?.name ?? 'Utilisateur indisponible'}`
                                            : `Acheteur : ${order.buyer?.name ?? 'Utilisateur indisponible'}`}
                                    </p>
                                    <p className="mt-1 text-xs text-slate-400">
                                        Commandé le {formatDate(order.created_at)}
                                    </p>
                                </div>

                                <div className="flex flex-col items-end gap-2">
                                    <strong className="text-base font-semibold tabular-nums text-slate-900">
                                        {formatPrice(order.price)}
                                    </strong>
                                    <span
                                        className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ${statusBadgeClass(
                                            order.status,
                                        )}`}
                                    >
                                        {statusLabel(order.status)}
                                    </span>
                                </div>
                            </article>
                        ))}
                    </div>
                ) : (
                    <div className="rounded-xl border border-slate-200 bg-white px-6 py-14 text-center shadow-xs">
                        <div className="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                            <ShoppingBag className="h-5 w-5" />
                        </div>
                        <h3 className="text-base font-semibold text-slate-900">
                            {activeTab === 'purchases'
                                ? "Vous n'avez pas encore effectué d'achat."
                                : "Vous n'avez pas encore réalisé de vente."}
                        </h3>
                        <p className="mt-1.5 text-sm text-slate-500">
                            {activeTab === 'purchases'
                                ? 'Explorez le catalogue pour découvrir les produits disponibles.'
                                : 'Vos annonces vendues apparaîtront ici.'}
                        </p>

                        {activeTab === 'purchases' && (
                            <Link
                                href="/products"
                                className="mt-4 inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                            >
                                Découvrir le catalogue
                            </Link>
                        )}
                    </div>
                )}

                {/* Pagination */}
                {currentOrders.last_page > 1 && (
                    <nav className="flex flex-wrap justify-center gap-1.5">
                        {currentOrders.links.map((link, index) => {
                            const label = link.label
                                .replace(/&laquo;/g, '‹')
                                .replace(/&raquo;/g, '›');

                            const baseClass = `rounded-lg px-3 py-1.5 text-xs font-medium transition ${
                                link.active
                                    ? 'bg-slate-900 text-white'
                                    : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                            }`;

                            return link.url ? (
                                <Link
                                    key={`${link.label}-${index}`}
                                    href={link.url}
                                    preserveScroll
                                    className={baseClass}
                                >
                                    {label}
                                </Link>
                            ) : (
                                <span
                                    key={`${link.label}-${index}`}
                                    className={`${baseClass} cursor-not-allowed opacity-45`}
                                >
                                    {label}
                                </span>
                            );
                        })}
                    </nav>
                )}
            </div>
        </StockLayout>
    );
}
