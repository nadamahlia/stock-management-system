<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Customer;
use App\Models\Family;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_dashboard_period_filtering_and_breakdowns(): void
    {
        $user = $this->createUser();
        $warehouse = Warehouse::create(['name' => 'Alger', 'code' => 'ALG', 'is_default' => true]);
        $customer = Customer::create(['name' => 'Client Fidèle', 'is_active' => true]);
        $family = Family::create(['name' => 'Réseau']);

        $router = Product::create([
            'name' => 'Routeur 4G',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'purchase_cost' => 5000,
            'selling_price' => 8000,
            'status' => 'available',
            'is_active' => true,
            'user_id' => $user->id,
        ]);

        Product::create([
            'name' => 'Câble Inactif Ventes',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'is_active' => true,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        // Old sale (last month)
        $oldSale = Sale::create([
            'reference' => 'VTE-OLD-1',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'user_id' => $user->id,
            'status' => 'validated',
            'sale_date' => now()->subDays(45)->toDateString(),
            'subtotal' => 8000,
            'total_amount' => 8000,
        ]);
        $oldSale->lines()->create([
            'product_id' => $router->id,
            'quantity' => 1,
            'unit_price' => 8000,
            'unit_cost' => 5000,
            'line_total' => 8000,
        ]);

        // Today sale
        $todaySale = Sale::create([
            'reference' => 'VTE-TODAY-1',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'user_id' => $user->id,
            'status' => 'validated',
            'sale_date' => now()->toDateString(),
            'subtotal' => 16000,
            'total_amount' => 16000,
        ]);
        $todaySale->lines()->create([
            'product_id' => $router->id,
            'quantity' => 2,
            'unit_price' => 8000,
            'unit_cost' => 5000,
            'line_total' => 16000,
        ]);

        // Filter period=today -> only 16,000 revenue
        $this->actingAs($user)
            ->get(route('dashboard', ['period' => 'today']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('kpis.revenue', 16000)
                ->where('kpis.gross_profit', 6000)
                ->has('salesByCategory', 1)
                ->has('salesByCustomer', 1)
                ->has('mostProfitableProducts', 1)
                ->has('leastSellingProducts', 2)
                ->has('chartSeries', 1)
            );
    }
}
