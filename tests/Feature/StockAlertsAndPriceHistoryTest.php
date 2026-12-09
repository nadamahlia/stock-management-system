<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Family;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StockAlertsAndPriceHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_price_history_is_recorded_on_product_create_and_price_update(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Électronique']);
        $supplier = Supplier::create(['name' => 'Grossiste DZ', 'city' => 'Alger']);

        $this->actingAs($user)->post(route('products.store'), [
            'name' => 'Écran 24"',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'supplier_id' => $supplier->id,
            'purchase_cost' => 18000,
            'selling_price' => 24000,
            'min_stock' => 5,
            'price' => 24000,
            'status' => 'available',
            'is_active' => true,
        ])->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Écran 24"')->firstOrFail();
        $this->assertEquals($supplier->id, $product->supplier_id);
        $this->assertEquals(5.0, (float) $product->min_stock);
        $this->assertDatabaseCount('price_histories', 1);

        // Update selling price -> records second PriceHistory entry
        $this->actingAs($user)->put(route('products.update', $product), [
            'name' => 'Écran 24"',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'supplier_id' => $supplier->id,
            'purchase_cost' => 18000,
            'selling_price' => 26500,
            'min_stock' => 5,
            'price' => 26500,
            'status' => 'available',
            'is_active' => true,
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseCount('price_histories', 2);
        $latest = PriceHistory::orderByDesc('id')->firstOrFail();
        $this->assertEquals(24000.0, (float) $latest->old_selling_price);
        $this->assertEquals(26500.0, (float) $latest->new_selling_price);
    }

    public function test_stock_level_filters_and_dashboard_alert_counts(): void
    {
        $user = $this->createUser();
        $warehouse = Warehouse::create(['name' => 'Alger', 'code' => 'ALG', 'is_default' => true]);
        $family = Family::create(['name' => 'Consommables']);

        $outOfStock = Product::create([
            'name' => 'Toner Vide',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'min_stock' => 5,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        $lowStock = Product::create([
            'name' => 'Papier A4',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'min_stock' => 10,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        // Put 4 units of Papier A4 (<= min_stock 10 -> low_stock)
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'entry',
            'warehouse_id' => $warehouse->id,
            'product_id' => $lowStock->id,
            'quantity' => 4,
        ])->assertRedirect(route('stock.index'));

        $this->actingAs($user)
            ->get(route('products.index', ['stock_level' => 'out_of_stock']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.id', $outOfStock->id)
            );

        $this->actingAs($user)
            ->get(route('products.index', ['stock_level' => 'low_stock']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.id', $lowStock->id)
            );

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpis.out_of_stock_count', 1)
                ->where('kpis.low_stock_count', 1)
                ->where('kpis.total_products', 2)
            );
    }
}
