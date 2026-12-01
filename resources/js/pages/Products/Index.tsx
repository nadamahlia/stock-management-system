import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    CheckCircle2,
    Info,
    Package,
    Pencil,
    Plus,
    Power,
    Trash2,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import DataTable from '@/components/DataTable/DataTable';
import type {
    BulkActionReport,
    DataTableAggregates,
    DataTableBulkAction,
    DataTableColumn,
    DataTableRowAction,
    DataTableServerMeta,
} from '@/components/DataTable/types';
import { useDataTable } from '@/components/DataTable/useDataTable';
import StockLayout from '@/layouts/StockLayout';
import type { PageProps } from '@/types';

interface Family {
    id: number;
    name: string;
}

interface SubFamily {
    id: number;
    name: string;
    family_id: number;
}

interface Brand {
    id: number;
    name: string;
}

interface Unit {
    id: number;
    name: string;
    symbol: string;
}

interface ProductTypeOption {
    value: string;
    label: string;
}

interface Product {
    id: number;
    name: string;
    family_id: number;
    sub_family_id: number | null;
    product_type: string | null;
    brand_id: number | null;
    unit_id: number | null;
    sku: string | null;
    model: string | null;
    color: string | null;
    purchase_cost: number | string | null;
    selling_price: number | string | null;
    image_link: string | null;
    user_id: number | null;
    price: number | string | null;
    description: string | null;
    status: 'available' | 'sold';
    is_active: boolean | null;
    created_at?: string | null;
    family: Family | null;
    sub_family?: SubFamily | null;
    brand?: Brand | null;
    unit?: Unit | null;
    variants_count?: number;
}

