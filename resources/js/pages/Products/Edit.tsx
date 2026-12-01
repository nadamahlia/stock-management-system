import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import ProductForm, {
    type Brand,
    type Family,
    type ProductFormData,
    type ProductTypeOption,
    type SubFamily,
    type Unit,
} from '@/components/Products/ProductForm';
import ProductVariantsSection, {
    type ProductVariantItem,
} from '@/components/Products/ProductVariantsSection';
import StockLayout from '@/layouts/StockLayout';

interface Product {
    id: number;
    name: string;
    family_id: number;
    sub_family_id: number | null;
    product_type: string | null;
    brand_id: number | null;
    unit_id: number | null;
    sku: string | null;
    model: string | null;
    color: string | null;
    purchase_cost: number | string | null;
    selling_price: number | string | null;
    image_link: string | null;
    price: number | string | null;
    description: string | null;
    status: 'available' | 'sold' | null;
    is_active: boolean | null;
    variants?: ProductVariantItem[];
}

interface Props {
    product: Product;
    families: Family[];
    subFamilies: SubFamily[];
    brands: Brand[];
    units: Unit[];
    productTypes: ProductTypeOption[];
}

export default function Edit({
    product,
    families,
    subFamilies,
    brands,
    units,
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
            </div>
        </StockLayout>
    );
}
