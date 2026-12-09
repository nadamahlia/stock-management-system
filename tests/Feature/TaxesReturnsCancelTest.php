<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Customer;
use App\Models\Family;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockBalance;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaxesReturnsCancelTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_tva_calculation_and_cancellation_restores_stock(): void
    {
        $user = $this->createUser();
        $warehouse = Warehouse::create(['name' => 'Alger', 'code' => 'ALG', 'is_default' => true]);
        $supplier = Supplier::create(['name' => 'Fournisseur A']);
        $customer = Customer::create(['name' => 'Client A']);
        $family = Family::create(['name' => 'Informatique']);

        $product = Product::create([
            'name' => 'Clavier Mécanique',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'purchase_cost' => 5000,
            'selling_price' => 8000,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        // Purchase 10 with 19% TVA -> 50,000 HT + 9,500 TVA = 59,500 TTC
        $this->actingAs($user)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'purchase_date' => now()->toDateString(),
            'lines' => [
                ['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => 5000, 'tax_rate' => 19],
            ],
        ])->assertRedirect();

        $purchase = Purchase::firstOrFail();
        $this->assertEquals(9500.0, (float) $purchase->tax_amount);
        $this->assertEquals(59500.0, (float) $purchase->total_amount);

        $this->actingAs($user)->post(route('purchases.validate', $purchase))->assertRedirect();

        // Sell 4 with 19% TVA -> 32,000 HT + 6,080 TVA = 38,080 TTC
        $this->actingAs($user)->post(route('sales.store'), [
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'sale_date' => now()->toDateString(),
            'lines' => [
                ['product_id' => $product->id, 'quantity' => 4, 'unit_price' => 8000, 'tax_rate' => 19],
            ],
        ])->assertRedirect();

        $sale = Sale::firstOrFail();
        $this->assertEquals(6080.0, (float) $sale->tax_amount);
        $this->assertEquals(38080.0, (float) $sale->total_amount);

        $this->actingAs($user)->post(route('sales.validate', $sale))->assertRedirect();

        $balance = StockBalance::where('warehouse_id', $warehouse->id)->where('product_id', $product->id)->firstOrFail();
        $this->assertEquals(6.0, (float) $balance->quantity);

        // Cancel validated sale -> stock restored to 10
        $this->actingAs($user)->post(route('sales.cancel', $sale))->assertRedirect();
        $this->assertEquals('cancelled', $sale->fresh()->status);
        $this->assertEquals(10.0, (float) $balance->fresh()->quantity);

        // Cancel validated purchase -> stock reduced back to 0
        $this->actingAs($user)->post(route('purchases.cancel', $purchase))->assertRedirect();
        $this->assertEquals('cancelled', $purchase->fresh()->status);
        $this->assertEquals(0.0, (float) $balance->fresh()->quantity);
    }

    public function test_customer_and_supplier_returns_update_stock(): void
    {
        $user = $this->createUser();
        $warehouse = Warehouse::create(['name' => 'Alger', 'code' => 'ALG', 'is_default' => true]);
        $family = Family::create(['name' => 'Accessoires']);
        $product = Product::create([
            'name' => 'Souris Sans Fil',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        // Initial stock = 10
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'entry',
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 10,
        ]);

        // Customer return +2 -> stock = 12
        $this->actingAs($user)->post(route('returns.store'), [
            'type' => 'customer_return',
            'warehouse_id' => $warehouse->id,
            'return_date' => now()->toDateString(),
            'reason' => 'Échange',
            'lines' => [
                ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 2500],
            ],
        ])->assertRedirect(route('returns.index'));

        $balance = StockBalance::where('warehouse_id', $warehouse->id)->where('product_id', $product->id)->firstOrFail();
        $this->assertEquals(12.0, (float) $balance->quantity);

        // Supplier return -5 -> stock = 7
        $this->actingAs($user)->post(route('returns.store'), [
            'type' => 'supplier_return',
            'warehouse_id' => $warehouse->id,
            'return_date' => now()->toDateString(),
            'reason' => 'Défectueux',
            'lines' => [
                ['product_id' => $product->id, 'quantity' => 5, 'unit_price' => 1500],
            ],
        ])->assertRedirect(route('returns.index'));

        $this->assertEquals(7.0, (float) $balance->fresh()->quantity);
        $this->assertDatabaseCount('returns', 2);
    }
}
