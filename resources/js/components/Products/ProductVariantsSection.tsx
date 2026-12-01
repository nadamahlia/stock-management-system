import { router, useForm, usePage } from '@inertiajs/react';
import {
    Check,
    Info,
    Layers,
    Pencil,
    Plus,
    Power,
    Trash2,
    X,
} from 'lucide-react';
import { useState } from 'react';
import type { PageProps } from '@/types';

export interface ProductVariantItem {
    id: number;
    product_id: number;
    name: string;
    sku: string | null;
    color: string | null;
    size: string | null;
    purchase_cost: number | string | null;
    selling_price: number | string | null;
    is_active: boolean;
    is_default: boolean;
}

interface ProductVariantsSectionProps {
    product: {
        id: number;
        name: string;
        product_type: string | null;
        sku: string | null;
        purchase_cost: number | string | null;
        selling_price: number | string | null;
        price: number | string | null;
        variants?: ProductVariantItem[];
    };
}

interface VariantFormData {
    name: string;
    sku: string;
    color: string;
    size: string;
    purchase_cost: string;
    selling_price: string;
    is_active: boolean;
}

type SharedPageProps = PageProps<{
    flash?: {
        success?: string;
        error?: string;
    };
    errors?: Record<string, string>;
}>;

const inputClass =
    'mt-1 block w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500';

const labelClass = 'block text-xs font-medium text-slate-700';

const errorClass = 'mt-1 text-xs font-medium text-rose-600';

const formatDzd = (value: number | string | null | undefined): string => {
    if (value === null || value === undefined || value === '') {
        return '—';
    }
    const numeric = Number(value);
    if (Number.isNaN(numeric)) {
        return '—';
    }

    return `${new Intl.NumberFormat('fr-DZ', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(numeric)} DZD`;
};

const emptyVariantForm: VariantFormData = {
    name: '',
    sku: '',
    color: '',
    size: '',
    purchase_cost: '',
    selling_price: '',
    is_active: true,
};

