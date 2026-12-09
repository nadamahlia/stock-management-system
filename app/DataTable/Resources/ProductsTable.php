<?php

namespace App\DataTable\Resources;

use App\DataTable\Column;
use App\DataTable\DataTableResource;
use App\DataTable\QueryFilter;
use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Catalogue products DataTable. Static filters were moved here unchanged
 * from ProductController::index().
 */
class ProductsTable extends DataTableResource
{
    private const EFFECTIVE_PRICE = 'COALESCE(products.selling_price, products.price)';

    public function name(): string
    {
        return 'products';
    }

    public function baseQuery(): Builder
    {
        return Product::query();
    }

    public function columns(): array
    {
        return [
            Column::text('name', 'Produit')->aggregates(['count']),
            Column::text('sku', 'SKU'),
            Column::text('family', 'Famille')->relation('family', 'name'),
            Column::text('unit', 'Unité')->relation('unit', 'symbol')->align('center'),
            Column::numeric('purchase_cost', 'Coût d’achat (DZD)')
                ->aggregates(['sum', 'avg']),
            Column::numeric('effective_price', 'Prix de vente (DZD)')
                ->expression(self::EFFECTIVE_PRICE)
                ->aggregates(['sum', 'avg', 'min', 'max']),
            Column::text('status', 'Statut'),
            Column::boolean('is_active', 'Actif')->align('center'),
            Column::text('brand', 'Marque')->relation('brand', 'name')->hiddenByDefault(),
            Column::text('model', 'Modèle')->hiddenByDefault(),
            Column::text('color', 'Couleur')->hiddenByDefault(),
            Column::date('created_at', 'Créé le')->hiddenByDefault(),
        ];
    }

    public function legacySorts(): array
    {
        return [
            'name_asc' => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
            'price_asc' => ['effective_price', 'asc'],
            'price_desc' => ['effective_price', 'desc'],
            'sku_asc' => ['sku', 'asc'],
        ];
    }

    public function decorateRows(Builder $query): void
    {
        $query->with(['family', 'subFamily', 'brand', 'unit', 'supplier'])
            ->withCount('variants')
            ->withSum('stockBalances', 'quantity');
    }

    public function exportValue(Model $row, Column $column): mixed
    {
        return match ($column->key) {
            'family' => $row->family?->name,
            'brand' => $row->brand?->name,
            'unit' => $row->unit?->symbol,
            'effective_price' => $row->selling_price ?? $row->price,
            'status' => $row->status === 'sold' ? 'Vendu' : 'Disponible',
            'is_active' => $row->is_active ? 'Oui' : 'Non',
            'created_at' => $row->created_at?->format('Y-m-d H:i'),
            default => parent::exportValue($row, $column),
        };
    }

    public function applyStaticFilters(Builder $query, Request $request): void
    {
        // Global search across product name, SKU, model, color, and variant SKUs
        $name = trim((string) $request->input('name', ''));

        if ($name !== '') {
            $query->where(function (Builder $q) use ($name) {
                QueryFilter::applyLike($q, 'products.name', $name);
                QueryFilter::applyLike($q, 'products.sku', $name, boolean: 'or');
                QueryFilter::applyLike($q, 'products.model', $name, boolean: 'or');
                QueryFilter::applyLike($q, 'products.color', $name, boolean: 'or');
                $q->orWhereHas('variants', function (Builder $variantQuery) use ($name) {
                    QueryFilter::applyLike($variantQuery, 'product_variants.sku', $name);
                });
                $q->orWhereHas('barcodes', function (Builder $barcodeQuery) use ($name) {
                    QueryFilter::applyLike($barcodeQuery, 'product_barcodes.code', $name);
                });
            });
        }

        foreach (['family_id', 'sub_family_id', 'brand_id', 'unit_id'] as $key) {
            $value = $request->input($key);

            if ($request->filled($key) && is_numeric($value)) {
                $query->where("products.{$key}", (int) $value);
            }
        }

        // Exact marketplace price in DZD (legacy direct query param)
        $price = $request->input('price');

        if ($request->filled('price') && is_numeric($price)) {
            $query->where('products.price', $price);
        }

        // DZD price range (inventory selling_price when set, otherwise marketplace price)
        $priceMin = $request->input('price_min');

        if ($request->filled('price_min') && is_numeric($priceMin)) {
            $query->whereRaw(self::EFFECTIVE_PRICE.' >= CAST(? AS NUMERIC)', [(string) $priceMin]);
        }

        $priceMax = $request->input('price_max');

        if ($request->filled('price_max') && is_numeric($priceMax)) {
            $query->whereRaw(self::EFFECTIVE_PRICE.' <= CAST(? AS NUMERIC)', [(string) $priceMax]);
        }

        // Marketplace status
        $status = $request->input('status');

        if (in_array($status, ['available', 'sold'], true)) {
            $query->where('products.status', $status);
        }

        // Inventory catalog active flag
        $isActive = $request->input('is_active');

        if ($isActive === '1' || $isActive === 'true') {
            $query->where('products.is_active', true);
        } elseif ($isActive === '0' || $isActive === 'false') {
            $query->where('products.is_active', false);
        }

        // Inventory product type
        $productType = $request->input('product_type');

        if (is_string($productType) && ProductType::tryFrom($productType) !== null) {
            $query->where('products.product_type', $productType);
        }

        // Stock availability / alerts filter
        $stockLevel = $request->input('stock_level');
        $stockSumExpr = 'COALESCE((SELECT SUM(quantity) FROM stock_balances WHERE stock_balances.product_id = products.id), 0)';

        if ($stockLevel === 'out_of_stock') {
            $query->where('products.product_type', '!=', ProductType::Service->value)
                ->whereRaw("{$stockSumExpr} <= 0");
        } elseif ($stockLevel === 'low_stock') {
            $query->where('products.product_type', '!=', ProductType::Service->value)
                ->where('products.min_stock', '>', 0)
                ->whereRaw("{$stockSumExpr} > 0 AND {$stockSumExpr} <= products.min_stock");
        } elseif ($stockLevel === 'in_stock') {
            $query->where('products.product_type', '!=', ProductType::Service->value)
                ->whereRaw("{$stockSumExpr} > 0");
        }
    }

    public function staticFilterState(Request $request): array
    {
        $string = fn (string $key): string => is_scalar($request->input($key)) ? (string) $request->input($key) : '';

        return [
            'name' => trim($string('name')),
            'family_id' => $string('family_id'),
            'sub_family_id' => $string('sub_family_id'),
            'brand_id' => $string('brand_id'),
            'unit_id' => $string('unit_id'),
            'price' => $string('price'),
            'price_min' => $string('price_min'),
            'price_max' => $string('price_max'),
            'status' => $string('status'),
            'is_active' => $string('is_active'),
            'product_type' => $string('product_type'),
            'stock_level' => $string('stock_level'),
            'sort' => $string('sort') !== '' ? $string('sort') : 'latest',
        ];
    }
}
