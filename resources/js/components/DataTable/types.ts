import type { ReactNode } from 'react';

export type ColumnType = 'text' | 'numeric' | 'boolean' | 'date';

export type FilterOperator =
    | 'contains'
    | 'not_contains'
    | 'starts_with'
    | 'ends_with'
    | 'eq'
    | 'neq'
    | 'gt'
    | 'lt'
    | 'gte'
    | 'lte'
    | 'is_null'
    | 'not_null';

export type AggregateType = 'sum' | 'count' | 'avg' | 'min' | 'max';

export const VALUELESS_OPERATORS: readonly FilterOperator[] = ['is_null', 'not_null'];

export const OPERATOR_LABELS: Record<FilterOperator, string> = {
    contains: 'Contient',
    not_contains: 'Ne contient pas',
    starts_with: 'Commence par',
    ends_with: 'Termine par',
    eq: 'Égal à',
    neq: 'Différent de',
    gt: 'Supérieur à',
    lt: 'Inférieur à',
    gte: 'Supérieur ou égal à',
    lte: 'Inférieur ou égal à',
    is_null: 'Est vide',
    not_null: 'Non vide',
};

export const AGGREGATE_LABELS: Record<AggregateType, string> = {
    sum: 'Somme',
    count: 'Nombre',
    avg: 'Moyenne',
    min: 'Min',
    max: 'Max',
};

export function operatorsForType(type: ColumnType): FilterOperator[] {
    switch (type) {
        case 'text':
            return ['contains', 'not_contains', 'starts_with', 'ends_with', 'is_null', 'not_null'];
        case 'numeric':
        case 'date':
            return ['eq', 'neq', 'gt', 'lt', 'gte', 'lte', 'is_null', 'not_null'];
        case 'boolean':
            return ['eq', 'is_null', 'not_null'];
    }
}

export interface DataTableColumn<T = Record<string, unknown>> {
    key: string;
    label: string;
    type: ColumnType;
    align?: 'left' | 'center' | 'right';
    sortable?: boolean;
    filterable?: boolean;
    exportable?: boolean;
    hidden?: boolean;
    aggregates?: AggregateType[];
    operators?: FilterOperator[];
    formatAggregate?: (value: string | number | null, type: AggregateType) => string;
    render?: (row: T) => ReactNode;
}

export interface DataTableFilter {
    id: string;
    column: string;
    operator: FilterOperator;
    value: string;
}

export interface DataTableServerFilter {
    column: string;
    operator: FilterOperator;
    value: string | null;
}

export interface DataTableServerState {
    filters: DataTableServerFilter[];
    sort: string | null;
    direction: 'asc' | 'desc';
    per_page: number;
    page: number;
}

export interface DataTableServerMeta {
    name: string;
    columns?: Array<{
        key: string;
        label: string;
        type: ColumnType;
        sortable: boolean;
        filterable: boolean;
        exportable: boolean;
        hidden: boolean;
        align: 'left' | 'center' | 'right';
        aggregates: AggregateType[];
        operators: FilterOperator[];
    }>;
    perPageOptions?: number[];
    state: DataTableServerState;
}

export interface DataTablePaginationMeta {
    current_page: number;
    last_page: number;
    per_page?: number;
    total: number;
    from: number | null;
    to: number | null;
}

export type AggregateMap = Record<string, Partial<Record<AggregateType, string | number | null>>>;

export interface DataTableAggregates {
    page: AggregateMap;
    global: AggregateMap;
}

export interface DataTableRowAction<T> {
    key: string;
    label: string;
    icon?: ReactNode;
    href?: string;
    variant?: 'default' | 'danger';
    onClick?: (row: T) => void;
}

export interface DataTableBulkAction {
    key: string;
    label: string;
    icon?: ReactNode;
    variant?: 'default' | 'danger';
    confirmTitle: string;
    confirmMessage: string;
}

export interface BulkActionReport {
    action: string;
    total: number;
    succeeded: number;
    refused: number;
    refused_rows: Array<{
        id: number | string;
        label: string;
        reason: string;
    }>;
}
