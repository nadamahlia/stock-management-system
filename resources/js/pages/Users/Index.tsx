import { Head, Link, router, usePage } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: string;
    created_at: string;
}

interface Props {
    users: UserRow[];
    roles: Record<string, string>;
}

export default function Index({ users, roles }: Props) {
    const pageProps = usePage().props as { errors?: Record<string, string> };

    const removeUser = (id: number) => {
        if (!confirm('Supprimer cet utilisateur ?')) return;
        router.delete(`/users/${id}`);
    };

    return (
        <StockLayout
            current="users"
            title="Gestion des utilisateurs"
            subtitle={`${users.length} utilisateur(s) et leurs rôles`}
            actions={
                <Link
                    href="/users/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                >
                    <Plus className="h-4 w-4" />
                    Nouvel utilisateur
                </Link>
            }
        >
            <Head title="Utilisateurs" />

            <div className="space-y-4">
                {pageProps.errors?.delete && (
                    <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        {pageProps.errors.delete}
                    </div>
                )}

                <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table className="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th className="px-4 py-3.5">Nom</th>
                                <th className="px-4 py-3.5">Email</th>
                                <th className="px-4 py-3.5">Rôle</th>
                                <th className="px-4 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {users.map((u) => (
                                <tr key={u.id} className="hover:bg-slate-50/80">
                                    <td className="px-4 py-3.5 font-semibold text-slate-900">{u.name}</td>
                                    <td className="px-4 py-3.5 text-slate-600">{u.email}</td>
                                    <td className="px-4 py-3.5">
                                        <span className="inline-flex rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">
                                            {roles[u.role] ?? u.role}
                                        </span>
                                    </td>
                                    <td className="px-4 py-3.5 text-right">
                                        <div className="inline-flex items-center gap-1.5">
                                            <Link href={`/users/${u.id}/edit`} className="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-slate-50">
                                                <Pencil className="h-4 w-4" />
                                            </Link>
                                            <button type="button" onClick={() => removeUser(u.id)} className="rounded-lg border border-slate-200 bg-white p-1.5 text-rose-600 hover:bg-rose-50">
                                                <Trash2 className="h-4 w-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </StockLayout>
    );
}
