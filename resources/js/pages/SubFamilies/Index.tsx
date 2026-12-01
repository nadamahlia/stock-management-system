import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface Family {
    id: number;
    name: string;
}

interface SubFamily {
    id: number;
    name: string;
    family: Family;
}

interface Props {
    subFamilies: {
        data: SubFamily[];
        links: {
            url: string | null;
            label: string;
            active: boolean;
        }[];
    };
}

export default function Index({ subFamilies }: Props) {
    const deleteSubFamily = (id: number) => {
        if (confirm('Voulez-vous vraiment supprimer cette sous-famille ?')) {
            router.delete(`/sub-families/${id}`);
        }
    };

    return (
        <StockLayout
            current="sub-families"
            title="Sous-familles"
            subtitle="Gérez les sous-catégories associées aux familles de produits."
            actions={
                <Link
                    href="/sub-families/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-slate-800"
                >
                    <Plus className="h-4 w-4" />
                    Nouvelle sous-famille
                </Link>
            }
        >
            <Head title="Sous-familles" />

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <div className="overflow-x-auto">
                    <table className="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th className="px-4 py-3.5">ID</th>
                                <th className="px-4 py-3.5">Sous-famille</th>
                                <th className="px-4 py-3.5">Famille</th>
                                <th className="px-4 py-3.5 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>

                        <tbody className="divide-y divide-slate-100">
                            {subFamilies.data.length > 0 ? (
                                subFamilies.data.map((subFamily) => (
                                    <tr
                                        key={subFamily.id}
                                        className="transition-colors hover:bg-slate-50/80"
                                    >
                                        <td className="px-4 py-3.5 text-slate-500">
                                            #{subFamily.id}
                                        </td>
                                        <td className="px-4 py-3.5 font-semibold text-slate-900">
                                            {subFamily.name}
                                        </td>
                                        <td className="px-4 py-3.5">
                                            <span className="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                                {subFamily.family.name}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3.5 text-right">
                                            <div className="inline-flex items-center gap-2">
                                                <Link
                                                    href={`/sub-families/${subFamily.id}/edit`}
                                                    className="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                                >
                                                    <Pencil className="h-3.5 w-3.5" />
                                                    Modifier
                                                </Link>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        deleteSubFamily(
                                                            subFamily.id,
                                                        )
                                                    }
                                                    className="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50"
                                                >
                                                    <Trash2 className="h-3.5 w-3.5" />
                                                    Supprimer
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            ) : (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="px-6 py-12 text-center text-sm text-slate-500"
                                    >
                                        Aucune sous-famille pour le moment.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                {subFamilies.links.length > 3 && (
                    <div className="flex flex-wrap justify-end gap-1.5 border-t border-slate-200 bg-slate-50/50 px-4 py-3">
                        {subFamilies.links.map((link, index) => (
                            <button
                                key={index}
                                type="button"
                                disabled={!link.url}
                                onClick={() => link.url && router.get(link.url)}
                                className={`rounded-lg px-3 py-1.5 text-xs font-medium transition ${
                                    link.active
                                        ? 'bg-slate-900 text-white'
                                        : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                } ${!link.url ? 'cursor-not-allowed opacity-45' : ''}`}
                            >
                                {link.label
                                    .replace(/&laquo;/g, '‹')
                                    .replace(/&raquo;/g, '›')}
                            </button>
                        ))}
                    </div>
                )}
            </div>
        </StockLayout>
    );
}
