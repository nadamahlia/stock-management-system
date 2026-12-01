import { AlertTriangle, CheckCircle2, X } from 'lucide-react';
import { useState } from 'react';
import type { BulkActionReport, DataTableBulkAction } from './types';

interface DataTableBulkBarProps {
    selectedCount: number;
    totalFiltered: number;
    pageRowCount: number;
    allPageSelected: boolean;
    selectAllFiltered: boolean;
    actions: DataTableBulkAction[];
    processing?: boolean;
    report?: BulkActionReport | null;
    onSelectAllMatching: () => void;
    onClearSelection: () => void;
    onDismissReport?: () => void;
    onExecuteAction: (actionKey: string) => void;
}

export default function DataTableBulkBar({
    selectedCount,
    totalFiltered,
    pageRowCount,
    allPageSelected,
    selectAllFiltered,
    actions,
    processing = false,
    report = null,
    onSelectAllMatching,
    onClearSelection,
    onDismissReport,
    onExecuteAction,
}: DataTableBulkBarProps) {
    const [pendingAction, setPendingAction] = useState<DataTableBulkAction | null>(null);

    if (selectedCount === 0 && !report) {
        return null;
    }

    return (
        <div className="space-y-2">
            {selectedCount > 0 && (
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-indigo-200 bg-indigo-50/80 px-4 py-2.5 text-xs">
                    <div className="flex flex-wrap items-center gap-3">
                        <span className="font-semibold text-indigo-950">
                            {selectedCount} ligne(s) sélectionnée(s)
                        </span>

                        {!selectAllFiltered &&
                            allPageSelected &&
                            totalFiltered > pageRowCount && (
                                <button
                                    type="button"
                                    onClick={onSelectAllMatching}
                                    className="font-semibold text-indigo-700 underline hover:text-indigo-900"
                                >
                                    Sélectionner tous les {totalFiltered} résultats filtrés
                                </button>
                            )}

                        {selectAllFiltered && (
                            <span className="rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-medium text-indigo-800">
                                Tous les résultats du filtre sélectionnés
                            </span>
                        )}

                        <button
                            type="button"
                            onClick={onClearSelection}
                            className="text-slate-600 hover:text-slate-900"
                        >
                            Effacer la sélection
                        </button>
                    </div>

                    {actions.length > 0 && (
                        <div className="flex flex-wrap items-center gap-2">
                            {actions.map((action) => (
                                <button
                                    key={action.key}
                                    type="button"
                                    disabled={processing}
                                    onClick={() => setPendingAction(action)}
                                    className={`inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold shadow-2xs transition disabled:opacity-50 ${
                                        action.variant === 'danger'
                                            ? 'bg-rose-600 text-white hover:bg-rose-700'
                                            : 'border border-slate-200 bg-white text-slate-800 hover:bg-slate-50'
                                    }`}
                                >
                                    {action.icon}
                                    {action.label}
                                </button>
                            ))}
                        </div>
                    )}
                </div>
            )}

            {/* Confirmation Modal */}
            {pendingAction && (
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="bulk-confirm-title"
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4"
                >
                    <div className="w-full max-w-md rounded-xl border border-slate-200 bg-white p-5 shadow-xl">
                        <div className="flex items-start gap-3">
                            <div
                                className={`rounded-full p-2 ${
                                    pendingAction.variant === 'danger'
                                        ? 'bg-rose-50 text-rose-600'
                                        : 'bg-indigo-50 text-indigo-600'
                                }`}
                            >
                                <AlertTriangle className="h-5 w-5" />
                            </div>

                            <div className="flex-1">
                                <h3
                                    id="bulk-confirm-title"
                                    className="text-sm font-semibold text-slate-900"
                                >
                                    {pendingAction.confirmTitle}
                                </h3>
                                <p className="mt-1 text-xs text-slate-600">
                                    {pendingAction.confirmMessage} ({selectedCount} ligne(s) ciblée(s))
                                </p>
                            </div>
                        </div>

                        <div className="mt-5 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setPendingAction(null)}
                                className="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                            >
                                Annuler
                            </button>
                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => {
                                    const key = pendingAction.key;
                                    setPendingAction(null);
                                    onExecuteAction(key);
                                }}
                                className={`rounded-lg px-3.5 py-2 text-xs font-semibold text-white disabled:opacity-50 ${
                                    pendingAction.variant === 'danger'
                                        ? 'bg-rose-600 hover:bg-rose-700'
                                        : 'bg-indigo-600 hover:bg-indigo-700'
                                }`}
                            >
                                Confirmer
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* Execution Report */}
            {report && (
                <div className="rounded-xl border border-slate-200 bg-white p-3.5 text-xs shadow-2xs">
                    <div className="flex items-start justify-between gap-3">
                        <div className="flex items-center gap-2">
                            <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
                            <span className="font-medium text-slate-800">
                                Résultat de l’action groupée :{' '}
                                <strong className="text-emerald-700">
                                    {report.succeeded} réussie(s)
                                </strong>
                                {report.refused > 0 && (
                                    <>
                                        {' · '}
                                        <strong className="text-rose-600">
                                            {report.refused} refusée(s)
                                        </strong>
                                    </>
                                )}{' '}
                                sur {report.total}.
                            </span>
                        </div>

                        {onDismissReport && (
                            <button
                                type="button"
                                onClick={onDismissReport}
                                aria-label="Fermer le rapport"
                                className="rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            >
                                <X className="h-3.5 w-3.5" />
                            </button>
                        )}
                    </div>

                    {report.refused_rows.length > 0 && (
                        <ul className="mt-2 max-h-32 space-y-1 overflow-y-auto border-t border-slate-100 pt-2 text-[11px] text-rose-700">
                            {report.refused_rows.map((item) => (
                                <li key={String(item.id)}>
                                    <span className="font-semibold">{item.label}</span> (#{item.id}) :{' '}
                                    {item.reason}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            )}
        </div>
    );
}
