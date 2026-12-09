import { Link, router, usePage } from '@inertiajs/react';
import {
    ArrowLeftRight,
    BarChart3,
    Boxes,
    CalendarClock,
    Cpu,
    FileSpreadsheet,
    Layers,
    LogOut,
    Menu,
    Package,
    Receipt,
    RotateCcw,
    Ruler,
    Settings,
    ShoppingBag,
    Tag,
    Truck,
    UserCog,
    Users,
    Wallet,
    Warehouse,
    X,
} from 'lucide-react';
import { useState, type PropsWithChildren, type ReactNode } from 'react';

export type NavSection =
    | 'dashboard'
    | 'costs'
    | 'products'
    | 'sub-families'
    | 'brands'
    | 'units'
    | 'warehouses'
    | 'stock'
    | 'stock-lots'
    | 'stock-serials'
    | 'suppliers'
    | 'customers'
    | 'purchases'
    | 'sales'
    | 'returns'
    | 'users'
    | 'settings'
    | 'orders';

interface StockLayoutProps extends PropsWithChildren {
    current: NavSection;
    title: string;
    subtitle?: string;
    actions?: ReactNode;
}

interface AuthUser {
    id: number;
    name: string;
    email: string;
    role?: string;
}

const pilotageLinks: Array<{
    key: NavSection;
    label: string;
    href: string;
    icon: typeof Package;
}> = [
    { key: 'dashboard', label: 'Tableau de bord', href: '/dashboard', icon: BarChart3 },
    { key: 'costs', label: 'Coûts & Pertes', href: '/costs', icon: Wallet },
];

const catalogLinks: Array<{
    key: NavSection;
    label: string;
    href: string;
    icon: typeof Package;
}> = [
    { key: 'products', label: 'Produits', href: '/products', icon: Package },
    {
        key: 'sub-families',
        label: 'Sous-familles',
        href: '/sub-families',
        icon: Layers,
    },
    { key: 'brands', label: 'Marques', href: '/brands', icon: Tag },
    { key: 'units', label: 'Unités', href: '/units', icon: Ruler },
];

const stockLinks: Array<{
    key: NavSection;
    label: string;
    href: string;
    icon: typeof Package;
}> = [
    {
        key: 'stock',
        label: 'Mouvements & Soldes',
        href: '/stock',
        icon: ArrowLeftRight,
    },
    {
        key: 'stock-lots',
        label: 'Lots & Péremption',
        href: '/stock/lots',
        icon: CalendarClock,
    },
    {
        key: 'stock-serials',
        label: 'Numéros de série',
        href: '/stock/serials',
        icon: Cpu,
    },
    {
        key: 'warehouses',
        label: 'Entrepôts',
        href: '/warehouses',
        icon: Warehouse,
    },
];

const commercialLinks: Array<{
    key: NavSection;
    label: string;
    href: string;
    icon: typeof Package;
}> = [
    { key: 'purchases', label: 'Achats', href: '/purchases', icon: FileSpreadsheet },
    { key: 'sales', label: 'Ventes', href: '/sales', icon: Receipt },
    { key: 'returns', label: 'Retours', href: '/returns', icon: RotateCcw },
    { key: 'suppliers', label: 'Fournisseurs', href: '/suppliers', icon: Truck },
    { key: 'customers', label: 'Clients', href: '/customers', icon: Users },
];

const adminLinks: Array<{
    key: NavSection;
    label: string;
    href: string;
    icon: typeof Package;
}> = [
    { key: 'users', label: 'Utilisateurs', href: '/users', icon: UserCog },
    { key: 'settings', label: 'Paramètres', href: '/settings', icon: Settings },
];

const marketplaceLinks: Array<{
    key: NavSection;
    label: string;
    href: string;
    icon: typeof Package;
}> = [
    {
        key: 'orders',
        label: 'Commandes',
        href: '/orders',
        icon: ShoppingBag,
    },
];

