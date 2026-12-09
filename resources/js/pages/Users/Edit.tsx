import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface Props {
    userItem: { id: number; name: string; email: string; role: string };
    roles: Record<string, string>;
}

export default function Edit({ userItem, roles }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        name: userItem.name,
        email: userItem.email,
        password: '',
        password_confirmation: '',
        role: userItem.role,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(`/users/${userItem.id}`);
    };

    return (
        <StockLayout
            current="users"
            title={`Modifier : ${userItem.name}`}
            actions={
                <Link href="/users" className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title={`Modifier ${userItem.name}`} />

            <form onSubmit={submit} className="mx-auto max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <div>
                    <label className="mb-1 block text-sm font-medium text-slate-700">Nom *</label>
                    <input type="text" value={data.name} onChange={(e) => setData('name', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                    {errors.name && <p className="mt-1 text-xs text-rose-600">{errors.name}</p>}
                </div>

                <div>
                    <label className="mb-1 block text-sm font-medium text-slate-700">Email *</label>
                    <input type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                    {errors.email && <p className="mt-1 text-xs text-rose-600">{errors.email}</p>}
                </div>

                <div>
                    <label className="mb-1 block text-sm font-medium text-slate-700">Rôle *</label>
                    <select value={data.role} onChange={(e) => setData('role', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm">
                        {Object.entries(roles).map(([k, label]) => (
                            <option key={k} value={k}>{label}</option>
                        ))}
                    </select>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">Nouveau mot de passe (optionnel)</label>
                        <input type="password" value={data.password} onChange={(e) => setData('password', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                        {errors.password && <p className="mt-1 text-xs text-rose-600">{errors.password}</p>}
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">Confirmation</label>
                        <input type="password" value={data.password_confirmation} onChange={(e) => setData('password_confirmation', e.target.value)} className="w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                </div>

                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4">
                    <Link href="/users" className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700">Annuler</Link>
                    <button type="submit" disabled={processing} className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50">
                        {processing ? 'Enregistrement...' : 'Enregistrer'}
                    </button>
                </div>
            </form>
        </StockLayout>
    );
}
