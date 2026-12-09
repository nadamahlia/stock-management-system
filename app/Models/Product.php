<?php

namespace App\Models;

use App\Enums\ProductType;
use App\Observers\ProductObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ObservedBy([ProductObserver::class])]
class Product extends Model
{
    protected $fillable = [
        'name',
        'family_id',
        'sub_family_id',
        'product_type',
        'brand_id',
        'unit_id',
        'supplier_id',
        'sku',
        'model',
        'color',
        'purchase_cost',
        'selling_price',
        'min_stock',
        'image_link',
        'user_id',
        'price',
        'description',
        'status',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'product_type' => ProductType::class,
            'purchase_cost' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'min_stock' => 'decimal:4',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function subFamily(): BelongsTo
    {
        return $this->belongsTo(SubFamily::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function barcodes(): HasMany
    {
        return $this->hasMany(ProductBarcode::class);
    }

    public function stockBalances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function lots(): HasMany
    {
        return $this->hasMany(ProductLot::class);
    }

    public function serials(): HasMany
    {
        return $this->hasMany(ProductSerial::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }

    public function defaultVariant(): HasOne
    {
        return $this->hasOne(ProductVariant::class)->where('is_default', true);
    }

    public function supportsVariants(): bool
    {
        return $this->product_type !== ProductType::Service;
    }

    // Commandes associées à ce produit (workflow marketplace)
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
