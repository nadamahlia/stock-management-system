import { Link } from '@inertiajs/react';
import axios from 'axios';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    Loader2,
    MoreVertical,
    RotateCcw,
    X,
} from 'lucide-react';
import { Fragment, useEffect, useRef, useState, type ReactNode } from 'react';
import DataTableBulkBar from './DataTableBulkBar';
import DataTableColumnToggle from './DataTableColumnToggle';
import DataTableExportButton from './DataTableExportButton';
import DataTableFilters from './DataTableFilters';
import DataTablePagination from './DataTablePagination';
import DataTableSummary from './DataTableSummary';
import {
    OPERATOR_LABELS,
    VALUELESS_OPERATORS,
    type AggregateMap,
    type BulkActionReport,
    type DataTableAggregates,
    type DataTableBulkAction,
    type DataTableColumn,
    type DataTablePaginationMeta,
    type DataTableRowAction,
    type DataTableServerState,
} from './types';
import { useDataTable } from './useDataTable';

export type DataTableController<T> = ReturnType<typeof useDataTable<T>>;

export interface DataTableProps<T> {
    tableName: string;
    endpoint: string;
    userId?: number | string | null;
    rows: T[];
    rowKey: (row: T) => number | string;
    columns: DataTableColumn<T>[];
    pagination: DataTablePaginationMeta;
    serverState?: DataTableServerState;
    perPageOptions?: number[];
    aggregates?: DataTableAggregates;
    selectionAggregatesUrl?: string;
    controller?: DataTableController<T>;
    selectable?: boolean;
    bulkActions?: DataTableBulkAction[];
    bulkProcessing?: boolean;
    bulkReport?: BulkActionReport | null;
    onDismissBulkReport?: () => void;
    onExecuteBulkAction?: (
        actionKey: string,
        selection: {
            all: boolean;
            ids: Array<number | string>;
            excludedIds: Array<number | string>;
        },
    ) => void;
    exportUrl?: string;
    canExport?: boolean;
    getRowActions?: (row: T) => DataTableRowAction<T>[];
    renderExpandedRow?: (row: T) => ReactNode;
    emptyMessage?: string;
    extraFilterChips?: Array<{ key: string; label: string; onRemove: () => void }>;
    onResetAll?: () => void;
    toolbarLeft?: ReactNode;
}