export default function ProductVariantsSection({
    product,
}: ProductVariantsSectionProps) {
    const { props } = usePage<SharedPageProps>();
    const variants = product.variants ?? [];
    const isService = product.product_type === 'service';

    const [showAddForm, setShowAddForm] = useState(false);
    const [editingId, setEditingId] = useState<number | null>(null);

    const createForm = useForm<VariantFormData>({ ...emptyVariantForm });
    const editForm = useForm<VariantFormData>({ ...emptyVariantForm });

    const inheritedSellingPrice = product.selling_price ?? product.price;

    const handleCreate = (e: React.FormEvent) => {
        e.preventDefault();
        createForm.post(`/products/${product.id}/variants`, {
            preserveScroll: true,
            onSuccess: () => {
                createForm.reset();
                setShowAddForm(false);
            },
        });
    };

    const startEditing = (variant: ProductVariantItem) => {
        setShowAddForm(false);
        setEditingId(variant.id);
        editForm.setData({
            name: variant.name,
            sku: variant.sku ?? '',
            color: variant.color ?? '',
            size: variant.size ?? '',
            purchase_cost:
                variant.purchase_cost !== null &&
                variant.purchase_cost !== undefined
                    ? String(variant.purchase_cost)
                    : '',
            selling_price:
                variant.selling_price !== null &&
                variant.selling_price !== undefined
                    ? String(variant.selling_price)
                    : '',
            is_active: variant.is_active,
        });
        editForm.clearErrors();
    };

    const cancelEditing = () => {
        setEditingId(null);
        editForm.reset();
        editForm.clearErrors();
    };

    const handleUpdate = (e: React.FormEvent, variantId: number) => {
        e.preventDefault();
        editForm.put(`/products/${product.id}/variants/${variantId}`, {
            preserveScroll: true,
            onSuccess: () => {
                setEditingId(null);
            },
        });
    };

    const handleToggleActive = (variant: ProductVariantItem) => {
        router.put(
            `/products/${product.id}/variants/${variant.id}`,
            {
                name: variant.name,
                sku: variant.sku ?? '',
                color: variant.color ?? '',
                size: variant.size ?? '',
                purchase_cost:
                    variant.purchase_cost !== null &&
                    variant.purchase_cost !== undefined
                        ? String(variant.purchase_cost)
                        : '',
                selling_price:
                    variant.selling_price !== null &&
                    variant.selling_price !== undefined
                        ? String(variant.selling_price)
                        : '',
                is_active: !variant.is_active,
            },
            { preserveScroll: true },
        );
    };

    const handleDelete = (variant: ProductVariantItem) => {
        if (variant.is_default) {
            return;
        }
        if (
            !window.confirm(
                `Supprimer la variante « ${variant.name} » ? Cette action la retirera du catalogue actif.`,
            )
        ) {
            return;
        }

        router.delete(`/products/${product.id}/variants/${variant.id}`, {
            preserveScroll: true,
        });
    };

    return (
        <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div className="mb-5 flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <div className="flex items-center gap-2">
                        <Layers className="h-4 w-4 text-indigo-600" />
                        <h2 className="text-base font-semibold text-slate-900">
                            Variantes du produit
                        </h2>
                        {!isService && (
                            <span className="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                {variants.length}
                            </span>
                        )}
                    </div>
                    <p className="mt-1 text-xs text-slate-500">
                        Chaque déclinaison (couleur, taille, capacité) dispose de son propre SKU et peut surcharger les tarifs du produit en DZD.
                    </p>
                </div>

                {!isService && (
                    <button
                        type="button"
                        onClick={() => {
                            cancelEditing();
                            setShowAddForm((prev) => !prev);
                        }}
                        className="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-medium text-white shadow-2xs hover:bg-indigo-700"
                    >
                        {showAddForm ? (
                            <>
                                <X className="h-3.5 w-3.5" />
                                Annuler
                            </>
                        ) : (
                            <>
                                <Plus className="h-3.5 w-3.5" />
                                Ajouter une variante
                            </>
                        )}
                    </button>
                )}
            </div>

            {props.flash?.success && (
                <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800">
                    {props.flash.success}
                </div>
            )}

            {props.errors?.variant && (
                <div className="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                    {props.errors.variant}
                </div>
            )}

            {isService ? (
                <div className="flex items-start gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                    <Info className="mt-0.5 h-4 w-4 shrink-0 text-slate-500" />
                    <p>
                        Les produits de type <strong>Service / prestation virtuelle</strong> ne gèrent pas de variantes de stock multiples.
                    </p>
                </div>
            ) : (
                <div className="space-y-4">
                    {/* Add new variant form */}
                    {showAddForm && (
                        <form
                            onSubmit={handleCreate}
                            className="rounded-lg border border-indigo-200 bg-indigo-50/40 p-4"
                        >
                            <h3 className="mb-3 text-sm font-semibold text-slate-900">
                                Nouvelle variante
                            </h3>

                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label
                                        htmlFor="variant_new_name"
                                        className={labelClass}
                                    >
                                        Nom de la variante *
                                    </label>
                                    <input
                                        id="variant_new_name"
                                        type="text"
                                        value={createForm.data.name}
                                        onChange={(e) =>
                                            createForm.setData(
                                                'name',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Ex. 256 Go / Bleu, Noir / XL..."
                                        className={inputClass}
                                        required
                                    />
                                    {createForm.errors.name && (
                                        <p className={errorClass}>
                                            {createForm.errors.name}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label
                                        htmlFor="variant_new_sku"
                                        className={labelClass}
                                    >
                                        SKU dédié (unique)
                                    </label>
                                    <input
                                        id="variant_new_sku"
                                        type="text"
                                        value={createForm.data.sku}
                                        onChange={(e) =>
                                            createForm.setData(
                                                'sku',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Ex. IP15-256-BLU"
                                        className={inputClass}
                                    />
                                    {createForm.errors.sku && (
                                        <p className={errorClass}>
                                            {createForm.errors.sku}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label
                                        htmlFor="variant_new_color"
                                        className={labelClass}
                                    >
                                        Couleur
                                    </label>
                                    <input
                                        id="variant_new_color"
                                        type="text"
                                        value={createForm.data.color}
                                        onChange={(e) =>
                                            createForm.setData(
                                                'color',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Ex. Noir, Bleu Titane..."
                                        className={inputClass}
                                    />
                                    {createForm.errors.color && (
                                        <p className={errorClass}>
                                            {createForm.errors.color}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label
                                        htmlFor="variant_new_size"
                                        className={labelClass}
                                    >
                                        Taille / Capacité
                                    </label>
                                    <input
                                        id="variant_new_size"
                                        type="text"
                                        value={createForm.data.size}
                                        onChange={(e) =>
                                            createForm.setData(
                                                'size',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Ex. XL, 42, 256 Go..."
                                        className={inputClass}
                                    />
                                    {createForm.errors.size && (
                                        <p className={errorClass}>
                                            {createForm.errors.size}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label
                                        htmlFor="variant_new_purchase_cost"
                                        className={labelClass}
                                    >
                                        Prix d’achat (DZD, optionnel)
                                    </label>
                                    <input
                                        id="variant_new_purchase_cost"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={createForm.data.purchase_cost}
                                        onChange={(e) =>
                                            createForm.setData(
                                                'purchase_cost',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Hérite du produit si vide"
                                        className={inputClass}
                                    />
                                    {createForm.errors.purchase_cost && (
                                        <p className={errorClass}>
                                            {createForm.errors.purchase_cost}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label
                                        htmlFor="variant_new_selling_price"
                                        className={labelClass}
                                    >
                                        Prix de vente (DZD, optionnel)
                                    </label>
                                    <input
                                        id="variant_new_selling_price"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={createForm.data.selling_price}
                                        onChange={(e) =>
                                            createForm.setData(
                                                'selling_price',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Hérite du produit si vide"
                                        className={inputClass}
                                    />
                                    {createForm.errors.selling_price && (
                                        <p className={errorClass}>
                                            {createForm.errors.selling_price}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div className="mt-4 flex items-center justify-between">
                                <label className="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                                    <input
                                        type="checkbox"
                                        checked={createForm.data.is_active}
                                        onChange={(e) =>
                                            createForm.setData(
                                                'is_active',
                                                e.target.checked,
                                            )
                                        }
                                        className="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                    />
                                    Variante active
                                </label>

                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            createForm.reset();
                                            setShowAddForm(false);
                                        }}
                                        className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                    >
                                        Annuler
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={createForm.processing}
                                        className="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-1.5 text-xs font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                                    >
                                        <Check className="h-3.5 w-3.5" />
                                        {createForm.processing
                                            ? 'Ajout...'
                                            : 'Enregistrer la variante'}
                                    </button>
                                </div>
                            </div>
                        </form>
                    )}

                    {/* Variants list */}
                    {variants.length === 0 ? (
                        <div className="rounded-lg border border-dashed border-slate-200 p-6 text-center text-sm text-slate-500">
                            Aucune variante enregistrée pour ce produit.
                        </div>
                    ) : (
                        <div className="divide-y divide-slate-200 overflow-hidden rounded-lg border border-slate-200">
                            {variants.map((variant) => {
                                const isEditing = editingId === variant.id;

                                if (isEditing) {
                                    return (
                                        <form
                                            key={variant.id}
                                            onSubmit={(e) =>
                                                handleUpdate(e, variant.id)
                                            }
                                            className="bg-slate-50 p-4"
                                        >
                                            <div className="mb-3 flex items-center justify-between">
                                                <span className="text-xs font-semibold text-slate-900">
                                                    Modifier la variante
                                                    {variant.is_default && (
                                                        <span className="ml-2 rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-medium text-indigo-700">
                                                            Par défaut
                                                        </span>
                                                    )}
                                                </span>
                                            </div>

                                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                <div>
                                                    <label className={labelClass}>
                                                        Nom *
                                                    </label>
                                                    <input
                                                        type="text"
                                                        value={
                                                            editForm.data.name
                                                        }
                                                        onChange={(e) =>
                                                            editForm.setData(
                                                                'name',
                                                                e.target.value,
                                                            )
                                                        }
                                                        className={inputClass}
                                                        required
                                                    />
                                                    {editForm.errors.name && (
                                                        <p className={errorClass}>
                                                            {
                                                                editForm.errors
                                                                    .name
                                                            }
                                                        </p>
                                                    )}
                                                </div>

                                                <div>
                                                    <label className={labelClass}>
                                                        SKU
                                                        {variant.is_default
                                                            ? ' (synchronisé avec le produit)'
                                                            : ''}
                                                    </label>
                                                    <input
                                                        type="text"
                                                        value={
                                                            editForm.data.sku
                                                        }
                                                        onChange={(e) =>
                                                            editForm.setData(
                                                                'sku',
                                                                e.target.value,
                                                            )
                                                        }
                                                        className={inputClass}
                                                    />
                                                    {editForm.errors.sku && (
                                                        <p className={errorClass}>
                                                            {
                                                                editForm.errors
                                                                    .sku
                                                            }
                                                        </p>
                                                    )}
                                                </div>

                                                <div>
                                                    <label className={labelClass}>
                                                        Couleur
                                                    </label>
                                                    <input
                                                        type="text"
                                                        value={
                                                            editForm.data.color
                                                        }
                                                        onChange={(e) =>
                                                            editForm.setData(
                                                                'color',
                                                                e.target.value,
                                                            )
                                                        }
                                                        className={inputClass}
                                                    />
                                                </div>

                                                <div>
                                                    <label className={labelClass}>
                                                        Taille / Capacité
                                                    </label>
                                                    <input
                                                        type="text"
                                                        value={
                                                            editForm.data.size
                                                        }
                                                        onChange={(e) =>
                                                            editForm.setData(
                                                                'size',
                                                                e.target.value,
                                                            )
                                                        }
                                                        className={inputClass}
                                                    />
                                                </div>

                                                <div>
                                                    <label className={labelClass}>
                                                        Prix d’achat (DZD)
                                                    </label>
                                                    <input
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        value={
                                                            editForm.data
                                                                .purchase_cost
                                                        }
                                                        onChange={(e) =>
                                                            editForm.setData(
                                                                'purchase_cost',
                                                                e.target.value,
                                                            )
                                                        }
                                                        placeholder="Hérite du produit si vide"
                                                        className={inputClass}
                                                    />
                                                    {editForm.errors
                                                        .purchase_cost && (
                                                        <p className={errorClass}>
                                                            {
                                                                editForm.errors
                                                                    .purchase_cost
                                                            }
                                                        </p>
                                                    )}
                                                </div>

                                                <div>
                                                    <label className={labelClass}>
                                                        Prix de vente (DZD)
                                                    </label>
                                                    <input
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        value={
                                                            editForm.data
                                                                .selling_price
                                                        }
                                                        onChange={(e) =>
                                                            editForm.setData(
                                                                'selling_price',
                                                                e.target.value,
                                                            )
                                                        }
                                                        placeholder="Hérite du produit si vide"
                                                        className={inputClass}
                                                    />
                                                    {editForm.errors
                                                        .selling_price && (
                                                        <p className={errorClass}>
                                                            {
                                                                editForm.errors
                                                                    .selling_price
                                                            }
                                                        </p>
                                                    )}
                                                </div>
                                            </div>

                                            <div className="mt-4 flex items-center justify-between">
                                                <label className="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                                                    <input
                                                        type="checkbox"
                                                        checked={
                                                            editForm.data
                                                                .is_active
                                                        }
                                                        onChange={(e) =>
                                                            editForm.setData(
                                                                'is_active',
                                                                e.target
                                                                    .checked,
                                                            )
                                                        }
                                                        className="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                    />
                                                    Variante active
                                                </label>

                                                <div className="flex items-center gap-2">
                                                    <button
                                                        type="button"
                                                        onClick={cancelEditing}
                                                        className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                                    >
                                                        Annuler
                                                    </button>
                                                    <button
                                                        type="submit"
                                                        disabled={
                                                            editForm.processing
                                                        }
                                                        className="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-1.5 text-xs font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                                                    >
                                                        <Check className="h-3.5 w-3.5" />
                                                        {editForm.processing
                                                            ? 'Enregistrement...'
                                                            : 'Enregistrer'}
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    );
                                }

                                const hasOwnPurchaseCost =
                                    variant.purchase_cost !== null &&
                                    variant.purchase_cost !== '';
                                const hasOwnSellingPrice =
                                    variant.selling_price !== null &&
                                    variant.selling_price !== '';

                                return (
                                    <div
                                        key={variant.id}
                                        className="flex flex-wrap items-center justify-between gap-4 bg-white p-4"
                                    >
                                        <div className="min-w-0 flex-1 space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-medium text-slate-900">
                                                    {variant.name}
                                                </span>
                                                {variant.is_default && (
                                                    <span className="inline-flex rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                                        Par défaut
                                                    </span>
                                                )}
                                                <span
                                                    className={`inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ${
                                                        variant.is_active
                                                            ? 'bg-emerald-50 text-emerald-700'
                                                            : 'bg-slate-100 text-slate-500'
                                                    }`}
                                                >
                                                    {variant.is_active
                                                        ? 'Active'
                                                        : 'Désactivée'}
                                                </span>
                                            </div>

                                            <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                                <span>
                                                    SKU :{' '}
                                                    {variant.sku ? (
                                                        <span className="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-slate-700">
                                                            {variant.sku}
                                                        </span>
                                                    ) : (
                                                        <span className="text-slate-400">
                                                            Aucun
                                                        </span>
                                                    )}
                                                </span>
                                                {variant.color && (
                                                    <span>
                                                        Couleur :{' '}
                                                        <strong className="font-medium text-slate-700">
                                                            {variant.color}
                                                        </strong>
                                                    </span>
                                                )}
                                                {variant.size && (
                                                    <span>
                                                        Taille :{' '}
                                                        <strong className="font-medium text-slate-700">
                                                            {variant.size}
                                                        </strong>
                                                    </span>
                                                )}
                                            </div>

                                            <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs tabular-nums text-slate-600">
                                                <span>
                                                    Vente :{' '}
                                                    <strong className="font-semibold text-slate-900">
                                                        {formatDzd(
                                                            hasOwnSellingPrice
                                                                ? variant.selling_price
                                                                : inheritedSellingPrice,
                                                        )}
                                                    </strong>
                                                    {!hasOwnSellingPrice && (
                                                        <span className="ml-1 text-[11px] text-slate-400">
                                                            (hérité)
                                                        </span>
                                                    )}
                                                </span>
                                                <span>
                                                    Achat :{' '}
                                                    {formatDzd(
                                                        hasOwnPurchaseCost
                                                            ? variant.purchase_cost
                                                            : product.purchase_cost,
                                                    )}
                                                    {!hasOwnPurchaseCost &&
                                                        product.purchase_cost !==
                                                            null && (
                                                            <span className="ml-1 text-[11px] text-slate-400">
                                                                (hérité)
                                                            </span>
                                                        )}
                                                </span>
                                            </div>
                                        </div>

                                        <div className="flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    startEditing(variant)
                                                }
                                                title="Modifier la variante"
                                                className="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                            >
                                                <Pencil className="h-3.5 w-3.5" />
                                                Modifier
                                            </button>

                                            <button
                                                type="button"
                                                onClick={() =>
                                                    handleToggleActive(variant)
                                                }
                                                title={
                                                    variant.is_active
                                                        ? 'Désactiver la variante'
                                                        : 'Activer la variante'
                                                }
                                                className="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                            >
                                                <Power className="h-3.5 w-3.5" />
                                                {variant.is_active
                                                    ? 'Désactiver'
                                                    : 'Activer'}
                                            </button>

                                            <button
                                                type="button"
                                                onClick={() =>
                                                    handleDelete(variant)
                                                }
                                                disabled={variant.is_default}
                                                title={
                                                    variant.is_default
                                                        ? 'La variante par défaut ne peut pas être supprimée'
                                                        : 'Supprimer la variante'
                                                }
                                                className="inline-flex items-center rounded-lg border border-rose-200 bg-white p-1.5 text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:border-slate-200 disabled:text-slate-300 disabled:hover:bg-white"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>
            )}
        </section>
    );
}
