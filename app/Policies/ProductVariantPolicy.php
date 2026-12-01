<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;

class ProductVariantPolicy
{
    public function create(User $user, Product $product): bool
    {
        return $this->canManageProduct($user, $product);
    }

    public function update(User $user, ProductVariant $variant): bool
    {
        return $variant->product !== null
            && $this->canManageProduct($user, $variant->product);
    }

    public function delete(User $user, ProductVariant $variant): bool
    {
        return $variant->product !== null
            && $this->canManageProduct($user, $variant->product);
    }

    private function canManageProduct(User $user, Product $product): bool
    {
        return $user->role === 'admin'
            || (
                $user->role === 'user'
                && (int) $product->user_id === (int) $user->id
            );
    }
}
