<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Family;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\ProductSerial;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LotFefoAndSerialTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_batch_fefo_allocation_consumes_earliest_expiring_lot_first(): void
    {
        $user = $this->createUser();
        $warehouse = Warehouse::create(['name' => 'Alger', 'code' => 'ALG', 'is_default' => true]);
        $family = Family::create(['name' => 'Consommables']);

        $product = Product::create([
            'name' => 'Batterie Li-Ion',
            'family_id' => $family->id,
            'product_type' => ProductType::Batch->value,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        // Lot B expires later (60 days)
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'entry',
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'lot_number' => 'LOT-LATE',
            'expiration_date' => now()->addDays(60)->toDateString(),
        ])->assertRedirect(route('stock.index'));

        // Lot A expires sooner (10 days -> expiring_soon)
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'entry',
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 4,
            'lot_number' => 'LOT-EARLY',
            'expiration_date' => now()->addDays(10)->toDateString(),
        ])->assertRedirect(route('stock.index'));

        // Expiring soon filter finds LOT-EARLY
        $this->actingAs($user)
            ->get(route('stock.lots', ['expiry' => 'expiring_soon']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Stock/Lots')
                ->has('lots.data', 1)
                ->where('lots.data.0.lot_number', 'LOT-EARLY')
            );

        // Exit 6 units -> must consume all 4 from LOT-EARLY and 2 from LOT-LATE
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'exit',
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 6,
        ])->assertRedirect(route('stock.index'));

        $early = ProductLot::where('lot_number', 'LOT-EARLY')->firstOrFail();
        $late = ProductLot::where('lot_number', 'LOT-LATE')->firstOrFail();

        $this->assertEquals(0.0, (float) $early->quantity);
        $this->assertEquals(8.0, (float) $late->quantity);
    }

    public function test_serialized_product_entry_transfer_and_exit(): void
    {
        $user = $this->createUser();
        $w1 = Warehouse::create(['name' => 'Alger', 'code' => 'ALG', 'is_default' => true]);
        $w2 = Warehouse::create(['name' => 'Oran', 'code' => 'ORN']);
        $family = Family::create(['name' => 'Smartphones']);

        $phone = Product::create([
            'name' => 'Pixel 9',
            'family_id' => $family->id,
            'product_type' => ProductType::Serialized->value,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        // Entry with S/N and IMEI
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'entry',
            'warehouse_id' => $w1->id,
            'product_id' => $phone->id,
            'quantity' => 1,
            'serial_number' => 'SN-PIX-001',
            'imei' => '356938035643809',
        ])->assertRedirect(route('stock.index'));

        $serial = ProductSerial::where('serial_number', 'SN-PIX-001')->firstOrFail();
        $this->assertEquals('in_stock', $serial->status);
        $this->assertEquals($w1->id, $serial->warehouse_id);

        // Duplicate serial rejected
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'entry',
            'warehouse_id' => $w1->id,
            'product_id' => $phone->id,
            'quantity' => 1,
            'serial_number' => 'SN-PIX-001',
        ])->assertSessionHasErrors('serial_number');

        // Transfer from Alger to Oran
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'transfer',
            'warehouse_id' => $w1->id,
            'target_warehouse_id' => $w2->id,
            'product_id' => $phone->id,
            'quantity' => 1,
            'product_serial_id' => $serial->id,
        ])->assertRedirect(route('stock.index'));

        $this->assertEquals($w2->id, $serial->fresh()->warehouse_id);

        // Exit from Oran -> status becomes sold
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'exit',
            'warehouse_id' => $w2->id,
            'product_id' => $phone->id,
            'quantity' => 1,
            'product_serial_id' => $serial->id,
        ])->assertRedirect(route('stock.index'));

        $this->assertEquals('sold', $serial->fresh()->status);

        // Selling again must fail
        $this->actingAs($user)->post(route('stock.store'), [
            'operation' => 'exit',
            'warehouse_id' => $w2->id,
            'product_id' => $phone->id,
            'quantity' => 1,
            'product_serial_id' => $serial->id,
        ])->assertSessionHasErrors('quantity');
    }
}
