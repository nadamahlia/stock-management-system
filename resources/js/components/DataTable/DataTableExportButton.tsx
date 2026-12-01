import { Download } from 'lucide-react';
import type { DataTableColumn } from './types';

interface DataTableExportButtonProps<T> {
    exportUrl: string;
    canExport?: boolean;
    queryPayload: Record<string, unknown>;
    visibleColumns: DataTableColumn<T>[];
    selectedIds: Array<number | string>;
    selectAllFiltered: boolean;
    excludedIds: Array<number | string>;
}

function appendParam(params: URLSearchParams, key: string, value: unknown): void {
    if (value === null || value === undefined || value === '') {
        return;
    }

    if (Array.isArray(value)) {
        value.forEach((item, index) => {
            if (item && typeof item === 'object') {
                Object.entries(item as Record<string, unknown>).forEach(([subKey, subVal]) => {
                    if (subVal !== null && subVal !== undefined && subVal !== '') {
                        params.append(`${key}[${index}][${subKey}]`, String(subVal));
                    }
                });
            } else if (item !== null && item !== undefined && item !== '') {
                params.append(`${key}[]`, String(item));
            }
        });
        return;
    }

    params.set(key, String(value));
}

export default function DataTableExportButton<T>({
    exportUrl,
    canExport = false,
    queryPayload,
    visibleColumns,
    selectedIds,
    selectAllFiltered,
    excludedIds,
}: DataTableExportButtonProps<T>) {
    if (!canExport) {
        return null;
    }

    const params = new URLSearchParams();

    Object.entries(queryPayload).forEach(([key, value]) => {
        if (key === 'page' || key === 'per_page') {
            return;
        }
        appendParam(params, key, value);
    });

    const exportableKeys = visibleColumns
        .filter((col) => col.exportable !== false)
        .map((col) => col.key);

    exportableKeys.forEach((colKey) => {
        params.append('columns[]', colKey);
    });

    if (selectAllFiltered) {
        params.set('all', '1');
        excludedIds.forEach((id) => params.append('excluded_ids[]', String(id)));
    } else if (selectedIds.length > 0) {
        selectedIds.forEach((id) => params.append('ids[]', String(id)));
    }

    const href = `${exportUrl}?${params.toString()}`;

    return (
        <a
            href={href}
            className="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 shadow-2xs transition hover:bg-emerald-100"
        >
            <Download className="h-4 w-4" />
            Exporter Excel
        </a>
    );
}
