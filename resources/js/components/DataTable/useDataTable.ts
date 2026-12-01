import { router } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
    VALUELESS_OPERATORS,
    type DataTableColumn,
    type DataTableFilter,
    type DataTableServerFilter,
    type DataTableServerState,
    type FilterOperator,
} from './types';

export interface CancelTokenLike {
    cancel: () => void;
}

export interface VisitCallbacks {
    preserveState: boolean;
    preserveScroll: boolean;
    replace: boolean;
    onCancelToken: (token: CancelTokenLike) => void;
    onSuccess: (page: unknown) => void;
    onError: () => void;
    onFinish: () => void;
}

export type NavigateFn = (
    url: string,
    params: Record<string, unknown>,
    options: VisitCallbacks,
) => void;

export interface UseDataTableOptions<T> {
    tableName: string;
    endpoint: string;
    userId?: number | string | null;
    columns: DataTableColumn<T>[];
    serverState?: DataTableServerState;
    staticParams?: Record<string, string>;
    perPageOptions?: number[];
    debounceMs?: number;
    navigate?: NavigateFn;
}

let filterCounter = 0;
function nextFilterId(): string {
    filterCounter += 1;
    return `dtf_${filterCounter}`;
}

function toClientFilters(serverFilters: DataTableServerFilter[] | undefined): DataTableFilter[] {
    if (!serverFilters || serverFilters.length === 0) {
        return [];
    }

    return serverFilters.map((f) => ({
        id: nextFilterId(),
        column: f.column,
        operator: f.operator,
        value: f.value ?? '',
    }));
}

function isEffectiveFilter(filter: DataTableFilter): boolean {
    if (!filter.column || !filter.operator) {
        return false;
    }

    if (VALUELESS_OPERATORS.includes(filter.operator)) {
        return true;
    }

    return filter.value.trim() !== '';
}

const defaultNavigate: NavigateFn = (url, params, options) => {
    router.get(url, params as Record<string, string>, {
        queryStringArrayFormat: 'indices',
        preserveState: options.preserveState,
        preserveScroll: options.preserveScroll,
        replace: options.replace,
        onCancelToken: (token) => options.onCancelToken(token as CancelTokenLike),
        onSuccess: (page) => options.onSuccess(page),
        onError: () => options.onError(),
        onFinish: () => options.onFinish(),
    });
};

