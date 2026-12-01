import { mergeDataIntoQueryString } from '@inertiajs/core';
import { router } from '@inertiajs/react';
import { act, fireEvent, render, renderHook, screen } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import DataTable from '../DataTable';
import type { DataTableColumn } from '../types';
import { useDataTable, type NavigateFn, type VisitCallbacks } from '../useDataTable';

vi.mock('@inertiajs/react', () => ({
    router: {
        get: vi.fn(),
    },
    Link: ({
        href,
        children,
        onClick,
        className,
    }: {
        href: string;
        children: React.ReactNode;
        onClick?: () => void;
        className?: string;
    }) => (
        <a href={href} onClick={onClick} className={className}>
            {children}
        </a>
    ),
}));

interface SampleRow {
    id: number;
    name: string;
    effective_price: number;
    is_active: boolean;
    created_at: string;
    canEdit: boolean;
}

const sampleColumns: DataTableColumn<SampleRow>[] = [
    { key: 'name', label: 'Produit', type: 'text' },
    {
        key: 'effective_price',
        label: 'Tarif (DZD)',
        type: 'numeric',
        align: 'right',
        aggregates: ['sum'],
    },
    { key: 'is_active', label: 'Actif', type: 'boolean', align: 'center' },
    { key: 'created_at', label: 'Créé le', type: 'date', hidden: true },
];

