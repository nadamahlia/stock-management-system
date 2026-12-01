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

class CatalogBrandsUnitsTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_brands_crud_and_delete_protection(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Smartphones']);

        $this->actingAs($user)
            ->post(route('brands.store'), [
                'name' => 'Samsung',
                'is_active' => true,
            ])
            ->assertRedirect(route('brands.index'));

        $brand = Brand::where('name', 'Samsung')->firstOrFail();

        $this->actingAs($user)
            ->get(route('brands.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Brands/Index')
                ->has('brands.data', 1)
            );

        $this->actingAs($user)
            ->put(route('brands.update', $brand), [
                'name' => 'Samsung Electronics',
                'is_active' => false,
            ])
            ->assertRedirect(route('brands.index'));

        $this->assertDatabaseHas('brands', [
            'id' => $brand->id,
            'name' => 'Samsung Electronics',
            'is_active' => false,
        ]);

        Product::create([
            'name' => 'Galaxy S24',
            'family_id' => $family->id,
            'brand_id' => $brand->id,
            'user_id' => $user->id,
            'price' => 140000,
            'status' => 'available',
        ]);

        $this->actingAs($user)
            ->delete(route('brands.destroy', $brand))
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('brands', ['id' => $brand->id]);
    }

    public function test_units_crud_and_delete_protection(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Bricolage']);

        $this->actingAs($user)
            ->post(route('units.store'), [
                'name' => 'Mètre',
                'symbol' => 'm',
                'allows_decimal' => true,
                'is_active' => true,
            ])
            ->assertRedirect(route('units.index'));

        $unit = Unit::where('symbol', 'm')->firstOrFail();
        $this->assertTrue($unit->allows_decimal);

        Product::create([
            'name' => 'Câble RJ45',
            'family_id' => $family->id,
            'unit_id' => $unit->id,
            'product_type' => ProductType::Bulk->value,
            'user_id' => $user->id,
            'price' => 120,
            'status' => 'available',
        ]);

        $this->actingAs($user)
            ->delete(route('units.destroy', $unit))
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('units', ['id' => $unit->id]);
    }

    public function test_product_can_store_and_update_full_inventory_catalog_fields(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Informatique']);
        $subFamily = SubFamily::create(['name' => 'Laptops', 'family_id' => $family->id]);
        $brand = Brand::create(['name' => 'Lenovo', 'is_active' => true]);
        $unit = Unit::create([
            'name' => 'Pièce',
            'symbol' => 'pcs',
            'allows_decimal' => false,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('products.store'), [
            'name' => 'ThinkPad T14',
            'family_id' => $family->id,
            'sub_family_id' => $subFamily->id,
            'product_type' => ProductType::Serialized->value,
            'brand_id' => $brand->id,
            'unit_id' => $unit->id,
            'sku' => 'LEN-T14-BLK',
            'model' => 'T14 Gen 4',
            'color' => 'Noir',
            'purchase_cost' => '155000.00',
            'selling_price' => '195000.00',
            'price' => '195000.00',
            'description' => 'Garantie 12 mois',
            'status' => 'available',
            'is_active' => true,
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'LEN-T14-BLK')->firstOrFail();
        $this->assertSame(ProductType::Serialized, $product->product_type);
        $this->assertSame($brand->id, $product->brand_id);
        $this->assertSame($unit->id, $product->unit_id);
        $this->assertSame('155000.00', $product->purchase_cost);
        $this->assertSame('195000.00', $product->selling_price);

        // Duplicate SKU must fail validation
        $this->actingAs($user)->post(route('products.store'), [
            'name' => 'Duplicate SKU Product',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'sku' => 'LEN-T14-BLK',
            'price' => '1000',
            'status' => 'available',
        ])->assertSessionHasErrors('sku');

        // Invalid product_type must fail validation
        $this->actingAs($user)->put(route('products.update', $product), [
            'name' => 'ThinkPad T14',
            'family_id' => $family->id,
            'product_type' => 'invalid_type',
            'price' => '195000',
            'status' => 'available',
        ])->assertSessionHasErrors('product_type');
    }

    public function test_marketplace_order_workflow_remains_preserved_with_inventory_fields(): void
    {
        $seller = $this->createUser();
        $buyer = $this->createUser();
        $family = Family::create(['name' => 'Smartphones']);
        $brand = Brand::create(['name' => 'Apple', 'is_active' => true]);

        $product = Product::create([
            'name' => 'iPhone 14',
            'family_id' => $family->id,
            'brand_id' => $brand->id,
            'product_type' => ProductType::Serialized->value,
            'sku' => 'APL-IP14-128',
            'purchase_cost' => '110000.00',
            'selling_price' => '135000.00',
            'user_id' => $seller->id,
            'price' => '135000.00',
            'status' => 'available',
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->post(route('orders.store', $product))
            ->assertRedirect(route('orders.index'));

        $product->refresh();
        $this->assertSame('sold', $product->status);
        $this->assertSame('APL-IP14-128', $product->sku);
        $this->assertSame('110000.00', $product->purchase_cost);
    }
}