export function useDataTable<T>({
    tableName,
    endpoint,
    userId = null,
    columns,
    serverState,
    staticParams = {},
    perPageOptions = [10, 25, 50, 100],
    debounceMs = 350,
    navigate = defaultNavigate,
}: UseDataTableOptions<T>) {
    const [filters, setFilters] = useState<DataTableFilter[]>(() =>
        toClientFilters(serverState?.filters),
    );
    const [sort, setSort] = useState<string | null>(serverState?.sort ?? null);
    const [direction, setDirection] = useState<'asc' | 'desc'>(
        serverState?.direction ?? 'asc',
    );
    const [perPage, setPerPage] = useState<number>(serverState?.per_page ?? 25);
    const [page, setPage] = useState<number>(serverState?.page ?? 1);
    const [loading, setLoading] = useState<boolean>(false);

    // Cross-page row selection
    const [selectedIds, setSelectedIds] = useState<Array<number | string>>([]);
    const [selectAllFiltered, setSelectAllFiltered] = useState<boolean>(false);
    const [excludedIds, setExcludedIds] = useState<Array<number | string>>([]);

    // Column visibility stored per user and per table
    const storageKey = `datatable:columns:${tableName}:${userId ?? 'guest'}`;

    const [hiddenColumnKeys, setHiddenColumnKeys] = useState<string[]>(() => {
        const defaultHidden = columns
            .filter((col) => col.hidden)
            .map((col) => col.key);

        if (typeof window === 'undefined') {
            return defaultHidden;
        }

        try {
            const raw = window.localStorage.getItem(storageKey);
            if (!raw) {
                return defaultHidden;
            }
            const parsed: unknown = JSON.parse(raw);
            if (Array.isArray(parsed) && parsed.every((k) => typeof k === 'string')) {
                return parsed;
            }
        } catch {
            // Ignore malformed storage entries.
        }

        return defaultHidden;
    });

    useEffect(() => {
        if (typeof window === 'undefined') {
            return;
        }
        try {
            window.localStorage.setItem(storageKey, JSON.stringify(hiddenColumnKeys));
        } catch {
            // Ignore quota errors.
        }
    }, [hiddenColumnKeys, storageKey]);

    // Sync page if server clamped an out-of-range page.
    useEffect(() => {
        if (serverState?.page && serverState.page !== page && !loading) {
            setPage(serverState.page);
        }
    }, [serverState?.page]);

    // Stale-response & cancellation tracking
    const cancelTokenRef = useRef<CancelTokenLike | null>(null);
    const requestSeqRef = useRef<number>(0);
    const committedSeqRef = useRef<number>(0);
    const debounceTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

    const staticParamsRef = useRef<Record<string, string>>(staticParams);
    staticParamsRef.current = staticParams;

    const clearDebounce = useCallback(() => {
        if (debounceTimerRef.current !== null) {
            clearTimeout(debounceTimerRef.current);
            debounceTimerRef.current = null;
        }
    }, []);

    useEffect(() => {
        return () => {
            clearDebounce();
            cancelTokenRef.current?.cancel();
        };
    }, [clearDebounce]);

    const buildQueryPayload = useCallback(
        (next: {
            filters: DataTableFilter[];
            sort: string | null;
            direction: 'asc' | 'desc';
            perPage: number;
            page: number;
            extraStatic?: Record<string, string>;
        }): Record<string, unknown> => {
            const payload: Record<string, unknown> = {};
            const mergedStatic = next.extraStatic ?? staticParamsRef.current;

            Object.entries(mergedStatic).forEach(([k, v]) => {
                if (v !== '' && v !== undefined && v !== null) {
                    payload[k] = v;
                }
            });

            const serializedFilters = next.filters
                .filter(isEffectiveFilter)
                .map((f) => ({
                    column: f.column,
                    operator: f.operator,
                    ...(VALUELESS_OPERATORS.includes(f.operator)
                        ? {}
                        : { value: f.value.trim() }),
                }));

            if (serializedFilters.length > 0) {
                payload.filters = serializedFilters;
            }

            if (next.sort) {
                payload.sort = next.sort;
                payload.direction = next.direction;
            }

            if (next.perPage !== 25) {
                payload.per_page = next.perPage;
            }

            if (next.page > 1) {
                payload.page = next.page;
            }

            return payload;
        },
        [],
    );

    const dispatchVisit = useCallback(
        (
            next: {
                filters: DataTableFilter[];
                sort: string | null;
                direction: 'asc' | 'desc';
                perPage: number;
                page: number;
                extraStatic?: Record<string, string>;
            },
            onCommitted?: (pageData: unknown) => void,
        ) => {
            clearDebounce();

            // Cancel any in-flight visit so stale responses cannot overwrite newer state.
            cancelTokenRef.current?.cancel();
            cancelTokenRef.current = null;

            const seq = ++requestSeqRef.current;
            setLoading(true);

            const params = buildQueryPayload(next);

            navigate(endpoint, params, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onCancelToken: (token) => {
                    if (seq === requestSeqRef.current) {
                        cancelTokenRef.current = token;
                    } else {
                        // A newer request already started; cancel immediately.
                        token.cancel();
                    }
                },
                onSuccess: (pageData) => {
                    if (seq < requestSeqRef.current) {
                        // Stale response arrived out of order — ignore completely.
                        return;
                    }
                    committedSeqRef.current = seq;
                    onCommitted?.(pageData);
                },
                onError: () => {
                    if (seq === requestSeqRef.current) {
                        setLoading(false);
                    }
                },
                onFinish: () => {
                    if (seq === requestSeqRef.current) {
                        setLoading(false);
                        cancelTokenRef.current = null;
                    }
                },
            });
        },
        [buildQueryPayload, clearDebounce, endpoint, navigate],
    );

    const scheduleVisit = useCallback(
        (
            next: {
                filters: DataTableFilter[];
                sort: string | null;
                direction: 'asc' | 'desc';
                perPage: number;
                page: number;
                extraStatic?: Record<string, string>;
            },
            immediate: boolean,
        ) => {
            clearDebounce();
            if (immediate) {
                dispatchVisit(next);
                return;
            }

            debounceTimerRef.current = setTimeout(() => {
                debounceTimerRef.current = null;
                dispatchVisit(next);
            }, debounceMs);
        },
        [clearDebounce, debounceMs, dispatchVisit],
    );

    // Snapshot refs for synchronous flush (e.g. Enter key)
    const stateRef = useRef({ filters, sort, direction, perPage, page });
    stateRef.current = { filters, sort, direction, perPage, page };

    const flushPending = useCallback(() => {
        const s = stateRef.current;
        dispatchVisit({
            filters: s.filters,
            sort: s.sort,
            direction: s.direction,
            perPage: s.perPage,
            page: 1,
        });
        setPage(1);
    }, [dispatchVisit]);

    const updateFilters = useCallback(
        (nextFilters: DataTableFilter[], immediate: boolean) => {
            setFilters(nextFilters);
            setPage(1);
            if (selectAllFiltered) {
                setSelectAllFiltered(false);
                setExcludedIds([]);
            }
            scheduleVisit(
                {
                    filters: nextFilters,
                    sort: stateRef.current.sort,
                    direction: stateRef.current.direction,
                    perPage: stateRef.current.perPage,
                    page: 1,
                },
                immediate,
            );
        },
        [scheduleVisit, selectAllFiltered],
    );

    const setColumnSingleFilter = useCallback(
        (
            filterId: string | null,
            columnKey: string,
            operator: FilterOperator | '',
            value: string,
            immediate: boolean,
        ) => {
            const current = stateRef.current.filters;
            let next: DataTableFilter[];

            if (operator === '') {
                next = filterId
                    ? current.filter((f) => f.id !== filterId)
                    : current.filter((f) => f.column !== columnKey);
                updateFilters(next, true);
                return;
            }

            const previousFilter = filterId
                ? current.find((f) => f.id === filterId)
                : undefined;
            const wasEffective = previousFilter ? isEffectiveFilter(previousFilter) : false;

            const newValue = VALUELESS_OPERATORS.includes(operator) ? '' : value;
            const nextFilterObj: DataTableFilter = {
                id: previousFilter?.id ?? nextFilterId(),
                column: columnKey,
                operator,
                value: newValue,
            };

            if (previousFilter) {
                next = current.map((f) => (f.id === previousFilter.id ? nextFilterObj : f));
            } else {
                next = [...current, nextFilterObj];
            }

            // Do not fire a server visit when an operator requiring a value is just selected with an empty value.
            if (!wasEffective && !isEffectiveFilter(nextFilterObj)) {
                setFilters(next);
                return;
            }

            updateFilters(next, immediate);
        },
        [updateFilters],
    );

    const addColumnFilter = useCallback(
        (columnKey: string, defaultOperator: FilterOperator) => {
            const next: DataTableFilter[] = [
                ...stateRef.current.filters,
                {
                    id: nextFilterId(),
                    column: columnKey,
                    operator: defaultOperator,
                    value: '',
                },
            ];
            setFilters(next);
            if (VALUELESS_OPERATORS.includes(defaultOperator)) {
                updateFilters(next, true);
            }
        },
        [updateFilters],
    );

    const removeFilter = useCallback(
        (filterId: string) => {
            const next = stateRef.current.filters.filter((f) => f.id !== filterId);
            updateFilters(next, true);
        },
        [updateFilters],
    );

    const resetAllFilters = useCallback(
        (emptyStaticParams: Record<string, string> = {}) => {
            setFilters([]);
            setSort(null);
            setDirection('asc');
            setPage(1);
            setSelectAllFiltered(false);
            setExcludedIds([]);
            dispatchVisit({
                filters: [],
                sort: null,
                direction: 'asc',
                perPage: stateRef.current.perPage,
                page: 1,
                extraStatic: emptyStaticParams,
            });
        },
        [dispatchVisit],
    );

    const applyExternalStaticParams = useCallback(
        (nextStaticParams: Record<string, string>, immediate: boolean) => {
            staticParamsRef.current = nextStaticParams;
            setPage(1);
            if (selectAllFiltered) {
                setSelectAllFiltered(false);
                setExcludedIds([]);
            }
            scheduleVisit(
                {
                    filters: stateRef.current.filters,
                    sort: stateRef.current.sort,
                    direction: stateRef.current.direction,
                    perPage: stateRef.current.perPage,
                    page: 1,
                    extraStatic: nextStaticParams,
                },
                immediate,
            );
        },
        [scheduleVisit, selectAllFiltered],
    );

    const toggleSort = useCallback(
        (columnKey: string) => {
            const currentSort = stateRef.current.sort;
            const currentDir = stateRef.current.direction;

            let nextSort: string | null = columnKey;
            let nextDir: 'asc' | 'desc' = 'asc';

            if (currentSort === columnKey) {
                nextDir = currentDir === 'asc' ? 'desc' : 'asc';
            }

            setSort(nextSort);
            setDirection(nextDir);
            setPage(1);

            dispatchVisit({
                filters: stateRef.current.filters,
                sort: nextSort,
                direction: nextDir,
                perPage: stateRef.current.perPage,
                page: 1,
            });
        },
        [dispatchVisit],
    );

    const changePerPage = useCallback(
        (nextPerPage: number) => {
            if (!perPageOptions.includes(nextPerPage)) {
                return;
            }
            setPerPage(nextPerPage);
            setPage(1);
            dispatchVisit({
                filters: stateRef.current.filters,
                sort: stateRef.current.sort,
                direction: stateRef.current.direction,
                perPage: nextPerPage,
                page: 1,
            });
        },
        [dispatchVisit, perPageOptions],
    );

    const goToPage = useCallback(
        (targetPage: number, lastPage: number) => {
            const clamped = Math.max(1, Math.min(lastPage, Math.trunc(targetPage)));
            if (!Number.isFinite(clamped) || clamped === stateRef.current.page) {
                return;
            }
            setPage(clamped);
            dispatchVisit({
                filters: stateRef.current.filters,
                sort: stateRef.current.sort,
                direction: stateRef.current.direction,
                perPage: stateRef.current.perPage,
                page: clamped,
            });
        },
        [dispatchVisit],
    );

    // Selection helpers (preserved across page changes)
    const isRowSelected = useCallback(
        (id: number | string): boolean => {
            if (selectAllFiltered) {
                return !excludedIds.includes(id);
            }
            return selectedIds.includes(id);
        },
        [excludedIds, selectAllFiltered, selectedIds],
    );

    const toggleRow = useCallback(
        (id: number | string) => {
            if (selectAllFiltered) {
                setExcludedIds((prev) =>
                    prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id],
                );
                return;
            }
            setSelectedIds((prev) =>
                prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id],
            );
        },
        [selectAllFiltered],
    );

    const togglePageRows = useCallback(
        (pageRowIds: Array<number | string>, checked: boolean) => {
            if (selectAllFiltered) {
                if (checked) {
                    setExcludedIds((prev) => prev.filter((id) => !pageRowIds.includes(id)));
                } else {
                    setExcludedIds((prev) =>
                        Array.from(new Set([...prev, ...pageRowIds])),
                    );
                }
                return;
            }

            if (checked) {
                setSelectedIds((prev) => Array.from(new Set([...prev, ...pageRowIds])));
            } else {
                setSelectedIds((prev) => prev.filter((id) => !pageRowIds.includes(id)));
            }
        },
        [selectAllFiltered],
    );

    const selectAllMatching = useCallback(() => {
        setSelectAllFiltered(true);
        setSelectedIds([]);
        setExcludedIds([]);
    }, []);

    const clearSelection = useCallback(() => {
        setSelectAllFiltered(false);
        setSelectedIds([]);
        setExcludedIds([]);
    }, []);

    const selectedCount = useCallback(
        (totalFiltered: number): number => {
            if (selectAllFiltered) {
                return Math.max(0, totalFiltered - excludedIds.length);
            }
            return selectedIds.length;
        },
        [excludedIds.length, selectAllFiltered, selectedIds.length],
    );

    // Column visibility helpers
    const visibleColumns = useMemo(
        () => columns.filter((col) => !hiddenColumnKeys.includes(col.key)),
        [columns, hiddenColumnKeys],
    );

    const toggleColumnVisibility = useCallback(
        (columnKey: string) => {
            setHiddenColumnKeys((prev) => {
                const isCurrentlyHidden = prev.includes(columnKey);
                if (isCurrentlyHidden) {
                    return prev.filter((k) => k !== columnKey);
                }
                // Keep at least one column visible.
                const visibleCount = columns.filter((c) => !prev.includes(c.key)).length;
                if (visibleCount <= 1) {
                    return prev;
                }
                return [...prev, columnKey];
            });
        },
        [columns],
    );

    const resetColumnVisibility = useCallback(() => {
        setHiddenColumnKeys(columns.filter((c) => c.hidden).map((c) => c.key));
    }, [columns]);

    const activeFilters = useMemo(
        () => filters.filter(isEffectiveFilter),
        [filters],
    );

    return {
        filters,
        activeFilters,
        sort,
        direction,
        perPage,
        perPageOptions,
        page,
        loading,
        committedSeqRef,

        // Filter & sort & page actions
        setColumnSingleFilter,
        addColumnFilter,
        removeFilter,
        resetAllFilters,
        applyExternalStaticParams,
        flushPending,
        toggleSort,
        changePerPage,
        goToPage,
        buildQueryPayload,

        // Selection
        selectedIds,
        selectAllFiltered,
        excludedIds,
        isRowSelected,
        toggleRow,
        togglePageRows,
        selectAllMatching,
        clearSelection,
        selectedCount,

        // Column visibility
        visibleColumns,
        hiddenColumnKeys,
        toggleColumnVisibility,
        resetColumnVisibility,
    };
}