export default function DataTable<T>({
    tableName,
    endpoint,
    userId = null,
    rows,
    rowKey,
    columns,
    pagination,
    serverState,
    perPageOptions = [10, 25, 50, 100],
    aggregates,
    selectionAggregatesUrl,
    controller: externalController,
    selectable = false,
    bulkActions = [],
    bulkProcessing = false,
    bulkReport = null,
    onDismissBulkReport,
    onExecuteBulkAction,
    exportUrl,
    canExport = false,
    getRowActions,
    renderExpandedRow,
    emptyMessage = 'Aucun résultat trouvé pour ces critères.',
    extraFilterChips = [],
    onResetAll,
    toolbarLeft,
}: DataTableProps<T>) {
    const internalController = useDataTable<T>({
        tableName,
        endpoint,
        userId,
        columns,
        serverState,
        perPageOptions,
    });

    const dt = externalController ?? internalController;

    const [openActionRowId, setOpenActionRowId] = useState<number | string | null>(null);
    const tableRef = useRef<HTMLDivElement | null>(null);

    useEffect(() => {
        if (openActionRowId === null) return;

        const closeOnOutsideClick = (event: MouseEvent) => {
            if (tableRef.current && !tableRef.current.contains(event.target as Node)) {
                setOpenActionRowId(null);
            }
        };

        const closeOnEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpenActionRowId(null);
            }
        };

        document.addEventListener('mousedown', closeOnOutsideClick);
        document.addEventListener('keydown', closeOnEscape);
        return () => {
            document.removeEventListener('mousedown', closeOnOutsideClick);
            document.removeEventListener('keydown', closeOnEscape);
        };
    }, [openActionRowId]);

    const visibleColumns = dt.visibleColumns;
    const hasActionsColumn = Boolean(getRowActions);

    const pageRowIds = rows.map((row) => rowKey(row));
    const allPageSelected =
        pageRowIds.length > 0 && pageRowIds.every((id) => dt.isRowSelected(id));

    const totalSelected = dt.selectedCount(pagination.total);

    const totalActiveFiltersCount = dt.activeFilters.length + extraFilterChips.length;

    const columnByKey = new Map(columns.map((c) => [c.key, c]));

    const queryPayload = dt.buildQueryPayload({
        filters: dt.filters,
        sort: dt.sort,
        direction: dt.direction,
        perPage: dt.perPage,
        page: dt.page,
    });

    const [selectionAggregates, setSelectionAggregates] = useState<AggregateMap | null>(null);

    useEffect(() => {
        if (!selectionAggregatesUrl || totalSelected === 0) {
            setSelectionAggregates(null);
            return;
        }

        const abortController = new AbortController();
        const params = dt.selectAllFiltered
            ? {
                  ...queryPayload,
                  all: 1,
                  excluded_ids: dt.excludedIds,
              }
            : {
                  ids: dt.selectedIds,
              };

        axios
            .get<{ selected?: AggregateMap }>(selectionAggregatesUrl, {
                params,
                signal: abortController.signal,
            })
            .then((res) => {
                setSelectionAggregates(res.data?.selected ?? null);
            })
            .catch(() => {
                // Ignore aborted or transient aggregate requests.
            });

        return () => abortController.abort();
    }, [
        selectionAggregatesUrl,
        totalSelected,
        dt.selectAllFiltered,
        dt.selectedIds,
        dt.excludedIds,
    ]);

    const totalColSpan =
        visibleColumns.length + (selectable ? 1 : 0) + (hasActionsColumn ? 1 : 0);

    const alignClass = (align?: 'left' | 'center' | 'right') =>
        align === 'right'
            ? 'text-right'
            : align === 'center'
              ? 'text-center'
              : 'text-left';

    return (
        <div ref={tableRef} className="space-y-3">
            {/* Top Controls: Active filter chips + Column Eye Toggle + Excel Export */}
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-2xs">
                <div className="flex flex-wrap items-center gap-2">
                    {toolbarLeft}

                    {totalActiveFiltersCount > 0 && (
                        <>
                            <span className="inline-flex items-center rounded-full bg-indigo-600 px-2 py-0.5 text-[11px] font-semibold text-white">
                                {totalActiveFiltersCount} filtre(s) actif(s)
                            </span>

                            {extraFilterChips.map((chip) => (
                                <span
                                    key={chip.key}
                                    className="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700"
                                >
                                    {chip.label}
                                    <button
                                        type="button"
                                        onClick={chip.onRemove}
                                        aria-label={`Supprimer le filtre ${chip.label}`}
                                        className="ml-0.5 rounded-full p-0.5 hover:bg-indigo-100"
                                    >
                                        <X className="h-3 w-3" />
                                    </button>
                                </span>
                            ))}

                            {dt.activeFilters.map((filter) => {
                                const colLabel =
                                    columnByKey.get(filter.column)?.label ?? filter.column;
                                const opLabel = OPERATOR_LABELS[filter.operator];
                                const chipText = VALUELESS_OPERATORS.includes(filter.operator)
                                    ? `${colLabel} : ${opLabel}`
                                    : `${colLabel} · ${opLabel} « ${filter.value} »`;

                                return (
                                    <span
                                        key={filter.id}
                                        className="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700"
                                    >
                                        {chipText}
                                        <button
                                            type="button"
                                            onClick={() => dt.removeFilter(filter.id)}
                                            aria-label={`Supprimer le filtre ${chipText}`}
                                            className="ml-0.5 rounded-full p-0.5 hover:bg-indigo-100"
                                        >
                                            <X className="h-3 w-3" />
                                        </button>
                                    </span>
                                );
                            })}

                            <button
                                type="button"
                                onClick={() => {
                                    if (onResetAll) {
                                        onResetAll();
                                    } else {
                                        dt.resetAllFilters();
                                    }
                                }}
                                className="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                            >
                                <RotateCcw className="h-3.5 w-3.5" />
                                Réinitialiser
                            </button>
                        </>
                    )}

                    {totalActiveFiltersCount === 0 && !toolbarLeft && (
                        <span className="text-xs text-slate-500">
                            Aucun filtre de colonne actif
                        </span>
                    )}
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <DataTableColumnToggle
                        columns={columns}
                        hiddenColumnKeys={dt.hiddenColumnKeys}
                        onToggleColumn={dt.toggleColumnVisibility}
                        onResetColumns={dt.resetColumnVisibility}
                    />

                    {exportUrl && (
                        <DataTableExportButton
                            exportUrl={exportUrl}
                            canExport={canExport}
                            queryPayload={queryPayload}
                            visibleColumns={visibleColumns}
                            selectedIds={dt.selectedIds}
                            selectAllFiltered={dt.selectAllFiltered}
                            excludedIds={dt.excludedIds}
                        />
                    )}
                </div>
            </div>

            {/* Bulk Selection & Actions Bar */}
            {selectable && (
                <DataTableBulkBar
                    selectedCount={totalSelected}
                    totalFiltered={pagination.total}
                    pageRowCount={rows.length}
                    allPageSelected={allPageSelected}
                    selectAllFiltered={dt.selectAllFiltered}
                    actions={bulkActions}
                    processing={bulkProcessing}
                    report={bulkReport}
                    onSelectAllMatching={dt.selectAllMatching}
                    onClearSelection={dt.clearSelection}
                    onDismissReport={onDismissBulkReport}
                    onExecuteAction={(actionKey) =>
                        onExecuteBulkAction?.(actionKey, {
                            all: dt.selectAllFiltered,
                            ids: dt.selectedIds,
                            excludedIds: dt.excludedIds,
                        })
                    }
                />
            )}

            {/* Table Card */}
            <div className="relative overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                {/* Non-destructive loading indicator: keeps existing rows visible */}
                {dt.loading && (
                    <div
                        role="status"
                        aria-live="polite"
                        className="flex items-center gap-2 border-b border-indigo-100 bg-indigo-50/90 px-4 py-1.5 text-xs font-medium text-indigo-700"
                    >
                        <Loader2 className="h-3.5 w-3.5 animate-spin" />
                        Mise à jour des résultats…
                    </div>
                )}

                <div className="overflow-x-auto">
                    <table className="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                {selectable && (
                                    <th className="w-10 px-4 py-3.5">
                                        <input
                                            type="checkbox"
                                            aria-label="Sélectionner la page"
                                            checked={allPageSelected}
                                            onChange={(e) =>
                                                dt.togglePageRows(pageRowIds, e.target.checked)
                                            }
                                            className="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                        />
                                    </th>
                                )}

                                {visibleColumns.map((column) => {
                                    const isSorted = dt.sort === column.key;
                                    const isSortable = column.sortable !== false;
                                    const ariaSort = isSorted
                                        ? dt.direction === 'asc'
                                            ? 'ascending'
                                            : 'descending'
                                        : 'none';

                                    return (
                                        <th
                                            key={column.key}
                                            aria-sort={isSortable ? ariaSort : undefined}
                                            className={`px-4 py-3.5 ${alignClass(column.align)}`}
                                        >
                                            {isSortable ? (
                                                <button
                                                    type="button"
                                                    onClick={() => dt.toggleSort(column.key)}
                                                    className={`inline-flex items-center gap-1.5 font-semibold uppercase tracking-wider transition hover:text-slate-900 ${
                                                        isSorted ? 'text-indigo-700' : 'text-slate-500'
                                                    }`}
                                                >
                                                    <span>{column.label}</span>
                                                    {isSorted ? (
                                                        dt.direction === 'asc' ? (
                                                            <ArrowUp className="h-3.5 w-3.5" />
                                                        ) : (
                                                            <ArrowDown className="h-3.5 w-3.5" />
                                                        )
                                                    ) : (
                                                        <ArrowUpDown className="h-3.5 w-3.5 opacity-45" />
                                                    )}
                                                </button>
                                            ) : (
                                                <span>{column.label}</span>
                                            )}
                                        </th>
                                    );
                                })}

                                {hasActionsColumn && (
                                    <th className="px-4 py-3.5 text-right">Actions</th>
                                )}
                            </tr>

                            {/* Per-column filter row directly under header */}
                            <DataTableFilters
                                columns={visibleColumns}
                                filters={dt.filters}
                                hasSelectionColumn={selectable}
                                hasActionsColumn={hasActionsColumn}
                                onSetFilter={dt.setColumnSingleFilter}
                                onAddFilter={dt.addColumnFilter}
                                onRemoveFilter={dt.removeFilter}
                                onFlushEnter={dt.flushPending}
                            />
                        </thead>

                        <tbody
                            className={`divide-y divide-slate-100 transition-opacity ${
                                dt.loading ? 'opacity-60' : 'opacity-100'
                            }`}
                        >
                            {rows.map((row) => {
                                const id = rowKey(row);
                                const selected = selectable && dt.isRowSelected(id);
                                const rowActions = getRowActions ? getRowActions(row) : [];
                                const expanded = renderExpandedRow ? renderExpandedRow(row) : null;

                                return (
                                    <Fragment key={String(id)}>
                                        <tr
                                            onContextMenu={(e) => {
                                                if (!hasActionsColumn || rowActions.length === 0) {
                                                    return;
                                                }
                                                e.preventDefault();
                                                setOpenActionRowId(id);
                                            }}
                                            className={`transition-colors hover:bg-slate-50/80 ${
                                                selected ? 'bg-indigo-50/40' : ''
                                            }`}
                                        >
                                            {selectable && (
                                                <td className="px-4 py-3.5">
                                                    <input
                                                        type="checkbox"
                                                        aria-label={`Sélectionner la ligne ${id}`}
                                                        checked={selected}
                                                        onChange={() => dt.toggleRow(id)}
                                                        className="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                    />
                                                </td>
                                            )}

                                            {visibleColumns.map((column) => {
                                                const rawVal = (row as Record<string, unknown>)[
                                                    column.key
                                                ];

                                                return (
                                                    <td
                                                        key={column.key}
                                                        className={`px-4 py-3.5 ${alignClass(column.align)}`}
                                                    >
                                                        {column.render
                                                            ? column.render(row)
                                                            : rawVal === null ||
                                                                rawVal === undefined ||
                                                                rawVal === ''
                                                              ? '—'
                                                              : String(rawVal)}
                                                    </td>
                                                );
                                            })}

                                            {hasActionsColumn && (
                                                <td className="relative px-4 py-3.5 text-right">
                                                    {rowActions.length > 0 && (
                                                        <>
                                                            <button
                                                                type="button"
                                                                aria-expanded={openActionRowId === id}
                                                                aria-label={`Actions pour la ligne ${id}`}
                                                                onClick={() =>
                                                                    setOpenActionRowId(
                                                                        openActionRowId === id ? null : id,
                                                                    )
                                                                }
                                                                className="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-slate-50 hover:text-slate-900"
                                                            >
                                                                <MoreVertical className="h-4 w-4" />
                                                            </button>

                                                            {openActionRowId === id && (
                                                                <div
                                                                    role="menu"
                                                                    className="absolute right-4 top-12 z-20 w-48 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-lg"
                                                                >
                                                                    {rowActions.map((act) =>
                                                                        act.href ? (
                                                                            <Link
                                                                                key={act.key}
                                                                                href={act.href}
                                                                                onClick={() =>
                                                                                    setOpenActionRowId(null)
                                                                                }
                                                                                className="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                                                            >
                                                                                {act.icon}
                                                                                {act.label}
                                                                            </Link>
                                                                        ) : (
                                                                            <button
                                                                                key={act.key}
                                                                                type="button"
                                                                                onClick={() => {
                                                                                    setOpenActionRowId(null);
                                                                                    act.onClick?.(row);
                                                                                }}
                                                                                className={`flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium ${
                                                                                    act.variant === 'danger'
                                                                                        ? 'text-rose-600 hover:bg-rose-50'
                                                                                        : 'text-slate-700 hover:bg-slate-50'
                                                                                }`}
                                                                            >
                                                                                {act.icon}
                                                                                {act.label}
                                                                            </button>
                                                                        ),
                                                                    )}
                                                                </div>
                                                            )}
                                                        </>
                                                    )}
                                                </td>
                                            )}
                                        </tr>

                                        {expanded !== null && expanded !== undefined && (
                                            <tr className="bg-slate-50/90">
                                                <td colSpan={totalColSpan} className="px-6 py-4">
                                                    {expanded}
                                                </td>
                                            </tr>
                                        )}
                                    </Fragment>
                                );
                            })}

                            {rows.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={totalColSpan}
                                        className="px-6 py-12 text-center text-sm text-slate-500"
                                    >
                                        {emptyMessage}
                                    </td>
                                </tr>
                            )}
                        </tbody>

                        <DataTableSummary
                            columns={visibleColumns}
                            aggregates={aggregates}
                            selectionAggregates={selectionAggregates}
                            selectedCount={totalSelected}
                            hasSelectionColumn={selectable}
                            hasActionsColumn={hasActionsColumn}
                        />
                    </table>
                </div>

                {/* Pagination Footer */}
                <DataTablePagination
                    pagination={pagination}
                    perPage={dt.perPage}
                    perPageOptions={perPageOptions}
                    onPageChange={dt.goToPage}
                    onPerPageChange={dt.changePerPage}
                />
            </div>
        </div>
    );
}
