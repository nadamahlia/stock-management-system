import { Link } from '@inertiajs/react';

export interface Family {
    id: number;
    name: string;
}

export interface SubFamily {
    id: number;
    name: string;
    family_id: number;
}

export interface Brand {
    id: number;
    name: string;
}

export interface Unit {
    id: number;
    name: string;
    symbol: string;
    allows_decimal: boolean;
}

export interface ProductTypeOption {
    value: string;
    label: string;
}

export interface SupplierOption {
    id: number;
    name: string;
}

export interface ProductFormData {
    name: string;
    family_id: string;
    sub_family_id: string;
    product_type: string;
    brand_id: string;
    unit_id: string;
    supplier_id: string;
    sku: string;
    model: string;
    color: string;
    purchase_cost: string;
    selling_price: string;
    min_stock: string;
    image_link: string;
    price: string;
    description: string;
    status: 'available' | 'sold';
    is_active: boolean;
}

interface ProductFormProps {
    data: ProductFormData;
    errors: Partial<Record<keyof ProductFormData, string>>;
    families: Family[];
    subFamilies: SubFamily[];
    brands: Brand[];
    units: Unit[];
    suppliers?: SupplierOption[];
    productTypes: ProductTypeOption[];
    processing: boolean;
    submitLabel: string;
    processingLabel: string;
    showImagePreview?: boolean;
    imagePlaceholder?: string;
    setData: {
        <K extends keyof ProductFormData>(key: K, value: ProductFormData[K]): void;
        (updater: (previous: ProductFormData) => ProductFormData): void;
    };
    onSubmit: (e: React.FormEvent) => void;
}

const inputClass =
    'mt-1.5 block w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100 disabled:text-slate-400';

const labelClass = 'block text-sm font-medium text-slate-700';

const errorClass = 'mt-1 text-xs font-medium text-rose-600';

