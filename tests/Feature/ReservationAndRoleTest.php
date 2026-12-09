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

class ReservationAndRoleTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_stock_reservation_blocks_overselling_and_release_restores_availability(): void
    {
        $user = $this->createUser();
        $warehouse = Warehouse::create(['name' => 'Alger', 'code' => 'ALG', 'is_default' => true]);
        $family = Family::create(['name' => 'Matériel']);
        $product = Product::create([
            'name' => 'Imprimante',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        // Entry 10
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'entry',
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 10,
        ])->assertRedirect(route('stock.index'));

        // Reserve 6
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'reserve',
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 6,
            'reference' => 'CMD-RES-1',
        ])->assertRedirect(route('stock.index'));

        $balance = StockBalance::where('warehouse_id', $warehouse->id)->where('product_id', $product->id)->firstOrFail();
        $this->assertEquals(10.0, (float) $balance->quantity);
        $this->assertEquals(6.0, (float) $balance->reserved_quantity);

        // Exiting 5 must fail (only 4 available)
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'exit',
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ])->assertSessionHasErrors('quantity');

        // Release 3 -> 7 available
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'release',
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ])->assertRedirect(route('stock.index'));

        $this->assertEquals(3.0, (float) $balance->fresh()->reserved_quantity);

        // Exiting 5 now succeeds
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'exit',
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ])->assertRedirect(route('stock.index'));

        $this->assertEquals(5.0, (float) $balance->fresh()->quantity);
    }

    public function test_non_manager_role_cannot_mutate_stock_warehouses_or_costs(): void
    {
        $viewer = $this->createUser('viewer');

        $this->actingAs($viewer)->get(route('stock.index'))->assertOk();
        $this->actingAs($viewer)->get(route('dashboard'))->assertOk();

        $this->actingAs($viewer)->post(route('warehouses.store'), [
            'name' => 'Unauthorized',
            'code' => 'UNAUTH',
        ])->assertForbidden();

        $this->actingAs($viewer)->post(route('stock.store'), [
            'operation' => 'entry',
        ])->assertForbidden();

        $this->actingAs($viewer)->post(route('costs.store'), [
            'title' => 'Unauthorized',
        ])->assertForbidden();
    }
}
