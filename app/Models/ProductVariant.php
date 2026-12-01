<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_id',
        'name',
        'sku',
        'color',
        'size',
        'purchase_cost',
        'selling_price',
        'is_active',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'purchase_cost' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Effective purchase cost in DZD (inherits from parent product when null).
     */
    public function effectivePurchaseCost(): ?string
    {
        if ($this->purchase_cost !== null) {
            return (string) $this->purchase_cost;
        }

        return $this->product?->purchase_cost !== null
            ? (string) $this->product->purchase_cost
            : null;
    }

    /**
     * Effective selling price in DZD (inherits from parent product when null).
     */
    public function effectiveSellingPrice(): ?string
    {
        if ($this->selling_price !== null) {
            return (string) $this->selling_price;
        }

        if ($this->product?->selling_price !== null) {
            return (string) $this->product->selling_price;
        }

        return $this->product?->price !== null
            ? (string) $this->product->price
            : null;
    }

    /**
     * Extension hook for Phase 2+ (stock movements, purchase/sale lines, etc.).
     */
    public function isReferenced(): bool
    {
        return false;
    }

    public function canBeDeleted(): bool
    {
        return ! $this->is_default && ! $this->isReferenced();
    }
}