describe('useDataTable & DataTable generic component', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        window.localStorage.clear();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('debounces text/numeric filters by 350ms, flushes immediately on Enter, and applies date/boolean immediately', () => {
        const calls: Array<{ url: string; params: Record<string, unknown> }> = [];
        const navigate: NavigateFn = (url, params, opts) => {
            calls.push({ url, params });
            opts.onSuccess({ ok: true });
            opts.onFinish();
        };

        const { result } = renderHook(() =>
            useDataTable<SampleRow>({
                tableName: 'products',
                endpoint: '/products',
                columns: sampleColumns,
                navigate,
            }),
        );

        // Text filter value should wait 350ms before dispatching.
        act(() => {
            result.current.setColumnSingleFilter(null, 'name', 'contains', 'Clav', false);
        });
        expect(calls).toHaveLength(0);

        act(() => {
            vi.advanceTimersByTime(200);
        });
        expect(calls).toHaveLength(0);

        // User types more within debounce window -> resets 350ms timer.
        const filterId = result.current.filters[0].id;
        act(() => {
            result.current.setColumnSingleFilter(filterId, 'name', 'contains', 'Clavier', false);
        });

        act(() => {
            vi.advanceTimersByTime(350);
        });
        expect(calls).toHaveLength(1);
        expect(calls[0].params.filters).toEqual([
            { column: 'name', operator: 'contains', value: 'Clavier' },
        ]);

        // Pressing Enter flushes immediately without waiting 350ms.
        act(() => {
            result.current.setColumnSingleFilter(filterId, 'name', 'contains', 'Clavier USB', false);
        });
        expect(calls).toHaveLength(1);

        act(() => {
            result.current.flushPending();
        });
        expect(calls).toHaveLength(2);
        expect(calls[1].params.filters).toEqual([
            { column: 'name', operator: 'contains', value: 'Clavier USB' },
        ]);

        // Boolean / date / is_null apply immediately (0ms).
        act(() => {
            result.current.setColumnSingleFilter(null, 'is_active', 'eq', '1', true);
        });
        expect(calls).toHaveLength(3);
    });

    it('cancels the previous in-flight request and ignores stale out-of-order responses', () => {
        const inFlight: Array<{
            params: Record<string, unknown>;
            callbacks: VisitCallbacks;
            cancelled: boolean;
        }> = [];

        const navigate: NavigateFn = (_url, params, callbacks) => {
            const entry = { params, callbacks, cancelled: false };
            inFlight.push(entry);
            callbacks.onCancelToken({
                cancel: () => {
                    entry.cancelled = true;
                },
            });
        };

        const { result } = renderHook(() =>
            useDataTable<SampleRow>({
                tableName: 'products',
                endpoint: '/products',
                columns: sampleColumns,
                navigate,
            }),
        );

        // Request #1 starts (e.g. sort asc)
        act(() => {
            result.current.toggleSort('name');
        });
        expect(inFlight).toHaveLength(1);
        expect(result.current.loading).toBe(true);
        expect(inFlight[0].cancelled).toBe(false);

        // Request #2 starts before #1 finishes -> #1 MUST be cancelled immediately!
        act(() => {
            result.current.toggleSort('name');
        });
        expect(inFlight).toHaveLength(2);
        expect(inFlight[0].cancelled).toBe(true);
        expect(result.current.loading).toBe(true);

        // Simulate stale Request #1 finishing late: must be ignored (loading stays true, seq stays 0).
        act(() => {
            inFlight[0].callbacks.onSuccess({ stale: true });
            inFlight[0].callbacks.onFinish();
        });
        expect(result.current.committedSeqRef.current).toBe(0);
        expect(result.current.loading).toBe(true);

        // Now Request #2 finishes: committedSeq updates to 2 and loading becomes false.
        act(() => {
            inFlight[1].callbacks.onSuccess({ fresh: true });
            inFlight[1].callbacks.onFinish();
        });
        expect(result.current.committedSeqRef.current).toBe(2);
        expect(result.current.loading).toBe(false);
    });

    it('resets page to 1 when filter, sort, or per_page changes', () => {
        const payloads: Array<Record<string, unknown>> = [];
        const navigate: NavigateFn = (_url, params, opts) => {
            payloads.push(params);
            opts.onFinish();
        };

        const { result } = renderHook(() =>
            useDataTable<SampleRow>({
                tableName: 'products',
                endpoint: '/products',
                columns: sampleColumns,
                serverState: {
                    filters: [],
                    sort: null,
                    direction: 'asc',
                    per_page: 25,
                    page: 3,
                },
                navigate,
            }),
        );

        expect(result.current.page).toBe(3);

        // Filter change resets page to 1 (page param omitted when 1)
        act(() => {
            result.current.setColumnSingleFilter(null, 'is_active', 'eq', '1', true);
        });
        expect(result.current.page).toBe(1);
        expect(payloads.at(-1)?.page).toBeUndefined();

        // Navigate to page 4, then change sort -> resets to page 1
        act(() => {
            result.current.goToPage(4, 10);
        });
        expect(result.current.page).toBe(4);
        expect(payloads.at(-1)?.page).toBe(4);

        act(() => {
            result.current.toggleSort('effective_price');
        });
        expect(result.current.page).toBe(1);
        expect(payloads.at(-1)?.page).toBeUndefined();

        // Navigate to page 2, then change per_page -> resets to page 1
        act(() => {
            result.current.goToPage(2, 10);
        });
        expect(result.current.page).toBe(2);

        act(() => {
            result.current.changePerPage(50);
        });
        expect(result.current.page).toBe(1);
        expect(payloads.at(-1)?.per_page).toBe(50);
        expect(payloads.at(-1)?.page).toBeUndefined();
    });

    it('preserves row selection across page navigations and supports select-all-filtered with exclusions', () => {
        const navigate: NavigateFn = (_url, _params, opts) => {
            opts.onFinish();
        };

        const { result } = renderHook(() =>
            useDataTable<SampleRow>({
                tableName: 'products',
                endpoint: '/products',
                columns: sampleColumns,
                navigate,
            }),
        );

        // Select rows 1 and 2 on page 1
        act(() => {
            result.current.togglePageRows([1, 2], true);
        });
        expect(result.current.selectedCount(40)).toBe(2);

        // Move to page 2 and select row 15 -> rows 1 and 2 remain selected!
        act(() => {
            result.current.goToPage(2, 4);
            result.current.toggleRow(15);
        });
        expect(result.current.isRowSelected(1)).toBe(true);
        expect(result.current.isRowSelected(2)).toBe(true);
        expect(result.current.isRowSelected(15)).toBe(true);
        expect(result.current.selectedCount(40)).toBe(3);

        // Select all 40 filtered results, then uncheck row 7
        act(() => {
            result.current.selectAllMatching();
        });
        expect(result.current.selectedCount(40)).toBe(40);

        act(() => {
            result.current.toggleRow(7);
        });
        expect(result.current.isRowSelected(7)).toBe(false);
        expect(result.current.isRowSelected(8)).toBe(true);
        expect(result.current.selectedCount(40)).toBe(39);
    });

    it('renders summary rows, persists column visibility per user, and opens row actions on right-click', () => {
        const rows: SampleRow[] = [
            {
                id: 10,
                name: 'Écran Pro',
                effective_price: 42000,
                is_active: true,
                created_at: '2026-11-01',
                canEdit: true,
            },
            {
                id: 11,
                name: 'Souris Externe',
                effective_price: 2500,
                is_active: true,
                created_at: '2026-11-02',
                canEdit: false,
            },
        ];

        render(
            <DataTable<SampleRow>
                tableName="products"
                endpoint="/products"
                userId={42}
                rows={rows}
                rowKey={(r) => r.id}
                columns={sampleColumns}
                pagination={{
                    current_page: 1,
                    last_page: 2,
                    total: 35,
                    from: 1,
                    to: 2,
                }}
                aggregates={{
                    page: { effective_price: { sum: '44500.00' } },
                    global: { effective_price: { sum: '310000.00' } },
                }}
                getRowActions={(row) =>
                    row.canEdit
                        ? [{ key: 'edit', label: 'Modifier', href: `/products/${row.id}/edit` }]
                        : [{ key: 'details', label: 'Détails', onClick: vi.fn() }]
                }
            />,
        );

        // Summary rows show both page and global totals
        expect(screen.getByText('Total de la page')).toBeTruthy();
        expect(screen.getByText('Total global (filtré)')).toBeTruthy();

        // Right-click on row 10 opens its permission-filtered menu ("Modifier")
        const row10Cell = screen.getByText('Écran Pro');
        fireEvent.contextMenu(row10Cell.closest('tr')!);
        expect(screen.getByText('Modifier')).toBeTruthy();

        // Right-click on row 11 (canEdit = false) shows only "Détails", not "Modifier"
        const row11Cell = screen.getByText('Souris Externe');
        fireEvent.contextMenu(row11Cell.closest('tr')!);
        expect(screen.queryByText('Modifier')).toBeNull();
        expect(screen.getByText('Détails')).toBeTruthy();

        // Column visibility via Eye button persists in localStorage for user 42
        fireEvent.click(screen.getByLabelText('Visibilité des colonnes'));
        const createdAtCheckbox = screen.getByRole('checkbox', { name: 'Créé le' });
        expect((createdAtCheckbox as HTMLInputElement).checked).toBe(false);

        fireEvent.click(createdAtCheckbox);
        expect(window.localStorage.getItem('datatable:columns:products:42')).toBe('[]');
    });

    it('serializes nested filter objects with indices queryStringArrayFormat for PHP parse_str compatibility', () => {
        const routerGetSpy = vi.mocked(router.get);
        routerGetSpy.mockClear();

        const { result } = renderHook(() =>
            useDataTable<SampleRow>({
                tableName: 'products',
                endpoint: '/products',
                columns: sampleColumns,
            }),
        );

        act(() => {
            result.current.setColumnSingleFilter(null, 'name', 'contains', 'Clavier', true);
        });

        expect(routerGetSpy).toHaveBeenCalledTimes(1);
        const [calledUrl, calledData, calledOptions] = routerGetSpy.mock.calls[0];
        expect(calledUrl).toBe('/products');
        expect(calledOptions?.queryStringArrayFormat).toBe('indices');

        const [serializedUrl] = mergeDataIntoQueryString(
            'get',
            calledUrl as string,
            calledData ?? {},
            calledOptions?.queryStringArrayFormat,
        );

        expect(decodeURIComponent(serializedUrl)).toBe(
            '/products?filters[0][column]=name&filters[0][operator]=contains&filters[0][value]=Clavier',
        );
    });
});
