import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import ProductForm, {
    type Brand,
    type Family,
    type ProductFormData,
    type ProductTypeOption,
    type SubFamily,
    type SupplierOption,
    type Unit,
} from '@/components/Products/ProductForm';
import ProductVariantsSection, {
    type ProductVariantItem,
} from '@/components/Products/ProductVariantsSection';
import ProductBarcodesSection, {
    type ProductBarcodeItem,
} from '@/components/Products/ProductBarcodesSection';
import StockLayout from '@/layouts/StockLayout';

interface PriceHistoryItem {
    id: number;
    old_purchase_cost: string | number | null;
    new_purchase_cost: string | number | null;
    old_selling_price: string | number | null;
    new_selling_price: string | number | null;
    reason: string | null;
    created_at: string;
    user?: { name: string } | null;
}

interface Product {
    id: number;
    name: string;
    family_id: number;
    sub_family_id: number | null;
    product_type: string | null;
    brand_id: number | null;
    unit_id: number | null;
    supplier_id: number | null;
    sku: string | null;
    model: string | null;
    color: string | null;
    purchase_cost: number | string | null;
    selling_price: number | string | null;
    min_stock: number | string | null;
    image_link: string | null;
    price: number | string | null;
    description: string | null;
    status: 'available' | 'sold' | null;
    is_active: boolean | null;
    variants?: ProductVariantItem[];
    barcodes?: ProductBarcodeItem[];
    price_histories?: PriceHistoryItem[];
}

interface Props {
    product: Product;
    families: Family[];
    subFamilies: SubFamily[];
    brands: Brand[];
    units: Unit[];
    suppliers?: SupplierOption[];
    productTypes: ProductTypeOption[];
}

export default function Edit({
    product,
    families,
    subFamilies,
    brands,
    units,
    suppliers = [],
    productTypes,
}: Props) {
    const { data, setData, put, processing, errors } =
        useForm<ProductFormData>({
            name: product.name,
            family_id: String(product.family_id),
            sub_family_id: product.sub_family_id
                ? String(product.sub_family_id)
                : '',
            product_type: product.product_type ?? 'simple',
            brand_id: product.brand_id ? String(product.brand_id) : '',
            unit_id: product.unit_id ? String(product.unit_id) : '',
            supplier_id: product.supplier_id ? String(product.supplier_id) : '',
            sku: product.sku ?? '',
            model: product.model ?? '',
            color: product.color ?? '',
            purchase_cost:
                product.purchase_cost !== null &&
                product.purchase_cost !== undefined
                    ? String(product.purchase_cost)
                    : '',
            selling_price:
                product.selling_price !== null &&
                product.selling_price !== undefined
                    ? String(product.selling_price)
                    : '',
            min_stock:
                product.min_stock !== null && product.min_stock !== undefined
                    ? String(product.min_stock)
                    : '0',
            image_link: product.image_link ?? '',
            price:
                product.price !== null && product.price !== undefined
                    ? String(product.price)
                    : '',
            description: product.description ?? '',
            status: product.status ?? 'available',
            is_active: product.is_active ?? true,
        });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(`/products/${product.id}`);
    };

    return (
        <StockLayout
            current="products"
            title={`Modifier : ${product.name}`}
            subtitle="Mettez à jour la fiche stock, les tarifs en DZD et le classement du produit."
            actions={
                <Link
                    href="/products"
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    <ArrowLeft className="h-4 w-4" />
                    Retour
                </Link>
            }
        >
            <Head title="Modifier un produit" />

            <div className="mx-auto max-w-3xl space-y-6">
                <ProductForm
                    data={data}
                    errors={errors}
                    families={families}
                    subFamilies={subFamilies}
                    brands={brands}
                    units={units}
                    suppliers={suppliers}
                    productTypes={productTypes}
                    processing={processing}
                    submitLabel="Enregistrer les modifications"
                    processingLabel="Modification..."
                    showImagePreview
                    imagePlaceholder="https://..."
                    setData={setData}
                    onSubmit={submit}
                />

                <ProductVariantsSection product={product} />

                <ProductBarcodesSection
                    productId={product.id}
                    productName={product.name}
                    barcodes={product.barcodes ?? []}
                />

                {/* Price History */}
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 className="mb-3 text-base font-semibold text-slate-900">
                        Historique des prix (DZD)
                    </h2>
                    {(product.price_histories ?? []).length === 0 ? (
                        <p className="text-xs text-slate-500">
                            Aucun changement de prix enregistré pour le moment.
                        </p>
                    ) : (
                        <div className="divide-y divide-slate-100 text-xs">
                            {(product.price_histories ?? []).map((h) => (
                                <div key={h.id} className="flex flex-wrap items-center justify-between gap-2 py-2.5">
                                    <div>
                                        <span className="font-medium text-slate-800">
                                            {h.created_at.slice(0, 10)}
                                        </span>
                                        {h.reason && (
                                            <span className="ml-2 text-slate-500">· {h.reason}</span>
                                        )}
                                        {h.user && (
                                            <span className="ml-2 text-slate-400">({h.user.name})</span>
                                        )}
                                    </div>
                                    <div className="flex gap-4 tabular-nums">
                                        <span>
                                            Achat : {h.old_purchase_cost ?? '—'} →{' '}
                                            <strong className="text-slate-900">{h.new_purchase_cost ?? '—'} DA</strong>
                                        </span>
                                        <span>
                                            Vente : {h.old_selling_price ?? '—'} →{' '}
                                            <strong className="text-slate-900">{h.new_selling_price ?? '—'} DA</strong>
                                        </span>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </StockLayout>
    );
}
