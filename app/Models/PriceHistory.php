<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceHistory extends Model
{
    protected $fillable = [
        'product_id',
        'user_id',
        'old_purchase_cost',
        'new_purchase_cost',
        'old_selling_price',
        'new_selling_price',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'old_purchase_cost' => 'decimal:2',
            'new_purchase_cost' => 'decimal:2',
            'old_selling_price' => 'decimal:2',
            'new_selling_price' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
