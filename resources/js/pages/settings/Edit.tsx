import { Head, useForm } from '@inertiajs/react';
import StockLayout from '@/layouts/StockLayout';

interface Props {
    settings: {
        company_name: string;
        currency: string;
        allow_negative_stock: boolean;
        default_tax_rate: string;
    };
}

export default function Edit({ settings }: Props) {
    const { data, setData, put, processing, recentlySuccessful } = useForm({
        company_name: settings.company_name,
        currency: settings.currency,
        allow_negative_stock: settings.allow_negative_stock,
        default_tax_rate: settings.default_tax_rate,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put('/settings');
    };

    return (
        <StockLayout
            current="settings"
            title="Paramètres de l'application"
            subtitle="Configuration globale de la société et des règles de stock"
        >
            <Head title="Paramètres" />

            <form onSubmit={submit} className="mx-auto max-w-xl space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                {recentlySuccessful && (
                    <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-medium text-emerald-700">
                        Paramètres enregistrés avec succès.
                    </div>
                )}

                <div>
                    <label className="mb-1 block text-sm font-medium text-slate-700">Nom de l&apos;entreprise</label>
                    <input type="text" value={data.company_name} onChange={(e) => setData('company_name', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">Devise</label>
                        <input type="text" value={data.currency} onChange={(e) => setData('currency', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm uppercase" />
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">TVA par défaut (%)</label>
                        <input type="number" step="0.01" min="0" max="100" value={data.default_tax_rate} onChange={(e) => setData('default_tax_rate', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                </div>

                <label className="flex items-start gap-2.5 rounded-lg border border-slate-200 bg-slate-50/70 p-3.5 text-sm text-slate-700">
                    <input
                        type="checkbox"
                        checked={data.allow_negative_stock}
                        onChange={(e) => setData('allow_negative_stock', e.target.checked)}
                        className="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                    />
                    <span>
                        <strong className="block text-slate-900">Autoriser le stock négatif globalement</strong>
                        <span className="text-xs text-slate-500">
                            Si désactivé (recommandé), toute sortie ou vente dépassant le stock disponible est bloquée.
                        </span>
                    </span>
                </label>

                <div className="flex justify-end border-t border-slate-100 pt-4">
                    <button type="submit" disabled={processing} className="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50">
                        {processing ? 'Enregistrement...' : 'Enregistrer les paramètres'}
                    </button>
                </div>
            </form>
        </StockLayout>
    );
}
