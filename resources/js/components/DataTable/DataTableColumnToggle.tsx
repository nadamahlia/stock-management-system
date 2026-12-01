import { Eye, RotateCcw } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { DataTableColumn } from './types';

interface DataTableColumnToggleProps<T> {
    columns: DataTableColumn<T>[];
    hiddenColumnKeys: string[];
    onToggleColumn: (key: string) => void;
    onResetColumns: () => void;
}

export default function DataTableColumnToggle<T>({
    columns,
    hiddenColumnKeys,
    onToggleColumn,
    onResetColumns,
}: DataTableColumnToggleProps<T>) {
    const [open, setOpen] = useState(false);
    const containerRef = useRef<HTMLDivElement | null>(null);

    useEffect(() => {
        if (!open) return;

        const handleOutside = (event: MouseEvent) => {
            if (
                containerRef.current &&
                !containerRef.current.contains(event.target as Node)
            ) {
                setOpen(false);
            }
        };

        document.addEventListener('mousedown', handleOutside);
        return () => document.removeEventListener('mousedown', handleOutside);
    }, [open]);

    const visibleCount = columns.length - hiddenColumnKeys.length;

    return (
        <div ref={containerRef} className="relative">
            <button
                type="button"
                onClick={() => setOpen((prev) => !prev)}
                aria-expanded={open}
                aria-label="Visibilité des colonnes"
                className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 shadow-2xs transition hover:bg-slate-50"
            >
                <Eye className="h-4 w-4 text-slate-500" />
                Colonnes
                <span className="rounded-full bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold tabular-nums text-slate-600">
                    {visibleCount}/{columns.length}
                </span>
            </button>

            {open && (
                <div className="absolute right-0 top-11 z-30 w-60 rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
                    <div className="flex items-center justify-between border-b border-slate-100 px-2 pb-2">
                        <span className="text-xs font-semibold text-slate-700">
                            Colonnes affichées
                        </span>
                        <button
                            type="button"
                            onClick={onResetColumns}
                            className="inline-flex items-center gap-1 text-[11px] font-medium text-indigo-600 hover:text-indigo-800"
                        >
                            <RotateCcw className="h-3 w-3" />
                            Par défaut
                        </button>
                    </div>

                    <div className="mt-1.5 max-h-64 space-y-0.5 overflow-y-auto">
                        {columns.map((column) => {
                            const isVisible = !hiddenColumnKeys.includes(column.key);
                            const disableUncheck = isVisible && visibleCount <= 1;

                            return (
                                <label
                                    key={column.key}
                                    className="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-xs text-slate-700 hover:bg-slate-50"
                                >
                                    <input
                                        type="checkbox"
                                        checked={isVisible}
                                        disabled={disableUncheck}
                                        onChange={() => onToggleColumn(column.key)}
                                        className="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 disabled:opacity-40"
                                    />
                                    <span className="truncate">{column.label}</span>
                                </label>
                            );
                        })}
                    </div>
                </div>
            )}
        </div>
    );
}
