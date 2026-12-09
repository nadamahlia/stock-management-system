<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductBarcodeTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_ean13_validation_uniqueness_primary_and_lookup(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Smartphones']);
        $product = Product::create([
            'name' => 'Galaxy A55',
            'family_id' => $family->id,
            'status' => 'available',
            'user_id' => $user->id,
        ]);

        // Invalid EAN-13 check digit (3666154001230 -> check digit should be 7? Let's test 4006381333932 vs valid 4006381333931)
        $this->actingAs($user)
            ->post(route('products.barcodes.store', $product), [
                'code' => '4006381333932',
                'type' => 'ean13',
            ])
            ->assertSessionHasErrors('code');

        // Valid EAN-13
        $this->actingAs($user)
            ->post(route('products.barcodes.store', $product), [
                'code' => '4006381333931',
                'type' => 'ean13',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('product_barcodes', [
            'product_id' => $product->id,
            'code' => '4006381333931',
            'type' => 'ean13',
            'is_primary' => true,
        ]);

        // Duplicate barcode rejected
        $this->actingAs($user)
            ->post(route('products.barcodes.store', $product), [
                'code' => '4006381333931',
                'type' => 'ean13',
            ])
            ->assertSessionHasErrors('code');

        // Generate internal barcode (non-GS1 INT- prefix)
        $this->actingAs($user)
            ->post(route('products.barcodes.generate', $product))
            ->assertRedirect();

        $internal = $product->barcodes()->where('type', 'internal')->firstOrFail();
        $this->assertStringStartsWith('INT-', $internal->code);
        $this->assertFalse($internal->is_primary);

        // Set internal as primary
        $this->actingAs($user)
            ->patch(route('products.barcodes.primary', [$product, $internal]))
            ->assertRedirect();

        $this->assertTrue($internal->fresh()->is_primary);

        // Lookup by barcode
        $this->actingAs($user)
            ->getJson(route('barcodes.lookup', ['code' => $internal->code]))
            ->assertOk()
            ->assertJsonPath('product.id', $product->id);
    }
}
