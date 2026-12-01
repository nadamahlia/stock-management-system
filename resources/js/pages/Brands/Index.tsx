import { Head, Link, router, usePage } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import StockLayout from '@/layouts/StockLayout';

interface Brand {
    id: number;
    name: string;
    is_active: boolean;
    products_count: number;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    brands: {
        data: Brand[];
        links: PaginationLink[];
    };
}

export default function Index({ brands }: Props) {
    const { errors } = usePage().props;

    const deleteBrand = (id: number) => {
        if (confirm('Voulez-vous vraiment supprimer cette marque ?')) {
            router.delete(`/brands/${id}`);
        }
    };

    return (
        <StockLayout
            current="brands"
            title="Marques"
            subtitle="Gérez les marques associées à votre catalogue de stock."
            actions={
                <Link
                    href="/brands/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-slate-800"
                >
                    <Plus className="h-4 w-4" />
                    Nouvelle marque
                </Link>
            }
        >
            <Head title="Marques" />

            <div className="space-y-4">
                {errors.delete && (
                    <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
                        {errors.delete}
                    </div>
                )}

                <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    <div className="overflow-x-auto">
                        <table className="w-full border-collapse text-left text-sm">
                            <thead>
                                <tr className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    <th className="px-4 py-3.5">ID</th>
                                    <th className="px-4 py-3.5">Marque</th>
                                    <th className="px-4 py-3.5">Produits</th>
                                    <th className="px-4 py-3.5">Statut</th>
                                    <th className="px-4 py-3.5 text-right">
                                        Actions
                                    </th>
                                </tr>
                            </thead>

                            <tbody className="divide-y divide-slate-100">
                                {brands.data.length > 0 ? (
                                    brands.data.map((brand) => (
                                        <tr
                                            key={brand.id}
                                            className="transition-colors hover:bg-slate-50/80"
                                        >
                                            <td className="px-4 py-3.5 text-slate-500">
                                                #{brand.id}
                                            </td>
                                            <td className="px-4 py-3.5 font-semibold text-slate-900">
                                                {brand.name}
                                            </td>
                                            <td className="px-4 py-3.5 tabular-nums text-slate-600">
                                                {brand.products_count}
                                            </td>
                                            <td className="px-4 py-3.5">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                                        brand.is_active
                                                            ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'
                                                            : 'bg-slate-100 text-slate-600'
                                                    }`}
                                                >
                                                    {brand.is_active
                                                        ? 'Active'
                                                        : 'Inactive'}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3.5 text-right">
                                                <div className="inline-flex items-center gap-2">
                                                    <Link
                                                        href={`/brands/${brand.id}/edit`}
                                                        className="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
                                                        Modifier
                                                    </Link>
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            deleteBrand(
                                                                brand.id,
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
                                            colSpan={5}
                                            className="px-6 py-12 text-center text-sm text-slate-500"
                                        >
                                            Aucune marque pour le moment.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {brands.links.length > 3 && (
                        <div className="flex flex-wrap justify-end gap-1.5 border-t border-slate-200 bg-slate-50/50 px-4 py-3">
                            {brands.links.map((link, index) => (
                                <button
                                    key={index}
                                    type="button"
                                    disabled={!link.url}
                                    onClick={() =>
                                        link.url && router.get(link.url)
                                    }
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
            </div>
        </StockLayout>
    );
}
