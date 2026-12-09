<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Customer;
use App\Models\Family;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CostAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_dashboard_distinguishes_actual_expenses_from_estimated_losses_and_computes_kpis(): void
    {
        $user = $this->createUser();
        $warehouse = Warehouse::create(['name' => 'Alger', 'code' => 'ALG', 'is_default' => true]);
        $supplier = Supplier::create(['name' => 'Fournisseur A', 'is_active' => true]);
        $customer = Customer::create(['name' => 'Client A', 'is_active' => true]);
        $family = Family::create(['name' => 'Électronique']);

        $product = Product::create([
            'name' => 'Routeur Wi-Fi',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'purchase_cost' => 4000,
            'selling_price' => 6000,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        // Purchase 10 units at 4,000 = 40,000 DA (pay 10,000 -> supplier debt 30,000)
        $this->actingAs($user)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'purchase_date' => now()->toDateString(),
            'lines' => [
                ['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => 4000],
            ],
        ]);
        $purchase = Purchase::firstOrFail();
        $this->actingAs($user)->post(route('purchases.validate', $purchase));
        $this->actingAs($user)->post(route('purchases.payments.store', $purchase), [
            'amount' => 10000,
            'payment_date' => now()->toDateString(),
            'method' => 'cash',
        ]);

        // Sell 5 units at 6,000 = 30,000 DA (COGS = 20,000, Gross Profit = 10,000, pay 15,000 -> customer debt 15,000)
        $this->actingAs($user)->post(route('sales.store'), [
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'sale_date' => now()->toDateString(),
            'lines' => [
                ['product_id' => $product->id, 'quantity' => 5, 'unit_price' => 6000],
            ],
        ]);
        $sale = Sale::firstOrFail();
        $this->actingAs($user)->post(route('sales.validate', $sale));
        $this->actingAs($user)->post(route('sales.payments.store', $sale), [
            'amount' => 15000,
            'payment_date' => now()->toDateString(),
            'method' => 'cash',
        ]);

        // Actual expense: 2,500 DA (reduces Net Operating Result: 10,000 - 2,500 = 7,500)
        $this->actingAs($user)->post(route('costs.store'), [
            'title' => 'Loyer entrepôt',
            'category' => 'operating',
            'nature' => 'actual_expense',
            'amount' => 2500,
            'incurred_date' => now()->toDateString(),
        ])->assertRedirect(route('costs.index'));

        // Estimated loss: 8,000 DA (must NOT reduce Net Operating Result)
        $this->actingAs($user)->post(route('costs.store'), [
            'title' => 'Commande perdue rupture stock',
            'category' => 'lost_orders',
            'nature' => 'estimated_loss',
            'amount' => 8000,
            'incurred_date' => now()->toDateString(),
        ])->assertRedirect(route('costs.index'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('kpis.stock_value', 20000) // 5 remaining x 4,000
                ->where('kpis.revenue', 30000)
                ->where('kpis.cogs', 20000)
                ->where('kpis.gross_profit', 10000)
                ->where('kpis.actual_expenses', 2500)
                ->where('kpis.net_operating_result', 7500)
                ->where('kpis.estimated_losses', 8000)
                ->where('kpis.customer_debts', 15000)
                ->where('kpis.supplier_debts', 30000)
                ->has('bestSellingProducts', 1)
            );
    }
}
