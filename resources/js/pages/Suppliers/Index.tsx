import { Head, Link, router, usePage } from '@inertiajs/react';
import { Eye, Pencil, Plus, Trash2 } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface SupplierRow {
    id: number;
    name: string;
    company_name: string | null;
    phone: string | null;
    email: string | null;
    is_active: boolean;
    total_purchased: string | number | null;
    total_paid_on_purchases: string | number | null;
}

export default function Index({ suppliers }: { suppliers: { data: SupplierRow[]; total: number } }) {
    const pageProps = usePage().props as { errors?: Record<string, string> };
    const deleteError = pageProps.errors?.delete;

    const fmtDzd = (val: string | number | null) =>
        `${Number(val ?? 0).toLocaleString('fr-DZ', { maximumFractionDigits: 2 })} DA`;

    const removeSupplier = (id: number) => {
        if (!confirm('Supprimer ce fournisseur ?')) return;
        router.delete(`/suppliers/${id}`);
    };

    return (
        <StockLayout
            current="suppliers"
            title="Fournisseurs"
            subtitle={`${suppliers.total} fournisseur(s) enregistré(s)`}
            actions={
                <Link
                    href="/suppliers/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                >
                    <Plus className="h-4 w-4" />
                    Nouveau fournisseur
                </Link>
            }
        >
            <Head title="Fournisseurs" />

            <div className="space-y-4">
                {deleteError && (
                    <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        {deleteError}
                    </div>
                )}

                <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table className="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th className="px-4 py-3.5">Fournisseur</th>
                                <th className="px-4 py-3.5">Contact</th>
                                <th className="px-4 py-3.5 text-right">Total acheté</th>
                                <th className="px-4 py-3.5 text-right">Dette restante</th>
                                <th className="px-4 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {suppliers.data.map((s) => {
                                const purchased = Number(s.total_purchased ?? 0);
                                const paid = Number(s.total_paid_on_purchases ?? 0);
                                const debt = Math.max(0, purchased - paid);

                                return (
                                    <tr key={s.id} className="hover:bg-slate-50/80">
                                        <td className="px-4 py-3.5">
                                            <Link href={`/suppliers/${s.id}`} className="font-semibold text-slate-900 hover:text-indigo-600">
                                                {s.name}
                                            </Link>
                                            {s.company_name && (
                                                <p className="text-xs text-slate-500">{s.company_name}</p>
                                            )}
                                        </td>
                                        <td className="px-4 py-3.5 text-xs text-slate-600">
                                            <div>{s.phone ?? '—'}</div>
                                            <div className="text-slate-400">{s.email ?? ''}</div>
                                        </td>
                                        <td className="px-4 py-3.5 text-right tabular-nums text-slate-900">
                                            {fmtDzd(purchased)}
                                        </td>
                                        <td className={`px-4 py-3.5 text-right font-semibold tabular-nums ${debt > 0 ? 'text-rose-700' : 'text-emerald-700'}`}>
                                            {fmtDzd(debt)}
                                        </td>
                                        <td className="px-4 py-3.5 text-right">
                                            <div className="inline-flex items-center gap-1.5">
                                                <Link href={`/suppliers/${s.id}`} className="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-slate-50">
                                                    <Eye className="h-4 w-4" />
                                                </Link>
                                                <Link href={`/suppliers/${s.id}/edit`} className="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-slate-50">
                                                    <Pencil className="h-4 w-4" />
                                                </Link>
                                                <button type="button" onClick={() => removeSupplier(s.id)} className="rounded-lg border border-slate-200 bg-white p-1.5 text-rose-600 hover:bg-rose-50">
                                                    <Trash2 className="h-4 w-4" />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                            {suppliers.data.length === 0 && (
                                <tr>
                                    <td colSpan={5} className="px-6 py-12 text-center text-sm text-slate-500">
                                        Aucun fournisseur enregistré.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </StockLayout>
    );
}
