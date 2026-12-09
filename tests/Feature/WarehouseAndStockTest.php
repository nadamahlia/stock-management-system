<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Family;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseAndStockTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_warehouse_crud_and_delete_protection(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->post(route('warehouses.store'), [
                'name' => 'Dépôt Alger',
                'code' => 'alg-01',
                'address' => 'Rouiba',
                'is_default' => true,
            ])
            ->assertRedirect(route('warehouses.index'));

        $warehouse = Warehouse::where('code', 'ALG-01')->firstOrFail();
        $this->assertTrue($warehouse->is_default);

        // Create a movement so delete is blocked
        $family = Family::create(['name' => 'Matériel']);
        $product = Product::create([
            'name' => 'Câble HDMI',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('stock.store'), [
                'operation' => 'entry',
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'quantity' => 5,
            ])
            ->assertRedirect(route('stock.index'));

        $this->actingAs($user)
            ->delete(route('warehouses.destroy', $warehouse))
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('warehouses', ['id' => $warehouse->id]);
    }

    public function test_stock_entry_exit_negative_prevention_adjustment_transfer_and_service_guard(): void
    {
        $user = $this->createUser();
        $main = Warehouse::create(['name' => 'Principal', 'code' => 'WH-1', 'is_default' => true]);
        $branch = Warehouse::create(['name' => 'Oran', 'code' => 'WH-2']);

        $family = Family::create(['name' => 'Informatique']);
        $laptop = Product::create([
            'name' => 'Laptop Pro',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        $service = Product::create([
            'name' => 'Installation OS',
            'family_id' => $family->id,
            'product_type' => ProductType::Service->value,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        // Service product cannot have physical stock entry
        $this->actingAs($user)
            ->post(route('stock.store'), [
                'operation' => 'entry',
                'warehouse_id' => $main->id,
                'product_id' => $service->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('product_id');

        // Entry +10
        $this->actingAs($user)
            ->post(route('stock.store'), [
                'operation' => 'entry',
                'warehouse_id' => $main->id,
                'product_id' => $laptop->id,
                'quantity' => 10,
                'unit_cost' => 95000,
                'reference' => 'BL-001',
            ])
            ->assertRedirect(route('stock.index'));

        // Exit 15 blocked (negative stock prevention)
        $this->actingAs($user)
            ->post(route('stock.store'), [
                'operation' => 'exit',
                'warehouse_id' => $main->id,
                'product_id' => $laptop->id,
                'quantity' => 15,
            ])
            ->assertSessionHasErrors('quantity');

        // Exit 3 allowed
        $this->actingAs($user)
            ->post(route('stock.store'), [
                'operation' => 'exit',
                'warehouse_id' => $main->id,
                'product_id' => $laptop->id,
                'quantity' => 3,
            ])
            ->assertRedirect(route('stock.index'));

        // Transfer 4 from main to branch
        $this->actingAs($user)
            ->post(route('stock.store'), [
                'operation' => 'transfer',
                'warehouse_id' => $main->id,
                'target_warehouse_id' => $branch->id,
                'product_id' => $laptop->id,
                'quantity' => 4,
                'reference' => 'TR-001',
            ])
            ->assertRedirect(route('stock.index'));

        $mainBalance = StockBalance::where('warehouse_id', $main->id)->where('product_id', $laptop->id)->firstOrFail();
        $branchBalance = StockBalance::where('warehouse_id', $branch->id)->where('product_id', $laptop->id)->firstOrFail();

        $this->assertEquals(3.0, (float) $mainBalance->quantity);
        $this->assertEquals(4.0, (float) $branchBalance->quantity);

        // Adjustment on main to 5
        $this->actingAs($user)
            ->post(route('stock.store'), [
                'operation' => 'adjustment',
                'warehouse_id' => $main->id,
                'product_id' => $laptop->id,
                'quantity' => 5,
                'reason' => 'Inventaire physique',
            ])
            ->assertRedirect(route('stock.index'));

        $this->assertEquals(5.0, (float) $mainBalance->fresh()->quantity);
        $this->assertDatabaseCount('stock_movements', 5); // entry + exit + transfer_out + transfer_in + adjustment
    }
}
