import {
    AGGREGATE_LABELS,
    type AggregateMap,
    type AggregateType,
    type DataTableAggregates,
    type DataTableColumn,
} from './types';

interface DataTableSummaryProps<T> {
    columns: DataTableColumn<T>[];
    aggregates?: DataTableAggregates;
    selectionAggregates?: AggregateMap | null;
    selectedCount?: number;
    hasSelectionColumn: boolean;
    hasActionsColumn: boolean;
}

function defaultFormat(value: string | number | null | undefined, type: AggregateType): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    const numeric = Number(value);
    if (!Number.isFinite(numeric)) {
        return String(value);
    }

    if (type === 'count') {
        return new Intl.NumberFormat('fr-DZ', { maximumFractionDigits: 0 }).format(numeric);
    }

    return new Intl.NumberFormat('fr-DZ', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(numeric);
}

function renderCellAggregates<T>(
    column: DataTableColumn<T>,
    bucket: AggregateMap | undefined,
) {
    const declared = column.aggregates ?? [];
    if (declared.length === 0 || !bucket) {
        return null;
    }

    const colValues = bucket[column.key];
    if (!colValues) {
        return null;
    }

    return (
        <div className="flex flex-col gap-0.5 tabular-nums">
            {declared.map((agg) => {
                const raw = colValues[agg] ?? null;
                const formatted = column.formatAggregate
                    ? column.formatAggregate(raw, agg)
                    : defaultFormat(raw, agg);

                return (
                    <div key={agg} className="text-xs">
                        <span className="text-slate-500">{AGGREGATE_LABELS[agg]} : </span>
                        <span className="font-semibold text-slate-900">{formatted}</span>
                    </div>
                );
            })}
        </div>
    );
}

export default function DataTableSummary<T>({
    columns,
    aggregates,
    selectionAggregates = null,
    selectedCount = 0,
    hasSelectionColumn,
    hasActionsColumn,
}: DataTableSummaryProps<T>) {
    const hasAnyAggregate = columns.some((col) => (col.aggregates?.length ?? 0) > 0);

    if (!hasAnyAggregate || !aggregates) {
        return null;
    }

    const alignClass = (align?: 'left' | 'center' | 'right') =>
        align === 'right'
            ? 'text-right'
            : align === 'center'
              ? 'text-center'
              : 'text-left';

    const showSelectionRow = selectedCount > 0 && selectionAggregates !== null;

    return (
        <tfoot className="border-t-2 border-slate-200 bg-slate-50/90 text-xs">
            {showSelectionRow && (
                <tr className="border-b border-indigo-200 bg-indigo-50/80">
                    {hasSelectionColumn && <td className="px-4 py-2.5" />}
                    {columns.map((column, idx) => (
                        <td
                            key={column.key}
                            className={`px-4 py-2.5 ${alignClass(column.align)}`}
                        >
                            {idx === 0 ? (
                                <div className="space-y-0.5">
                                    <span className="block font-semibold uppercase tracking-wide text-indigo-800">
                                        Total sélection ({selectedCount})
                                    </span>
                                    {renderCellAggregates(column, selectionAggregates)}
                                </div>
                            ) : (
                                renderCellAggregates(column, selectionAggregates)
                            )}
                        </td>
                    ))}
                    {hasActionsColumn && <td className="px-4 py-2.5" />}
                </tr>
            )}

            <tr className="border-b border-slate-200/80">
                {hasSelectionColumn && <td className="px-4 py-2.5" />}
                {columns.map((column, idx) => (
                    <td
                        key={column.key}
                        className={`px-4 py-2.5 ${alignClass(column.align)}`}
                    >
                        {idx === 0 ? (
                            <div className="space-y-0.5">
                                <span className="block font-semibold uppercase tracking-wide text-slate-600">
                                    Total de la page
                                </span>
                                {renderCellAggregates(column, aggregates.page)}
                            </div>
                        ) : (
                            renderCellAggregates(column, aggregates.page)
                        )}
                    </td>
                ))}
                {hasActionsColumn && <td className="px-4 py-2.5" />}
            </tr>

            <tr>
                {hasSelectionColumn && <td className="px-4 py-2.5" />}
                {columns.map((column, idx) => (
                    <td
                        key={column.key}
                        className={`px-4 py-2.5 ${alignClass(column.align)}`}
                    >
                        {idx === 0 ? (
                            <div className="space-y-0.5">
                                <span className="block font-semibold uppercase tracking-wide text-indigo-700">
                                    Total global (filtré)
                                </span>
                                {renderCellAggregates(column, aggregates.global)}
                            </div>
                        ) : (
                            renderCellAggregates(column, aggregates.global)
                        )}
                    </td>
                ))}
                {hasActionsColumn && <td className="px-4 py-2.5" />}
            </tr>
        </tfoot>
    );
}
