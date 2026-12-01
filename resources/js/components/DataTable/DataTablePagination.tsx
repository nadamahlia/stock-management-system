import {
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { DataTablePaginationMeta } from './types';

interface DataTablePaginationProps {
    pagination: DataTablePaginationMeta;
    perPage: number;
    perPageOptions: number[];
    onPageChange: (page: number, lastPage: number) => void;
    onPerPageChange: (perPage: number) => void;
}

export default function DataTablePagination({
    pagination,
    perPage,
    perPageOptions,
    onPageChange,
    onPerPageChange,
}: DataTablePaginationProps) {
    const { current_page, last_page, total, from, to } = pagination;
    const safeLastPage = Math.max(1, last_page);

    const [jumpInput, setJumpInput] = useState<string>(String(current_page));

    useEffect(() => {
        setJumpInput(String(current_page));
    }, [current_page]);

    const submitJump = (e: React.FormEvent) => {
        e.preventDefault();
        const parsed = Number.parseInt(jumpInput, 10);
        if (Number.isNaN(parsed)) {
            setJumpInput(String(current_page));
            return;
        }
        onPageChange(parsed, safeLastPage);
    };

    const navBtnClass =
        'inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-1.5 text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40';

    return (
        <div className="flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 bg-slate-50/50 px-4 py-3 text-xs text-slate-600">
            <div className="flex flex-wrap items-center gap-4">
                <p className="tabular-nums">
                    <span className="font-semibold text-slate-900">
                        {from ?? 0}–{to ?? 0}
                    </span>{' '}
                    sur{' '}
                    <span className="font-semibold text-slate-900">{total}</span>
                </p>

                <label className="inline-flex items-center gap-2">
                    <span className="text-slate-500">Lignes par page</span>
                    <select
                        aria-label="Nombre de lignes par page"
                        value={perPage}
                        onChange={(e) => onPerPageChange(Number(e.target.value))}
                        className="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        {perPageOptions.map((opt) => (
                            <option key={opt} value={opt}>
                                {opt}
                            </option>
                        ))}
                    </select>
                </label>
            </div>

            <div className="flex flex-wrap items-center gap-3">
                <form onSubmit={submitJump} className="inline-flex items-center gap-1.5">
                    <label htmlFor="dt-page-jump" className="text-slate-500">
                        Page
                    </label>
                    <input
                        id="dt-page-jump"
                        type="number"
                        min={1}
                        max={safeLastPage}
                        value={jumpInput}
                        onChange={(e) => setJumpInput(e.target.value)}
                        aria-label="Aller à la page"
                        className="w-14 rounded-lg border border-slate-200 bg-white px-2 py-1 text-center text-xs font-medium tabular-nums text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <span className="tabular-nums text-slate-500">/ {safeLastPage}</span>
                </form>

                <nav aria-label="Pagination" className="inline-flex items-center gap-1">
                    <button
                        type="button"
                        onClick={() => onPageChange(1, safeLastPage)}
                        disabled={current_page <= 1}
                        aria-label="Première page"
                        title="Première page"
                        className={navBtnClass}
                    >
                        <ChevronsLeft className="h-4 w-4" />
                    </button>

                    <button
                        type="button"
                        onClick={() => onPageChange(current_page - 1, safeLastPage)}
                        disabled={current_page <= 1}
                        aria-label="Page précédente"
                        title="Page précédente"
                        className={navBtnClass}
                    >
                        <ChevronLeft className="h-4 w-4" />
                    </button>

                    <button
                        type="button"
                        onClick={() => onPageChange(current_page + 1, safeLastPage)}
                        disabled={current_page >= safeLastPage}
                        aria-label="Page suivante"
                        title="Page suivante"
                        className={navBtnClass}
                    >
                        <ChevronRight className="h-4 w-4" />
                    </button>

                    <button
                        type="button"
                        onClick={() => onPageChange(safeLastPage, safeLastPage)}
                        disabled={current_page >= safeLastPage}
                        aria-label="Dernière page"
                        title="Dernière page"
                        className={navBtnClass}
                    >
                        <ChevronsRight className="h-4 w-4" />
                    </button>
                </nav>
            </div>
        </div>
    );
}
