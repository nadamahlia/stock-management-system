<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Family;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductVariantTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    private function createProduct(User $user, Family $family, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'name' => 'iPhone 15',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'sku' => 'IP15-BASE',
            'color' => 'Noir',
            'purchase_cost' => 120000,
            'selling_price' => 145000,
            'price' => 150000,
            'status' => 'available',
            'is_active' => true,
            'user_id' => $user->id,
        ], $overrides));
    }

    public function test_creating_non_service_product_automatically_creates_default_variant_with_inherited_sku(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Smartphones']);

        $product = $this->createProduct($user, $family, [
            'sku' => 'PROD-001',
            'color' => 'Noir Titane',
        ]);

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'name' => 'Standard',
            'sku' => 'PROD-001',
            'color' => 'Noir Titane',
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->assertSame(1, $product->variants()->count());
        $this->assertNotNull($product->defaultVariant);
        $this->assertSame('120000.00', $product->defaultVariant->effectivePurchaseCost());
        $this->assertSame('145000.00', $product->defaultVariant->effectiveSellingPrice());
    }

    public function test_updating_product_sku_and_default_variant_sku_stay_synchronized(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Smartphones']);
        $product = $this->createProduct($user, $family, ['sku' => 'SYNC-001']);

        // Update SKU via product controller -> default variant SKU updates too.
        $this->actingAs($user)
            ->put(route('products.update', $product), [
                'name' => $product->name,
                'family_id' => $family->id,
                'product_type' => ProductType::Simple->value,
                'sku' => 'SYNC-002',
                'price' => 150000,
                'status' => 'available',
                'is_active' => true,
            ])
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $defaultVariant = $product->defaultVariant()->firstOrFail();

        $this->assertSame('SYNC-002', $product->sku);
        $this->assertSame('SYNC-002', $defaultVariant->sku);

        // Update SKU via default variant endpoint -> product SKU updates too.
        $this->actingAs($user)
            ->put(route('products.variants.update', [$product, $defaultVariant]), [
                'name' => 'Standard',
                'sku' => 'SYNC-003',
                'is_active' => true,
            ])
            ->assertRedirect(route('products.edit', $product));

        $product->refresh();
        $defaultVariant->refresh();

        $this->assertSame('SYNC-003', $defaultVariant->sku);
        $this->assertSame('SYNC-003', $product->sku);
    }

    public function test_service_product_has_no_default_variant_and_rejects_adding_variants(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Prestations']);

        $service = $this->createProduct($user, $family, [
            'name' => 'Installation réseau',
            'product_type' => ProductType::Service->value,
            'sku' => 'SRV-001',
        ]);

        $this->assertSame(0, $service->variants()->count());

        $this->actingAs($user)
            ->post(route('products.variants.store', $service), [
                'name' => 'Option Express',
                'sku' => 'SRV-001-EXP',
            ])
            ->assertRedirect(route('products.edit', $service))
            ->assertSessionHasErrors('variant');

        $this->assertSame(0, $service->variants()->count());
    }

    public function test_variant_crud_soft_delete_and_default_variant_deletion_protection(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Smartphones']);
        $product = $this->createProduct($user, $family);
        $defaultVariant = $product->defaultVariant()->firstOrFail();

        // Create additional variant
        $this->actingAs($user)
            ->post(route('products.variants.store', $product), [
                'name' => '256 Go / Bleu',
                'sku' => 'IP15-256-BLU',
                'color' => 'Bleu',
                'size' => '256 Go',
                'purchase_cost' => 135000,
                'selling_price' => 165000,
                'is_active' => true,
            ])
            ->assertRedirect(route('products.edit', $product));

        $variant = ProductVariant::where('sku', 'IP15-256-BLU')->firstOrFail();
        $this->assertFalse($variant->is_default);
        $this->assertSame('135000.00', $variant->effectivePurchaseCost());
        $this->assertSame('165000.00', $variant->effectiveSellingPrice());

        // Update and deactivate variant
        $this->actingAs($user)
            ->put(route('products.variants.update', [$product, $variant]), [
                'name' => '256 Go / Bleu Titane',
                'sku' => 'IP15-256-BLUT',
                'color' => 'Bleu Titane',
                'size' => '256 Go',
                'is_active' => false,
            ])
            ->assertRedirect(route('products.edit', $product));

        $variant->refresh();
        $this->assertSame('256 Go / Bleu Titane', $variant->name);
        $this->assertFalse($variant->is_active);

        // Soft delete non-default variant
        $this->actingAs($user)
            ->delete(route('products.variants.destroy', [$product, $variant]))
            ->assertRedirect(route('products.edit', $product));

        $this->assertSoftDeleted('product_variants', ['id' => $variant->id]);

        // Default variant cannot be deleted
        $this->actingAs($user)
            ->delete(route('products.variants.destroy', [$product, $defaultVariant]))
            ->assertRedirect(route('products.edit', $product))
            ->assertSessionHasErrors('variant');

        $this->assertDatabaseHas('product_variants', [
            'id' => $defaultVariant->id,
            'deleted_at' => null,
        ]);
    }

    public function test_cross_table_sku_uniqueness_between_products_and_variants(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Accessoires']);

        $productA = $this->createProduct($user, $family, [
            'name' => 'Produit A',
            'sku' => 'SKU-PROD-A',
        ]);

        $productB = $this->createProduct($user, $family, [
            'name' => 'Produit B',
            'sku' => 'SKU-PROD-B',
        ]);

        // Cannot create a variant using another product's SKU
        $this->actingAs($user)
            ->post(route('products.variants.store', $productA), [
                'name' => 'Conflit B',
                'sku' => 'SKU-PROD-B',
            ])
            ->assertSessionHasErrors('sku');

        // Cannot create a variant using its own parent product's SKU
        $this->actingAs($user)
            ->post(route('products.variants.store', $productA), [
                'name' => 'Conflit A',
                'sku' => 'SKU-PROD-A',
            ])
            ->assertSessionHasErrors('sku');

        // Create a valid variant on Product A
        $this->actingAs($user)
            ->post(route('products.variants.store', $productA), [
                'name' => 'Variante A1',
                'sku' => 'SKU-VAR-A1',
            ])
            ->assertSessionHasNoErrors();

        // Cannot update Product B to reuse Product A's variant SKU
        $this->actingAs($user)
            ->put(route('products.update', $productB), [
                'name' => $productB->name,
                'family_id' => $family->id,
                'product_type' => ProductType::Simple->value,
                'sku' => 'SKU-VAR-A1',
                'price' => 150000,
                'status' => 'available',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('sku');
    }

    public function test_global_product_search_finds_product_by_variant_sku(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Vêtements']);

        $target = $this->createProduct($user, $family, [
            'name' => 'T-Shirt Coton',
            'sku' => 'TSH-BASE',
        ]);

        $this->createProduct($user, $family, [
            'name' => 'Pantalon Jean',
            'sku' => 'PNT-BASE',
        ]);

        $target->variants()->create([
            'name' => 'Rouge / XL',
            'sku' => 'TSH-RED-XL-99',
            'color' => 'Rouge',
            'size' => 'XL',
            'is_active' => true,
            'is_default' => false,
        ]);

        $this->actingAs($user)
            ->get(route('products.index', ['name' => 'tsh-red-xl-99']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Index')
                ->has('products.data', 1)
                ->where('products.data.0.id', $target->id)
                ->where('products.data.0.variants_count', 2)
            );
    }

    public function test_variant_policy_authorizes_owner_and_admin_but_forbids_other_users(): void
    {
        $owner = $this->createUser('user');
        $otherUser = $this->createUser('user');
        $admin = $this->createUser('admin');
        $family = Family::create(['name' => 'Informatique']);

        $product = $this->createProduct($owner, $family, ['sku' => 'PC-001']);
        $variant = $product->variants()->create([
            'name' => '16 Go RAM',
            'sku' => 'PC-001-16G',
            'is_active' => true,
            'is_default' => false,
        ]);

        // Another standard user is forbidden on store, update, destroy
        $this->actingAs($otherUser)
            ->post(route('products.variants.store', $product), ['name' => '32 Go RAM'])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->put(route('products.variants.update', [$product, $variant]), ['name' => 'Hacked'])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->delete(route('products.variants.destroy', [$product, $variant]))
            ->assertForbidden();

        // Admin is allowed
        $this->actingAs($admin)
            ->post(route('products.variants.store', $product), [
                'name' => '32 Go RAM',
                'sku' => 'PC-001-32G',
            ])
            ->assertRedirect(route('products.edit', $product));

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'sku' => 'PC-001-32G',
        ]);
    }

    public function test_backfill_migration_creates_default_variants_for_existing_products_and_is_reversible(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Stock existant']);

        // Insert a legacy product directly in DB bypassing ProductObserver.
        $rawProductId = DB::table('products')->insertGetId([
            'name' => 'Ancien Produit',
            'family_id' => $family->id,
            'product_type' => ProductType::Simple->value,
            'sku' => 'LEGACY-001',
            'color' => 'Gris',
            'price' => 5000,
            'status' => 'available',
            'is_active' => true,
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertDatabaseMissing('product_variants', [
            'product_id' => $rawProductId,
        ]);

        $migration = require database_path('migrations/2026_12_01_124200_backfill_default_product_variants.php');
        $migration->up();

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $rawProductId,
            'name' => 'Standard',
            'sku' => 'LEGACY-001',
            'color' => 'Gris',
            'is_default' => true,
        ]);

        $migration->down();

        $this->assertDatabaseMissing('product_variants', [
            'product_id' => $rawProductId,
            'is_default' => true,
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $rawProductId,
            'sku' => 'LEGACY-001',
        ]);
    }
}
