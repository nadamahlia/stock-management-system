import { Plus, X } from 'lucide-react';
import {
    OPERATOR_LABELS,
    VALUELESS_OPERATORS,
    operatorsForType,
    type DataTableColumn,
    type DataTableFilter,
    type FilterOperator,
} from './types';

interface DataTableFiltersProps<T> {
    columns: DataTableColumn<T>[];
    filters: DataTableFilter[];
    hasSelectionColumn: boolean;
    hasActionsColumn: boolean;
    onSetFilter: (
        filterId: string | null,
        columnKey: string,
        operator: FilterOperator | '',
        value: string,
        immediate: boolean,
    ) => void;
    onAddFilter: (columnKey: string, defaultOperator: FilterOperator) => void;
    onRemoveFilter: (filterId: string) => void;
    onFlushEnter: () => void;
}

export default function DataTableFilters<T>({
    columns,
    filters,
    hasSelectionColumn,
    hasActionsColumn,
    onSetFilter,
    onAddFilter,
    onRemoveFilter,
    onFlushEnter,
}: DataTableFiltersProps<T>) {
    return (
        <tr className="border-b border-slate-200 bg-slate-50/70">
            {hasSelectionColumn && <th className="w-10 px-3 py-2" aria-label="Sélection" />}

            {columns.map((column) => {
                if (column.filterable === false) {
                    return (
                        <th
                            key={column.key}
                            className="px-3 py-2 align-top text-xs font-normal text-slate-400"
                        />
                    );
                }

                const allowedOperators =
                    column.operators && column.operators.length > 0
                        ? column.operators
                        : operatorsForType(column.type);

                const defaultOperator = allowedOperators[0];
                const colFilters = filters.filter((f) => f.column === column.key);

                // Always display at least one filter slot per filterable column.
                const slots: Array<DataTableFilter | null> =
                    colFilters.length > 0 ? colFilters : [null];

                return (
                    <th key={column.key} className="min-w-[150px] px-3 py-2 align-top">
                        <div className="flex flex-col gap-1.5">
                            {slots.map((slot, idx) => {
                                const currentOp = slot?.operator ?? '';
                                const currentVal = slot?.value ?? '';
                                const isValueless =
                                    currentOp !== '' &&
                                    VALUELESS_OPERATORS.includes(currentOp as FilterOperator);

                                return (
                                    <div key={slot?.id ?? `${column.key}-empty`} className="flex flex-col gap-1">
                                        <div className="flex items-center gap-1">
                                            <select
                                                aria-label={`Opérateur ${column.label}${idx > 0 ? ` (${idx + 1})` : ''}`}
                                                value={currentOp}
                                                onChange={(e) => {
                                                    const nextOp = e.target.value as FilterOperator | '';
                                                    const immediate =
                                                        nextOp === '' ||
                                                        VALUELESS_OPERATORS.includes(nextOp) ||
                                                        currentVal.trim() !== '';
                                                    onSetFilter(
                                                        slot?.id ?? null,
                                                        column.key,
                                                        nextOp,
                                                        currentVal,
                                                        immediate,
                                                    );
                                                }}
                                                className="w-full rounded-md border border-slate-200 bg-white px-2 py-1 text-xs font-normal text-slate-700 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500"
                                            >
                                                <option value="">Filtrer…</option>
                                                {allowedOperators.map((op) => (
                                                    <option key={op} value={op}>
                                                        {OPERATOR_LABELS[op]}
                                                    </option>
                                                ))}
                                            </select>

                                            {colFilters.length > 1 && slot && (
                                                <button
                                                    type="button"
                                                    onClick={() => onRemoveFilter(slot.id)}
                                                    title="Retirer cette condition"
                                                    aria-label={`Retirer condition ${column.label}`}
                                                    className="inline-flex shrink-0 items-center justify-center rounded-md border border-slate-200 bg-white p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                                                >
                                                    <X className="h-3 w-3" />
                                                </button>
                                            )}
                                        </div>

                                        {currentOp !== '' && !isValueless && (
                                            <>
                                                {column.type === 'boolean' ? (
                                                    <select
                                                        aria-label={`Valeur ${column.label}`}
                                                        value={currentVal}
                                                        onChange={(e) =>
                                                            onSetFilter(
                                                                slot?.id ?? null,
                                                                column.key,
                                                                currentOp as FilterOperator,
                                                                e.target.value,
                                                                true,
                                                            )
                                                        }
                                                        className="w-full rounded-md border border-slate-200 bg-white px-2 py-1 text-xs font-normal text-slate-700 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500"
                                                    >
                                                        <option value="">Choisir…</option>
                                                        <option value="1">Oui</option>
                                                        <option value="0">Non</option>
                                                    </select>
                                                ) : column.type === 'date' ? (
                                                    <input
                                                        type="date"
                                                        aria-label={`Valeur ${column.label}`}
                                                        value={currentVal}
                                                        onChange={(e) =>
                                                            onSetFilter(
                                                                slot?.id ?? null,
                                                                column.key,
                                                                currentOp as FilterOperator,
                                                                e.target.value,
                                                                true,
                                                            )
                                                        }
                                                        className="w-full rounded-md border border-slate-200 bg-white px-2 py-1 text-xs font-normal text-slate-700 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500"
                                                    />
                                                ) : (
                                                    <input
                                                        type={column.type === 'numeric' ? 'number' : 'text'}
                                                        step={column.type === 'numeric' ? 'any' : undefined}
                                                        aria-label={`Valeur ${column.label}${idx > 0 ? ` (${idx + 1})` : ''}`}
                                                        placeholder="Valeur…"
                                                        value={currentVal}
                                                        onChange={(e) =>
                                                            onSetFilter(
                                                                slot?.id ?? null,
                                                                column.key,
                                                                currentOp as FilterOperator,
                                                                e.target.value,
                                                                false,
                                                            )
                                                        }
                                                        onKeyDown={(e) => {
                                                            if (e.key === 'Enter') {
                                                                e.preventDefault();
                                                                onFlushEnter();
                                                            }
                                                        }}
                                                        className="w-full rounded-md border border-slate-200 bg-white px-2 py-1 text-xs font-normal text-slate-700 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500"
                                                    />
                                                )}
                                            </>
                                        )}
                                    </div>
                                );
                            })}

                            {(column.type === 'numeric' || column.type === 'date') &&
                                colFilters.length === 1 &&
                                defaultOperator && (
                                    <button
                                        type="button"
                                        onClick={() => onAddFilter(column.key, defaultOperator)}
                                        className="inline-flex items-center gap-1 self-start text-[11px] font-medium text-indigo-600 hover:text-indigo-800"
                                    >
                                        <Plus className="h-3 w-3" />
                                        Ajouter une borne (ET)
                                    </button>
                                )}
                        </div>
                    </th>
                );
            })}

            {hasActionsColumn && <th className="px-3 py-2" aria-label="Actions" />}
        </tr>
    );
}
