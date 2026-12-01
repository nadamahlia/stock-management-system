import { Head } from '@inertiajs/react';
import DataTable from '@/components/DataTable/DataTable';
import type {
    DataTableAggregates,
    DataTableColumn,
    DataTablePaginationMeta,
    DataTableServerMeta,
} from '@/components/DataTable/types';
import StockLayout from '@/layouts/StockLayout';

interface DemoProduct {
    id: number;
    name: string;
    sku: string | null;
    selling_price: number | string | null;
    price: number | string | null;
    status: string;
    is_active: boolean;
}

interface DataTableTestProps {
    products?: {
        data: DemoProduct[];
        current_page: number;
        last_page: number;
        per_page?: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    table?: DataTableServerMeta;
    aggregates?: DataTableAggregates;
}

const columns: DataTableColumn<DemoProduct>[] = [
    { key: 'name', label: 'Produit', type: 'text' },
    { key: 'sku', label: 'SKU', type: 'text' },
    {
        key: 'effective_price',
        label: 'Tarif (DZD)',
        type: 'numeric',
        align: 'right',
        aggregates: ['sum', 'avg'],
        render: (row) => {
            const v = Number(row.selling_price ?? row.price ?? 0);
            return Number.isFinite(v) && (row.selling_price !== null || row.price !== null)
                ? `${new Intl.NumberFormat('fr-DZ', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v)} DA`
                : '—';
        },
    },
    { key: 'status', label: 'Statut', type: 'text' },
    {
        key: 'is_active',
        label: 'Actif',
        type: 'boolean',
        align: 'center',
        render: (row) => (row.is_active ? 'Oui' : 'Non'),
    },
];

export default function DataTableTest({
    products,
    table,
    aggregates,
}: DataTableTestProps) {
    const rows = products?.data ?? [];
    const pagination: DataTablePaginationMeta = products
        ? {
              current_page: products.current_page,
              last_page: products.last_page,
              per_page: products.per_page,
              total: products.total,
              from: products.from,
              to: products.to,
          }
        : {
              current_page: 1,
              last_page: 1,
              total: 0,
              from: null,
              to: null,
          };

    return (
        <StockLayout
            current="products"
            title="Démonstration DataTable générique"
            subtitle="Bac à sable serveur (filtrage typé, tri, pagination et agrégats SQL)."
        >
            <Head title="Test DataTable" />

            <DataTable<DemoProduct>
                tableName="datatable-demo"
                endpoint="/datatable-test"
                rows={rows}
                rowKey={(r) => r.id}
                columns={columns}
                pagination={pagination}
                serverState={table?.state}
                perPageOptions={table?.perPageOptions ?? [10, 25, 50, 100]}
                aggregates={aggregates}
            />
        </StockLayout>
    );
}
