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

class CommercialFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_purchase_draft_does_not_change_stock_until_validated_and_tracks_supplier_debt(): void
    {
        $user = $this->createUser();
        $warehouse = Warehouse::create(['name' => 'Alger', 'code' => 'ALG', 'is_default' => true]);
        $supplier = Supplier::create(['name' => 'Fournisseur Test', 'is_active' => true]);
        $family = Family::create(['name' => 'Informatique']);

        $product = Product::create([
            'name' => 'SSD 1TB',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'purchase_cost' => 12000,
            'selling_price' => 16000,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        // Create draft purchase (5 x 12,000 + 2,000 transport = 62,000 DA)
        $this->actingAs($user)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'purchase_date' => now()->toDateString(),
            'discount_amount' => 0,
            'additional_costs' => 2000,
            'lines' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 5,
                    'unit_cost' => 12000,
                    'discount_amount' => 0,
                ],
            ],
        ])->assertRedirect();

        $purchase = Purchase::firstOrFail();
        $this->assertEquals('draft', $purchase->status);
        $this->assertEquals(62000.0, (float) $purchase->total_amount);

        // Draft must NOT change physical stock
        $this->assertDatabaseMissing('stock_balances', [
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
        ]);

        // Validate purchase -> stock becomes 5
        $this->actingAs($user)->post(route('purchases.validate', $purchase))->assertRedirect();
        $this->assertEquals('validated', $purchase->fresh()->status);

        $balance = StockBalance::where('warehouse_id', $warehouse->id)
            ->where('product_id', $product->id)
            ->firstOrFail();
        $this->assertEquals(5.0, (float) $balance->quantity);

        // Record partial payment (40,000 DA)
        $this->actingAs($user)->post(route('purchases.payments.store', $purchase), [
            'amount' => 40000,
            'payment_date' => now()->toDateString(),
            'method' => 'bank_transfer',
        ])->assertRedirect();

        $this->assertEquals(40000.0, (float) $purchase->fresh()->paid_amount);
    }

    public function test_sale_validation_deducts_physical_stock_skips_services_and_tracks_customer_debt(): void
    {
        $user = $this->createUser();
        $warehouse = Warehouse::create(['name' => 'Alger', 'code' => 'ALG', 'is_default' => true]);
        $customer = Customer::create(['name' => 'Client Entreprise', 'is_active' => true]);
        $family = Family::create(['name' => 'Matériel & Services']);

        $cable = Product::create([
            'name' => 'Câble Réseau',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'purchase_cost' => 500,
            'selling_price' => 1000,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        $install = Product::create([
            'name' => 'Installation Réseau',
            'family_id' => $family->id,
            'product_type' => ProductType::Service->value,
            'purchase_cost' => 2000,
            'selling_price' => 5000,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        // Seed initial stock for cable (10 units)
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'entry',
            'warehouse_id' => $warehouse->id,
            'product_id' => $cable->id,
            'quantity' => 10,
        ])->assertRedirect(route('stock.index'));

        // Create draft sale: 4 cables (4,000) + 1 installation service (5,000) = 9,000 DA
        $this->actingAs($user)->post(route('sales.store'), [
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'sale_date' => now()->toDateString(),
            'discount_amount' => 0,
            'lines' => [
                [
                    'product_id' => $cable->id,
                    'quantity' => 4,
                    'unit_price' => 1000,
                    'discount_amount' => 0,
                ],
                [
                    'product_id' => $install->id,
                    'quantity' => 1,
                    'unit_price' => 5000,
                    'discount_amount' => 0,
                ],
            ],
        ])->assertRedirect();

        $sale = Sale::firstOrFail();
        $this->assertEquals('draft', $sale->status);
        $this->assertEquals(9000.0, (float) $sale->total_amount);

        // Draft must NOT deduct stock
        $balance = StockBalance::where('warehouse_id', $warehouse->id)->where('product_id', $cable->id)->firstOrFail();
        $this->assertEquals(10.0, (float) $balance->quantity);

        // Validate sale -> cable stock becomes 6; service has no stock balance row
        $this->actingAs($user)->post(route('sales.validate', $sale))->assertRedirect();
        $this->assertEquals('validated', $sale->fresh()->status);
        $this->assertEquals(6.0, (float) $balance->fresh()->quantity);
        $this->assertDatabaseMissing('stock_balances', ['product_id' => $install->id]);

        // Customer payment (5,000 DA)
        $this->actingAs($user)->post(route('sales.payments.store', $sale), [
            'amount' => 5000,
            'payment_date' => now()->toDateString(),
            'method' => 'cash',
        ])->assertRedirect();

        $this->assertEquals(5000.0, (float) $sale->fresh()->paid_amount);
        $this->assertDatabaseCount('orders', 0); // Marketplace workflow untouched
    }
}