interface AuthUser {
    id: number;
    name: string;
    email: string;
    role: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedProducts {
    data: Product[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    per_page?: number;
    total: number;
    from: number | null;
    to: number | null;
}

interface StaticFilters {
    product_type: string;
    sub_family_id: string;
}

interface Props {
    products: PaginatedProducts;
    table: DataTableServerMeta;
    aggregates: DataTableAggregates;
    productTypes: ProductTypeOption[];
    families: Family[];
    subFamilies: SubFamily[];
    brands: Brand[];
    units: Unit[];
    authUser: AuthUser;
    can?: {
        export?: boolean;
    };
    filters: {
        product_type?: string;
        sub_family_id?: string;
        [key: string]: string | undefined;
    };
}

type SharedProps = PageProps<{
    flash?: {
        success?: string;
        error?: string;
        bulkReport?: BulkActionReport;
    };
}>;

const typeBadgeStyles: Record<string, string> = {
    simple: 'bg-slate-100 text-slate-700',
    bulk: 'bg-sky-50 text-sky-700',
    batch: 'bg-amber-50 text-amber-700',
    serialized: 'bg-violet-50 text-violet-700',
    service: 'bg-teal-50 text-teal-700',
};

const shortTypeLabel: Record<string, string> = {
    simple: 'Simple',
    bulk: 'Vrac / mesuré',
    batch: 'Lot / FEFO',
    serialized: 'Sérialisé',
    service: 'Service',
};

const emptyStaticFilters: StaticFilters = {
    product_type: '',
    sub_family_id: '',
};

const formatPrice = (price: Product['price']): string => {
    if (price === null || price === '' || price === undefined) return '—';
    const value = Number(price);
    if (!Number.isFinite(value)) return '—';
    return `${new Intl.NumberFormat('fr-DZ', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(value)} DA`;
};

export default function Index({
    products,
    table,
    aggregates,
    productTypes,
    subFamilies,
    authUser,
    can,
    filters: serverFilters,
}: Props) {
    const { props: shared } = usePage<SharedProps>();

    const [detailsProductId, setDetailsProductId] = useState<number | null>(null);
    const [bulkProcessing, setBulkProcessing] = useState(false);
    const [bulkReport, setBulkReport] = useState<BulkActionReport | null>(
        shared.flash?.bulkReport ?? null,
    );

    useEffect(() => {
        if (shared.flash?.bulkReport) {
            setBulkReport(shared.flash.bulkReport);
        }
    }, [shared.flash?.bulkReport]);

    // Static filters without duplicating any DataTable column filter
    const [staticFilters, setStaticFilters] = useState<StaticFilters>({
        product_type: serverFilters?.product_type ?? '',
        sub_family_id: serverFilters?.sub_family_id ?? '',
    });

    const canCreate = ['admin', 'user'].includes(authUser.role);

    const canManage = (product: Product) =>
        authUser.role === 'admin' ||
        (authUser.role === 'user' && product.user_id === authUser.id);

    const productTypeLabel = (type: string | null) =>
        productTypes.find((item) => item.value === type)?.label ??
        type ??
        'Produit simple (quantité)';

    const columns: DataTableColumn<Product>[] = useMemo(
        () => [
            {
                key: 'name',
                label: 'Produit',
                type: 'text',
                aggregates: ['count'],
                render: (product) => (
                    <div>
                        <div className="font-semibold text-slate-900">{product.name}</div>
                        {(product.brand || product.model || product.color) && (
                            <div className="mt-0.5 text-xs text-slate-500">
                                {[product.brand?.name, product.model, product.color]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </div>
                        )}
                    </div>
                ),
            },
            {
                key: 'sku',
                label: 'SKU & Type',
                type: 'text',
                render: (product) => {
                    const typeKey = product.product_type ?? 'simple';
                    return (
                        <div className="flex flex-col items-start gap-1.5">
                            {product.sku ? (
                                <span className="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-medium text-slate-700">
                                    {product.sku}
                                </span>
                            ) : (
                                <span className="text-xs text-slate-400">Sans SKU</span>
                            )}
                            <span
                                className={`inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ${
                                    typeBadgeStyles[typeKey] ?? 'bg-slate-100 text-slate-700'
                                }`}
                            >
                                {shortTypeLabel[typeKey] ?? typeKey}
                            </span>
                            {(product.variants_count ?? 0) > 1 && (
                                <span className="inline-flex rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">
                                    {product.variants_count} variantes
                                </span>
                            )}
                        </div>
                    );
                },
            },
            {
                key: 'family',
                label: 'Famille',
                type: 'text',
                sortable: false,
                render: (product) => (
                    <div>
                        <div className="font-medium text-slate-700">
                            {product.family?.name ?? 'Sans famille'}
                        </div>
                        {product.sub_family && (
                            <div className="mt-0.5 text-xs text-slate-500">
                                {product.sub_family.name}
                            </div>
                        )}
                    </div>
                ),
            },
            {
                key: 'unit',
                label: 'Unité',
                type: 'text',
                align: 'center',
                sortable: false,
                render: (product) =>
                    product.unit ? (
                        <span
                            title={product.unit.name}
                            className="inline-flex rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-xs font-semibold text-slate-700"
                        >
                            {product.unit.symbol}
                        </span>
                    ) : (
                        <span className="text-xs text-slate-400">—</span>
                    ),
            },
            {
                key: 'image_link',
                label: 'Visuel',
                type: 'text',
                sortable: false,
                filterable: false,
                exportable: false,
                hidden: true,
                render: (product) =>
                    product.image_link ? (
                        <img
                            src={product.image_link}
                            alt={product.name}
                            className="h-11 w-14 rounded-lg object-cover ring-1 ring-slate-200"
                        />
                    ) : (
                        <div className="flex h-11 w-14 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                            <Package className="h-4 w-4" />
                        </div>
                    ),
            },
            {
                key: 'purchase_cost',
                label: 'Coût d’achat (DZD)',
                type: 'numeric',
                align: 'right',
                aggregates: ['sum'],
                formatAggregate: (val) => formatPrice(val),
                render: (product) => (
                    <span className="tabular-nums text-slate-700">
                        {formatPrice(product.purchase_cost)}
                    </span>
                ),
            },
            {
                key: 'effective_price',
                label: 'Prix de vente (DZD)',
                type: 'numeric',
                align: 'right',
                aggregates: ['sum'],
                formatAggregate: (val) => formatPrice(val),
                render: (product) => (
                    <span className="font-semibold tabular-nums text-slate-900">
                        {formatPrice(product.selling_price ?? product.price)}
                    </span>
                ),
            },
            {
                key: 'status',
                label: 'Statut',
                type: 'text',
                render: (product) => (
                    <span
                        className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${
                            product.status === 'sold'
                                ? 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20'
                                : 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'
                        }`}
                    >
                        {product.status === 'sold' ? 'Vendu' : 'Disponible'}
                    </span>
                ),
            },
            {
                key: 'is_active',
                label: 'Actif',
                type: 'boolean',
                align: 'center',
                render: (product) => (
                    <span
                        className={`inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ${
                            product.is_active === false
                                ? 'bg-slate-100 text-slate-500'
                                : 'bg-emerald-50 text-emerald-700'
                        }`}
                    >
                        {product.is_active === false ? 'Archivé' : 'Actif'}
                    </span>
                ),
            },
            {
                key: 'brand',
                label: 'Marque',
                type: 'text',
                sortable: false,
                hidden: true,
                render: (product) => product.brand?.name ?? '—',
            },
            {
                key: 'model',
                label: 'Modèle',
                type: 'text',
                hidden: true,
            },
            {
                key: 'color',
                label: 'Couleur',
                type: 'text',
                hidden: true,
            },
            {
                key: 'created_at',
                label: 'Créé le',
                type: 'date',
                hidden: true,
                render: (product) =>
                    product.created_at
                        ? new Date(product.created_at).toLocaleDateString('fr-DZ')
                        : '—',
            },
        ],
        [],
    );

    const staticParamsRecord = useMemo(() => {
        const out: Record<string, string> = {};
        (Object.keys(staticFilters) as Array<keyof StaticFilters>).forEach((k) => {
            if (staticFilters[k] !== '') {
                out[k] = staticFilters[k];
            }
        });
        return out;
    }, [staticFilters]);

    const dt = useDataTable<Product>({
        tableName: table?.name ?? 'products',
        endpoint: '/products',
        userId: authUser.id,
        columns,
        serverState: table?.state,
        staticParams: staticParamsRecord,
        perPageOptions: table?.perPageOptions ?? [10, 25, 50, 100],
    });

    const updateStaticField = <K extends keyof StaticFilters>(
        key: K,
        value: StaticFilters[K],
    ) => {
        const next: StaticFilters = { ...staticFilters, [key]: value };
        setStaticFilters(next);

        const cleaned: Record<string, string> = {};
        (Object.keys(next) as Array<keyof StaticFilters>).forEach((k) => {
            if (next[k] !== '') {
                cleaned[k] = next[k];
            }
        });

        dt.applyExternalStaticParams(cleaned, true);
    };

    const resetEverything = () => {
        setStaticFilters(emptyStaticFilters);
        dt.resetAllFilters({});
    };

    const extraChips: Array<{ key: string; label: string; onRemove: () => void }> = [];

    if (staticFilters.product_type !== '') {
        extraChips.push({
            key: 'product_type',
            label: `Type : ${shortTypeLabel[staticFilters.product_type] ?? staticFilters.product_type}`,
            onRemove: () => updateStaticField('product_type', ''),
        });
    }
    if (staticFilters.sub_family_id !== '') {
        extraChips.push({
            key: 'sub_family_id',
            label: `Sous-famille : ${subFamilies.find((x) => String(x.id) === staticFilters.sub_family_id)?.name ?? staticFilters.sub_family_id}`,
            onRemove: () => updateStaticField('sub_family_id', ''),
        });
    }

    const deleteSingleProduct = (id: number) => {
        if (window.confirm('Voulez-vous vraiment supprimer ce produit ?')) {
            router.delete(`/products/${id}`, { preserveScroll: true });
        }
    };

    const getRowActions = (product: Product): DataTableRowAction<Product>[] => {
        const actions: DataTableRowAction<Product>[] = [
            {
                key: 'details',
                label:
                    detailsProductId === product.id
                        ? 'Masquer les détails'
                        : 'Afficher les détails',
                icon: <Info className="h-3.5 w-3.5 text-slate-400" />,
                onClick: (row) =>
                    setDetailsProductId((prev) => (prev === row.id ? null : row.id)),
            },
        ];

        if (canManage(product)) {
            actions.push(
                {
                    key: 'edit',
                    label: 'Modifier / Variantes',
                    icon: <Pencil className="h-3.5 w-3.5 text-slate-400" />,
                    href: `/products/${product.id}/edit`,
                },
                {
                    key: 'delete',
                    label: 'Supprimer',
                    icon: <Trash2 className="h-3.5 w-3.5" />,
                    variant: 'danger',
                    onClick: (row) => deleteSingleProduct(row.id),
                },
            );
        }

        return actions;
    };

    const bulkActions: DataTableBulkAction[] = [
        {
            key: 'activate',
            label: 'Rendre actif au catalogue',
            icon: <CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" />,
            confirmTitle: 'Activer les produits sélectionnés au catalogue',
            confirmMessage:
                'Ces articles seront à nouveau proposés dans le catalogue actif.',
        },
        {
            key: 'deactivate',
            label: 'Archiver (retirer de la vente)',
            icon: <Power className="h-3.5 w-3.5 text-slate-600" />,
            confirmTitle: 'Archiver les produits sélectionnés',
            confirmMessage:
                'Ces articles seront conservés dans l’historique mais marqués comme archivés.',
        },
        {
            key: 'delete',
            label: 'Supprimer',
            icon: <Trash2 className="h-3.5 w-3.5" />,
            variant: 'danger',
            confirmTitle: 'Supprimer les produits sélectionnés',
            confirmMessage:
                'Seuls vos produits sans commande rattachée seront supprimés ; les autres seront protégés et listés dans le rapport.',
        },
    ];

    const handleBulkAction = (
        actionKey: string,
        selection: {
            all: boolean;
            ids: Array<number | string>;
            excludedIds: Array<number | string>;
        },
    ) => {
        const queryState = dt.buildQueryPayload({
            filters: dt.filters,
            sort: dt.sort,
            direction: dt.direction,
            perPage: dt.perPage,
            page: dt.page,
        });

        const payload: Record<string, string | boolean | Array<string | number> | unknown> =
            selection.all
                ? {
                      ...queryState,
                      action: actionKey,
                      all: true,
                      excluded_ids: selection.excludedIds,
                  }
                : {
                      action: actionKey,
                      all: false,
                      ids: selection.ids,
                  };

        setBulkProcessing(true);

        router.post('/products/bulk', payload as never, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                dt.clearSelection();
            },
            onFinish: () => {
                setBulkProcessing(false);
            },
        });
    };

    return (
        <StockLayout
            current="products"
            title="Catalogue des produits"
            subtitle={`${products.total} référence(s) · Devise DZD`}
            actions={
                canCreate && (
                    <Link
                        href="/products/create"
                        className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-slate-800"
                    >
                        <Plus className="h-4 w-4" />
                        Nouveau produit
                    </Link>
                )
            }
        >
            <Head title="Catalogue des produits" />

            <DataTable<Product>
                tableName={table?.name ?? 'products'}
                endpoint="/products"
                userId={authUser.id}
                rows={products.data}
                rowKey={(row) => row.id}
                columns={columns}
                pagination={{
                    current_page: products.current_page,
                    last_page: products.last_page,
                    per_page: products.per_page,
                    total: products.total,
                    from: products.from,
                    to: products.to,
                }}
                serverState={table?.state}
                perPageOptions={table?.perPageOptions ?? [10, 25, 50, 100]}
                aggregates={aggregates}
                selectionAggregatesUrl="/products/aggregates"
                controller={dt}
                selectable
                bulkActions={bulkActions}
                bulkProcessing={bulkProcessing}
                bulkReport={bulkReport}
                onDismissBulkReport={() => setBulkReport(null)}
                onExecuteBulkAction={handleBulkAction}
                exportUrl="/products/export"
                canExport={Boolean(can?.export)}
                getRowActions={getRowActions}
                extraFilterChips={extraChips}
                onResetAll={resetEverything}
                emptyMessage="Aucun produit trouvé pour ces critères."
                toolbarLeft={
                    <div className="flex flex-wrap items-center gap-2">
                        <select
                            aria-label="Filtrer par type de produit"
                            value={staticFilters.product_type}
                            onChange={(e) => updateStaticField('product_type', e.target.value)}
                            className="rounded-lg border border-slate-200 bg-slate-50/70 py-1.5 pl-2.5 pr-7 text-xs font-medium text-slate-700 focus:border-indigo-500 focus:bg-white focus:ring-indigo-500"
                        >
                            <option value="">Tous les types</option>
                            {productTypes.map((t) => (
                                <option key={t.value} value={t.value}>
                                    Type : {shortTypeLabel[t.value] ?? t.label}
                                </option>
                            ))}
                        </select>

                        <select
                            aria-label="Filtrer par sous-famille"
                            value={staticFilters.sub_family_id}
                            onChange={(e) => updateStaticField('sub_family_id', e.target.value)}
                            className="rounded-lg border border-slate-200 bg-slate-50/70 py-1.5 pl-2.5 pr-7 text-xs font-medium text-slate-700 focus:border-indigo-500 focus:bg-white focus:ring-indigo-500"
                        >
                            <option value="">Toutes les sous-familles</option>
                            {subFamilies.map((sf) => (
                                <option key={sf.id} value={String(sf.id)}>
                                    Sous-famille : {sf.name}
                                </option>
                            ))}
                        </select>
                    </div>
                }
                renderExpandedRow={(product) =>
                    detailsProductId === product.id ? (
                        <div>
                            <div className="grid grid-cols-1 gap-4 text-xs sm:grid-cols-3">
                                <div>
                                    <span className="text-slate-400">Type & Unité</span>
                                    <p className="mt-1 font-medium text-slate-900">
                                        {productTypeLabel(product.product_type)}
                                        {product.unit
                                            ? ` · ${product.unit.name} (${product.unit.symbol})`
                                            : ''}
                                    </p>
                                </div>
                                <div>
                                    <span className="text-slate-400">
                                        Marque, Modèle & Couleur
                                    </span>
                                    <p className="mt-1 font-medium text-slate-900">
                                        {[product.brand?.name, product.model, product.color]
                                            .filter(Boolean)
                                            .join(' · ') || 'Non renseigné'}
                                    </p>
                                </div>
                                <div>
                                    <span className="text-slate-400">Tarifs & Marge (DZD)</span>
                                    <p className="mt-1 font-medium text-slate-900">
                                        Coût d’achat : {formatPrice(product.purchase_cost)} · Prix de vente :{' '}
                                        {formatPrice(product.selling_price ?? product.price)}
                                    </p>
                                </div>
                            </div>
                            <p className="mt-3 whitespace-pre-wrap border-t border-slate-200/80 pt-3 text-xs text-slate-600">
                                {product.description?.trim() || 'Aucune description fournie.'}
                            </p>
                        </div>
                    ) : null
                }
            />
        </StockLayout>
    );
}
