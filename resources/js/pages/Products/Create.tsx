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
import StockLayout from '@/layouts/StockLayout';

interface Props {
    families: Family[];
    subFamilies: SubFamily[];
    brands: Brand[];
    units: Unit[];
    suppliers?: SupplierOption[];
    productTypes: ProductTypeOption[];
}

export default function Create({
    families,
    subFamilies,
    brands,
    units,
    suppliers = [],
    productTypes,
}: Props) {
    const { data, setData, post, processing, errors } =
        useForm<ProductFormData>({
            name: '',
            family_id: '',
            sub_family_id: '',
            product_type: 'simple',
            brand_id: '',
            unit_id: '',
            supplier_id: '',
            sku: '',
            model: '',
            color: '',
            purchase_cost: '',
            selling_price: '',
            min_stock: '0',
            image_link: '',
            price: '',
            description: '',
            status: 'available',
            is_active: true,
        });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/products');
    };

    return (
        <StockLayout
            current="products"
            title="Nouveau produit"
            subtitle="Renseignez la fiche d'inventaire (DZD) et les informations catalogue."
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
            <Head title="Ajouter un produit" />

            <div className="mx-auto max-w-3xl">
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
                    submitLabel="Enregistrer le produit"
                    processingLabel="Enregistrement..."
                    setData={setData}
                    onSubmit={submit}
                />
            </div>
        </StockLayout>
    );
}
