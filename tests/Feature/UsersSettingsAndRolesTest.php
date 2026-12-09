<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Customer;
use App\Models\Family;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsersSettingsAndRolesTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_admin_can_manage_users_and_settings_and_seller_has_restricted_access(): void
    {
        $admin = $this->createUser('admin');
        $seller = $this->createUser('seller');
        $manager = $this->createUser('manager');

        // Seller cannot access /users, /settings, or mutate purchases/warehouses
        $this->actingAs($seller)->get(route('users.index'))->assertForbidden();
        $this->actingAs($seller)->get(route('settings.edit'))->assertForbidden();
        $this->actingAs($seller)->post(route('warehouses.store'), ['name' => 'W', 'code' => 'W1'])->assertForbidden();

        // Manager cannot access /users or /settings, but CAN create warehouses
        $this->actingAs($manager)->get(route('users.index'))->assertForbidden();
        $this->actingAs($manager)->post(route('warehouses.store'), [
            'name' => 'Entrepôt Manager',
            'code' => 'MGR-1',
        ])->assertRedirect(route('warehouses.index'));

        // Admin creates a new user
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Nouveau Vendeur',
            'email' => 'vendeur@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'role' => 'seller',
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'vendeur@example.com',
            'role' => 'seller',
        ]);

        // Seller CAN create a customer and a sale
        $this->actingAs($seller)->post(route('customers.store'), [
            'name' => 'Client Vendeur',
            'city' => 'Oran',
        ])->assertRedirect(route('customers.index'));

        $customer = Customer::where('name', 'Client Vendeur')->firstOrFail();
        $warehouse = Warehouse::where('code', 'MGR-1')->firstOrFail();
        $family = Family::create(['name' => 'Général']);
        $product = Product::create([
            'name' => 'Article Test',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'status' => 'available',
            'user_id' => $admin->id,
        ]);

        // Enable allow_negative_stock globally via settings as admin
        $this->actingAs($admin)->put(route('settings.update'), [
            'company_name' => 'StockDZ Pro',
            'currency' => 'DZD',
            'allow_negative_stock' => true,
            'default_tax_rate' => 19,
        ])->assertRedirect();

        // Seller creates & validates a sale even with 0 stock because allow_negative_stock=true
        $this->actingAs($seller)->post(route('sales.store'), [
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'sale_date' => now()->toDateString(),
            'lines' => [
                ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 1000],
            ],
        ])->assertRedirect();

        $sale = \App\Models\Sale::firstOrFail();
        $this->actingAs($seller)->post(route('sales.validate', $sale))->assertRedirect();

        $balance = StockBalance::where('warehouse_id', $warehouse->id)->where('product_id', $product->id)->firstOrFail();
        $this->assertEquals(-2.0, (float) $balance->quantity);
    }
}
