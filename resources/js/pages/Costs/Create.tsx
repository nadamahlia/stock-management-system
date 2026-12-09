import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface Props {
    categories: Record<string, string>;
    natures: Record<string, string>;
}

export default function Create({ categories, natures }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        title: '',
        category: 'operating',
        nature: 'actual_expense',
        amount: '',
        incurred_date: new Date().toISOString().slice(0, 10),
        reference: '',
        notes: '',
    });

    const handleCategoryChange = (cat: string) => {
        setData((prev) => ({
            ...prev,
            category: cat,
            nature:
                cat === 'lost_orders' || cat === 'reputation_loss'
                    ? 'estimated_loss'
                    : 'actual_expense',
        }));
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/costs');
    };

    return (
        <StockLayout
            current="costs"
            title="Enregistrer un coût ou une perte"
            actions={
                <Link href="/costs" className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title="Nouveau coût" />

            <form onSubmit={submit} className="mx-auto max-w-xl space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <div>
                    <label className="mb-1 block text-sm font-medium text-slate-700">Libellé *</label>
                    <input type="text" value={data.title} onChange={(e) => setData('title', e.target.value)} placeholder="Ex : Transport urgent Alger-Oran" className="w-full rounded-lg border-slate-300 text-sm" />
                    {errors.title && <p className="mt-1 text-xs text-rose-600">{errors.title}</p>}
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">Catégorie *</label>
                        <select value={data.category} onChange={(e) => handleCategoryChange(e.target.value)} className="w-full rounded-lg border-slate-300 text-sm">
                            {Object.entries(categories).map(([k, label]) => (
                                <option key={k} value={k}>{label}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">Nature comptable *</label>
                        <select value={data.nature} onChange={(e) => setData('nature', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm">
                            {Object.entries(natures).map(([k, label]) => (
                                <option key={k} value={k}>{label}</option>
                            ))}
                        </select>
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">Montant (DA) *</label>
                        <input type="number" step="0.01" min="0.01" value={data.amount} onChange={(e) => setData('amount', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                        {errors.amount && <p className="mt-1 text-xs text-rose-600">{errors.amount}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">Date *</label>
                        <input type="date" value={data.incurred_date} onChange={(e) => setData('incurred_date', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                </div>

                <div>
                    <label className="mb-1 block text-sm font-medium text-slate-700">Référence (optionnel)</label>
                    <input type="text" value={data.reference} onChange={(e) => setData('reference', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                </div>

                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4">
                    <Link href="/costs" className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Annuler
                    </Link>
                    <button type="submit" disabled={processing} className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50">
                        {processing ? 'Enregistrement...' : 'Enregistrer'}
                    </button>
                </div>
            </form>
        </StockLayout>
    );
}
