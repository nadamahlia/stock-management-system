<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Brand;
use App\Models\Family;
use App\Models\Product;
use App\Models\SubFamily;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductFilterSortTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_products_can_be_filtered_by_classification_brand_unit_price_and_active_flag(): void
    {
        $user = $this->createUser();

        $phones = Family::create(['name' => 'Smartphones']);
        $laptops = Family::create(['name' => 'Laptops']);

        $android = SubFamily::create(['name' => 'Android', 'family_id' => $phones->id]);
        $ios = SubFamily::create(['name' => 'iOS', 'family_id' => $phones->id]);

        $samsung = Brand::create(['name' => 'Samsung', 'is_active' => true]);
        $apple = Brand::create(['name' => 'Apple', 'is_active' => true]);

        $pcs = Unit::create(['name' => 'Pièce', 'symbol' => 'pcs']);
        $box = Unit::create(['name' => 'Boîte', 'symbol' => 'box']);

        $target = Product::create([
            'name' => 'Galaxy S24',
            'family_id' => $phones->id,
            'sub_family_id' => $android->id,
            'brand_id' => $samsung->id,
            'unit_id' => $pcs->id,
            'product_type' => ProductType::Serialized->value,
            'sku' => 'SAM-S24-BLK',
            'model' => 'SM-S921B',
            'color' => 'Noir Titane',
            'selling_price' => 145000,
            'price' => 150000,
            'status' => 'available',
            'is_active' => true,
            'user_id' => $user->id,
        ]);

        // Different subfamily & brand & inactive
        Product::create([
            'name' => 'iPhone 15',
            'family_id' => $phones->id,
            'sub_family_id' => $ios->id,
            'brand_id' => $apple->id,
            'unit_id' => $box->id,
            'product_type' => ProductType::Serialized->value,
            'sku' => 'APL-15-BLU',
            'model' => 'A3090',
            'color' => 'Bleu',
            'selling_price' => 195000,
            'price' => 195000,
            'status' => 'sold',
            'is_active' => false,
            'user_id' => $user->id,
        ]);

        // Different family & simple type & lower price
        Product::create([
            'name' => 'ThinkPad X1',
            'family_id' => $laptops->id,
            'brand_id' => $samsung->id,
            'unit_id' => $pcs->id,
            'product_type' => ProductType::Simple->value,
            'sku' => 'LEN-X1',
            'model' => 'Gen 11',
            'color' => 'Carbone',
            'selling_price' => 80000,
            'price' => 80000,
            'status' => 'available',
            'is_active' => true,
            'user_id' => $user->id,
        ]);

        // 1. Family + Subfamily
        $this->actingAs($user)
            ->get(route('products.index', [
                'family_id' => $phones->id,
                'sub_family_id' => $android->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Index')
                ->has('products.data', 1)
                ->where('products.data.0.id', $target->id)
            );

        // 2. Brand + Unit
        $this->actingAs($user)
            ->get(route('products.index', [
                'brand_id' => $apple->id,
                'unit_id' => $box->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.name', 'iPhone 15')
            );

        // 3. Price range (100k - 160k DZD)
        $this->actingAs($user)
            ->get(route('products.index', [
                'price_min' => '100000',
                'price_max' => '160000',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.id', $target->id)
            );

        // 4. is_active = 0
        $this->actingAs($user)
            ->get(route('products.index', ['is_active' => '0']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.name', 'iPhone 15')
            );

        // 5. Global search by model and color
        $this->actingAs($user)
            ->get(route('products.index', ['name' => 'SM-S921B']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.id', $target->id)
            );

        $this->actingAs($user)
            ->get(route('products.index', ['name' => 'Titane']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.id', $target->id)
            );
    }

    public function test_products_can_be_sorted(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Accessoires']);

        Product::create([
            'name' => 'Zebra Cable',
            'family_id' => $family->id,
            'sku' => 'SKU-B',
            'selling_price' => 1200,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        Product::create([
            'name' => 'Alpha Charger',
            'family_id' => $family->id,
            'sku' => 'SKU-A',
            'selling_price' => 3500,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        // price_asc
        $this->actingAs($user)
            ->get(route('products.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.data.0.name', 'Zebra Cable')
                ->where('products.data.1.name', 'Alpha Charger')
            );

        // name_desc
        $this->actingAs($user)
            ->get(route('products.index', ['sort' => 'name_desc']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.data.0.name', 'Zebra Cable')
                ->where('products.data.1.name', 'Alpha Charger')
            );

        // sku_asc
        $this->actingAs($user)
            ->get(route('products.index', ['sort' => 'sku_asc']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.data.0.sku', 'SKU-A')
                ->where('products.data.1.sku', 'SKU-B')
            );
    }
}