export default function StockLayout({
    current,
    title,
    subtitle,
    actions,
    children,
}: StockLayoutProps) {
    const pageProps = usePage().props as {
        auth?: { user?: AuthUser | null };
    };
    const user = pageProps.auth?.user;
    const [mobileNavOpen, setMobileNavOpen] = useState(false);

    const logout = () => {
        router.post('/logout');
    };

    const renderNavList = (
        items: typeof catalogLinks,
        heading: string,
    ) => (
        <div className="space-y-1">
            <p className="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                {heading}
            </p>
            {items.map((item) => {
                const Icon = item.icon;
                const active = item.key === current;

                return (
                    <Link
                        key={item.key}
                        href={item.href}
                        onClick={() => setMobileNavOpen(false)}
                        className={`flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors ${
                            active
                                ? 'bg-slate-900 text-white shadow-sm'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                        }`}
                    >
                        <Icon
                            className={`h-4 w-4 shrink-0 ${
                                active ? 'text-indigo-300' : 'text-slate-400'
                            }`}
                        />
                        <span>{item.label}</span>
                    </Link>
                );
            })}
        </div>
    );

    const sidebarContent = (
        <div className="flex h-full flex-col justify-between p-4">
            <div className="space-y-6">
                <Link
                    href="/products"
                    className="flex items-center gap-3 px-2 py-1"
                >
                    <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-900 text-white shadow-sm">
                        <Boxes className="h-5 w-5 text-indigo-300" />
                    </div>
                    <div>
                        <div className="text-sm font-semibold tracking-tight text-slate-900">
                            StockDZ
                        </div>
                        <div className="text-xs text-slate-500">
                            Gestion commerciale
                        </div>
                    </div>
                </Link>

                <nav className="space-y-6" aria-label="Navigation principale">
                    {renderNavList(pilotageLinks, 'Pilotage')}
                    {renderNavList(catalogLinks, 'Catalogue')}
                    {renderNavList(stockLinks, 'Stock & Entrepôts')}
                    {renderNavList(commercialLinks, 'Commerce & Tiers')}
                    {user?.role === 'admin' && renderNavList(adminLinks, 'Administration')}
                    {renderNavList(marketplaceLinks, 'Marketplace')}
                </nav>
            </div>

            {user && (
                <div className="border-t border-slate-200 pt-4">
                    <div className="mb-3 flex items-center gap-3 px-2">
                        <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-xs font-semibold text-indigo-700">
                            {user.name.slice(0, 2).toUpperCase()}
                        </div>
                        <div className="min-w-0">
                            <p className="truncate text-sm font-medium text-slate-900">
                                {user.name}
                            </p>
                            <p className="truncate text-xs text-slate-500">
                                {user.role ?? 'user'} · DZD
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={logout}
                        className="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-rose-50 hover:text-rose-700"
                    >
                        <LogOut className="h-4 w-4" />
                        <span>Déconnexion</span>
                    </button>
                </div>
            )}
        </div>
    );

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900">
            {/* Mobile drawer */}
            {mobileNavOpen && (
                <div className="fixed inset-0 z-50 flex lg:hidden">
                    <div
                        className="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"
                        onClick={() => setMobileNavOpen(false)}
                    />
                    <aside className="relative z-10 w-64 bg-white shadow-xl">
                        <button
                            type="button"
                            onClick={() => setMobileNavOpen(false)}
                            aria-label="Fermer le menu"
                            className="absolute right-3 top-4 rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                        >
                            <X className="h-5 w-5" />
                        </button>
                        {sidebarContent}
                    </aside>
                </div>
            )}

            <div className="flex min-h-screen">
                {/* Desktop sidebar */}
                <aside className="hidden w-64 shrink-0 border-r border-slate-200/80 bg-white lg:block">
                    <div className="sticky top-0 h-screen overflow-y-auto">
                        {sidebarContent}
                    </div>
                </aside>

                {/* Main content area */}
                <div className="flex min-w-0 flex-1 flex-col">
                    <header className="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
                        <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                            <div className="flex items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => setMobileNavOpen(true)}
                                    aria-label="Ouvrir le menu"
                                    className="rounded-lg border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50 lg:hidden"
                                >
                                    <Menu className="h-5 w-5" />
                                </button>
                                <div>
                                    <h1 className="text-xl font-semibold tracking-tight text-slate-900">
                                        {title}
                                    </h1>
                                    {subtitle && (
                                        <p className="mt-0.5 text-sm text-slate-500">
                                            {subtitle}
                                        </p>
                                    )}
                                </div>
                            </div>

                            {actions && (
                                <div className="flex flex-wrap items-center gap-2.5">
                                    {actions}
                                </div>
                            )}
                        </div>
                    </header>

                    <main className="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
                        {children}
                    </main>
                </div>
            </div>
        </div>
    );
}