export default function ProductForm({
    data,
    errors,
    families,
    subFamilies,
    brands,
    units,
    suppliers = [],
    productTypes,
    processing,
    submitLabel,
    processingLabel,
    showImagePreview = false,
    imagePlaceholder = '/images/mon-image.png',
    setData,
    onSubmit,
}: ProductFormProps) {
    // Display only subfamilies belonging to the currently selected family.
    const filteredSubFamilies = subFamilies.filter(
        (subFamily) => String(subFamily.family_id) === data.family_id,
    );

    const subFamilyPlaceholder = !data.family_id
        ? '-- Choisir d’abord une famille --'
        : filteredSubFamilies.length === 0
          ? '-- Aucune sous-famille disponible --'
          : '-- Choisir une sous-famille --';

    return (
        <form onSubmit={onSubmit} className="space-y-6">
            {/* Inventory & Classification */}
            <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <div className="mb-5 border-b border-slate-100 pb-3">
                    <h2 className="text-base font-semibold text-slate-900">
                        Classification &amp; fiche stock
                    </h2>
                    <p className="mt-0.5 text-xs text-slate-500">
                        Identification, type de suivi et tarification interne en DZD.
                    </p>
                </div>

                <div className="space-y-4">
                    <div>
                        <label htmlFor="name" className={labelClass}>
                            Nom du produit *
                        </label>
                        <input
                            id="name"
                            type="text"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            required
                            className={inputClass}
                            placeholder="Ex. Ordinateur portable"
                        />
                        {errors.name && <p className={errorClass}>{errors.name}</p>}
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label htmlFor="product_type" className={labelClass}>
                                Type de produit *
                            </label>
                            <select
                                id="product_type"
                                value={data.product_type}
                                onChange={(e) =>
                                    setData('product_type', e.target.value)
                                }
                                required
                                className={inputClass}
                            >
                                {productTypes.map((type) => (
                                    <option key={type.value} value={type.value}>
                                        {type.label}
                                    </option>
                                ))}
                            </select>
                            {errors.product_type && (
                                <p className={errorClass}>{errors.product_type}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="sku" className={labelClass}>
                                SKU / Référence interne
                            </label>
                            <input
                                id="sku"
                                type="text"
                                value={data.sku}
                                onChange={(e) => setData('sku', e.target.value)}
                                maxLength={100}
                                className={`${inputClass} font-mono`}
                                placeholder="Ex. PRD-0001"
                            />
                            {errors.sku && <p className={errorClass}>{errors.sku}</p>}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <div className="flex items-center justify-between">
                                <label htmlFor="family_id" className={labelClass}>
                                    Famille *
                                </label>
                                <Link
                                    href="/families/create"
                                    className="text-xs font-medium text-indigo-600 hover:text-indigo-500"
                                >
                                    + Ajouter
                                </Link>
                            </div>
                            <select
                                id="family_id"
                                value={data.family_id}
                                onChange={(e) =>
                                    setData((previous) => ({
                                        ...previous,
                                        family_id: e.target.value,
                                        sub_family_id: '',
                                    }))
                                }
                                required
                                className={inputClass}
                            >
                                <option value="">-- Choisir une famille --</option>
                                {families.map((family) => (
                                    <option key={family.id} value={family.id}>
                                        {family.name}
                                    </option>
                                ))}
                            </select>
                            {errors.family_id && (
                                <p className={errorClass}>{errors.family_id}</p>
                            )}
                        </div>

                        <div>
                            <div className="flex items-center justify-between">
                                <label
                                    htmlFor="sub_family_id"
                                    className={labelClass}
                                >
                                    Sous-famille
                                </label>
                                <Link
                                    href="/sub-families/create"
                                    className="text-xs font-medium text-indigo-600 hover:text-indigo-500"
                                >
                                    + Ajouter
                                </Link>
                            </div>
                            <select
                                id="sub_family_id"
                                value={data.sub_family_id}
                                onChange={(e) =>
                                    setData('sub_family_id', e.target.value)
                                }
                                disabled={
                                    !data.family_id ||
                                    filteredSubFamilies.length === 0
                                }
                                className={inputClass}
                            >
                                <option value="">{subFamilyPlaceholder}</option>
                                {filteredSubFamilies.map((subFamily) => (
                                    <option key={subFamily.id} value={subFamily.id}>
                                        {subFamily.name}
                                    </option>
                                ))}
                            </select>
                            {errors.sub_family_id && (
                                <p className={errorClass}>{errors.sub_family_id}</p>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <div className="flex items-center justify-between">
                                <label htmlFor="brand_id" className={labelClass}>
                                    Marque
                                </label>
                                <Link
                                    href="/brands/create"
                                    className="text-xs font-medium text-indigo-600 hover:text-indigo-500"
                                >
                                    + Ajouter
                                </Link>
                            </div>
                            <select
                                id="brand_id"
                                value={data.brand_id}
                                onChange={(e) =>
                                    setData('brand_id', e.target.value)
                                }
                                className={inputClass}
                            >
                                <option value="">-- Aucune marque --</option>
                                {brands.map((brand) => (
                                    <option key={brand.id} value={brand.id}>
                                        {brand.name}
                                    </option>
                                ))}
                            </select>
                            {errors.brand_id && (
                                <p className={errorClass}>{errors.brand_id}</p>
                            )}
                        </div>

                        <div>
                            <div className="flex items-center justify-between">
                                <label htmlFor="unit_id" className={labelClass}>
                                    Unité de mesure
                                </label>
                                <Link
                                    href="/units/create"
                                    className="text-xs font-medium text-indigo-600 hover:text-indigo-500"
                                >
                                    + Ajouter
                                </Link>
                            </div>
                            <select
                                id="unit_id"
                                value={data.unit_id}
                                onChange={(e) => setData('unit_id', e.target.value)}
                                className={inputClass}
                            >
                                <option value="">-- Choisir une unité --</option>
                                {units.map((unit) => (
                                    <option key={unit.id} value={unit.id}>
                                        {unit.name} ({unit.symbol})
                                        {unit.allows_decimal ? ' · décimal' : ''}
                                    </option>
                                ))}
                            </select>
                            {errors.unit_id && (
                                <p className={errorClass}>{errors.unit_id}</p>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label htmlFor="model" className={labelClass}>
                                Modèle
                            </label>
                            <input
                                id="model"
                                type="text"
                                value={data.model}
                                onChange={(e) => setData('model', e.target.value)}
                                maxLength={255}
                                className={inputClass}
                                placeholder="Ex. ThinkPad X1 Carbon"
                            />
                            {errors.model && (
                                <p className={errorClass}>{errors.model}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="color" className={labelClass}>
                                Couleur
                            </label>
                            <input
                                id="color"
                                type="text"
                                value={data.color}
                                onChange={(e) => setData('color', e.target.value)}
                                maxLength={100}
                                className={inputClass}
                                placeholder="Ex. Noir"
                            />
                            {errors.color && (
                                <p className={errorClass}>{errors.color}</p>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label htmlFor="purchase_cost" className={labelClass}>
                                Coût d'achat (DZD)
                            </label>
                            <input
                                id="purchase_cost"
                                type="number"
                                min="0"
                                max="9999999999.99"
                                step="0.01"
                                value={data.purchase_cost}
                                onChange={(e) =>
                                    setData('purchase_cost', e.target.value)
                                }
                                className={inputClass}
                                placeholder="Ex. 35000"
                            />
                            {errors.purchase_cost && (
                                <p className={errorClass}>{errors.purchase_cost}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="selling_price" className={labelClass}>
                                Prix de vente gestion (DZD)
                            </label>
                            <input
                                id="selling_price"
                                type="number"
                                min="0"
                                max="9999999999.99"
                                step="0.01"
                                value={data.selling_price}
                                onChange={(e) =>
                                    setData('selling_price', e.target.value)
                                }
                                className={inputClass}
                                placeholder="Ex. 45000"
                            />
                            {errors.selling_price && (
                                <p className={errorClass}>{errors.selling_price}</p>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label htmlFor="min_stock" className={labelClass}>
                                Stock minimum (seuil d&apos;alerte)
                            </label>
                            <input
                                id="min_stock"
                                type="number"
                                min="0"
                                step="0.0001"
                                value={data.min_stock}
                                onChange={(e) =>
                                    setData('min_stock', e.target.value)
                                }
                                className={inputClass}
                                placeholder="Ex. 5"
                            />
                            {errors.min_stock && (
                                <p className={errorClass}>{errors.min_stock}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="supplier_id" className={labelClass}>
                                Fournisseur principal
                            </label>
                            <select
                                id="supplier_id"
                                value={data.supplier_id}
                                onChange={(e) =>
                                    setData('supplier_id', e.target.value)
                                }
                                className={inputClass}
                            >
                                <option value="">-- Aucun fournisseur --</option>
                                {suppliers.map((s) => (
                                    <option key={s.id} value={String(s.id)}>
                                        {s.name}
                                    </option>
                                ))}
                            </select>
                            {errors.supplier_id && (
                                <p className={errorClass}>{errors.supplier_id}</p>
                            )}
                        </div>
                    </div>

                    <label className="inline-flex cursor-pointer items-center gap-2.5 pt-1 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            checked={data.is_active}
                            onChange={(e) =>
                                setData('is_active', e.target.checked)
                            }
                            className="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span>Produit actif dans le catalogue de stock</span>
                    </label>
                </div>
            </section>

            {/* Marketplace & Media */}
            <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <div className="mb-5 border-b border-slate-100 pb-3">
                    <h2 className="text-base font-semibold text-slate-900">
                        Catalogue marketplace &amp; média
                    </h2>
                    <p className="mt-0.5 text-xs text-slate-500">
                        Informations conservées pour la vitrine et les commandes existantes.
                    </p>
                </div>

                <div className="space-y-4">
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label htmlFor="price" className={labelClass}>
                                Prix catalogue / annonce (DA) *
                            </label>
                            <input
                                id="price"
                                type="number"
                                min="0"
                                max="9999999999.99"
                                step="0.01"
                                value={data.price}
                                onChange={(e) => setData('price', e.target.value)}
                                required
                                className={inputClass}
                                placeholder="Ex. 45000"
                            />
                            {errors.price && (
                                <p className={errorClass}>{errors.price}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="status" className={labelClass}>
                                Statut de l'annonce
                            </label>
                            <select
                                id="status"
                                value={data.status}
                                onChange={(e) =>
                                    setData(
                                        'status',
                                        e.target.value as 'available' | 'sold',
                                    )
                                }
                                className={inputClass}
                            >
                                <option value="available">Disponible</option>
                                <option value="sold">Vendu</option>
                            </select>
                            {errors.status && (
                                <p className={errorClass}>{errors.status}</p>
                            )}
                        </div>
                    </div>

                    <div>
                        <label htmlFor="description" className={labelClass}>
                            Description
                        </label>
                        <textarea
                            id="description"
                            value={data.description}
                            onChange={(e) =>
                                setData('description', e.target.value)
                            }
                            maxLength={5000}
                            rows={4}
                            className={inputClass}
                            placeholder="Décrivez le produit et ses caractéristiques..."
                        />
                        {errors.description && (
                            <p className={errorClass}>{errors.description}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="image_link" className={labelClass}>
                            Chemin de l'image
                        </label>
                        <input
                            id="image_link"
                            type="text"
                            value={data.image_link}
                            onChange={(e) =>
                                setData('image_link', e.target.value)
                            }
                            className={inputClass}
                            placeholder={imagePlaceholder}
                        />
                        {errors.image_link && (
                            <p className={errorClass}>{errors.image_link}</p>
                        )}
                    </div>

                    {showImagePreview && data.image_link && (
                        <div className="rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <p className="mb-2 text-xs font-medium text-slate-500">
                                Aperçu
                            </p>
                            <img
                                src={data.image_link}
                                alt={data.name}
                                className="h-32 w-48 rounded-lg object-cover ring-1 ring-slate-200"
                            />
                        </div>
                    )}
                </div>
            </section>

            <div className="flex items-center justify-end gap-3">
                <Link
                    href="/products"
                    className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Annuler
                </Link>
                <button
                    type="submit"
                    disabled={processing}
                    className="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-slate-800 disabled:opacity-50"
                >
                    {processing ? processingLabel : submitLabel}
                </button>
            </div>
        </form>
    );
}
