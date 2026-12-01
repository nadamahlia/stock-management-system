<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Product;
use App\Models\SubFamily;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductFamilySubFamilyTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    public function test_product_create_page_receives_families_and_sub_families(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Smartphones']);
        $subFamily = SubFamily::create([
            'name' => 'Android',
            'family_id' => $family->id,
        ]);

        $response = $this->actingAs($user)->get(route('products.create'));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Products/Create')
            ->has('families', 1)
            ->where('families.0.id', $family->id)
            ->has('subFamilies', 1)
            ->where('subFamilies.0.id', $subFamily->id)
            ->where('subFamilies.0.family_id', $family->id)
        );
    }

    public function test_product_can_be_stored_with_matching_family_and_sub_family(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Informatique']);
        $subFamily = SubFamily::create([
            'name' => 'Laptops',
            'family_id' => $family->id,
        ]);

        $response = $this->actingAs($user)->post(route('products.store'), [
            'name' => 'ThinkPad X1',
            'family_id' => $family->id,
            'sub_family_id' => $subFamily->id,
            'price' => '185000.00',
            'description' => 'Professionnel',
            'image_link' => '/images/thinkpad.png',
            'status' => 'available',
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'name' => 'ThinkPad X1',
            'family_id' => $family->id,
            'sub_family_id' => $subFamily->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_product_can_be_stored_without_sub_family(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Accessories']);

        $response = $this->actingAs($user)->post(route('products.store'), [
            'name' => 'USB-C Cable',
            'family_id' => $family->id,
            'sub_family_id' => '',
            'price' => '1200',
            'status' => 'available',
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'name' => 'USB-C Cable',
            'family_id' => $family->id,
            'sub_family_id' => null,
        ]);
    }

    public function test_product_store_rejects_sub_family_from_another_family(): void
    {
        $user = $this->createUser();
        $familyA = Family::create(['name' => 'Smartphones']);
        $familyB = Family::create(['name' => 'Laptops']);
        $subFamilyOfB = SubFamily::create([
            'name' => 'Ultrabooks',
            'family_id' => $familyB->id,
        ]);

        $response = $this->actingAs($user)->post(route('products.store'), [
            'name' => 'Phone X',
            'family_id' => $familyA->id,
            'sub_family_id' => $subFamilyOfB->id,
            'price' => '95000',
            'status' => 'available',
        ]);

        $response->assertSessionHasErrors('sub_family_id');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_edit_page_receives_product_families_and_sub_families(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Informatique']);
        $subFamily = SubFamily::create([
            'name' => 'Claviers',
            'family_id' => $family->id,
        ]);
        $product = Product::create([
            'name' => 'Clavier mécanique',
            'family_id' => $family->id,
            'sub_family_id' => $subFamily->id,
            'user_id' => $user->id,
            'price' => 14500,
            'description' => 'AZERTY',
            'status' => 'available',
        ]);

        $response = $this->actingAs($user)->get(route('products.edit', $product));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Products/Edit')
            ->where('product.id', $product->id)
            ->where('product.family_id', $family->id)
            ->where('product.sub_family_id', $subFamily->id)
            ->has('families', 1)
            ->has('subFamilies', 1)
        );
    }

    public function test_product_update_accepts_matching_sub_family_and_rejects_mismatched_sub_family(): void
    {
        $user = $this->createUser();
        $familyA = Family::create(['name' => 'Informatique']);
        $familyB = Family::create(['name' => 'Téléphones']);
        $subFamilyA = SubFamily::create(['name' => 'Souris', 'family_id' => $familyA->id]);
        $subFamilyB = SubFamily::create(['name' => 'iPhone', 'family_id' => $familyB->id]);

        $product = Product::create([
            'name' => 'Souris sans fil',
            'family_id' => $familyA->id,
            'sub_family_id' => $subFamilyA->id,
            'user_id' => $user->id,
            'price' => 4500,
            'status' => 'available',
        ]);

        $invalidResponse = $this->actingAs($user)->put(route('products.update', $product), [
            'name' => 'Souris sans fil',
            'family_id' => $familyA->id,
            'sub_family_id' => $subFamilyB->id,
            'price' => '4500',
            'status' => 'available',
        ]);

        $invalidResponse->assertSessionHasErrors('sub_family_id');

        $validResponse = $this->actingAs($user)->put(route('products.update', $product), [
            'name' => 'iPhone 15',
            'family_id' => $familyB->id,
            'sub_family_id' => $subFamilyB->id,
            'price' => '210000',
            'description' => 'Neuf',
            'status' => 'available',
        ]);

        $validResponse->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'iPhone 15',
            'family_id' => $familyB->id,
            'sub_family_id' => $subFamilyB->id,
        ]);
    }

    public function test_product_update_can_clear_sub_family_when_changing_family(): void
    {
        $user = $this->createUser();
        $familyA = Family::create(['name' => 'Informatique']);
        $familyB = Family::create(['name' => 'Maison']);
        $subFamilyA = SubFamily::create(['name' => 'Écrans', 'family_id' => $familyA->id]);

        $product = Product::create([
            'name' => 'Moniteur 27"',
            'family_id' => $familyA->id,
            'sub_family_id' => $subFamilyA->id,
            'user_id' => $user->id,
            'price' => 38000,
            'status' => 'available',
        ]);

        $response = $this->actingAs($user)->put(route('products.update', $product), [
            'name' => 'Lampe de bureau',
            'family_id' => $familyB->id,
            'sub_family_id' => '',
            'price' => '4200',
            'status' => 'available',
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'family_id' => $familyB->id,
            'sub_family_id' => null,
        ]);
    }

    public function test_product_store_validates_cleanly_when_family_id_is_missing_or_non_numeric(): void
    {
        $user = $this->createUser();
        $family = Family::create(['name' => 'Smartphones']);
        $subFamily = SubFamily::create(['name' => 'Android', 'family_id' => $family->id]);

        $response = $this->actingAs($user)->post(route('products.store'), [
            'name' => 'Test Phone',
            'family_id' => '',
            'sub_family_id' => $subFamily->id,
            'price' => '50000',
            'status' => 'available',
        ]);

        $response->assertSessionHasErrors(['family_id', 'sub_family_id']);
    }

    public function test_product_ownership_permissions_are_preserved_on_edit_and_update(): void
    {
        $owner = $this->createUser('user');
        $otherUser = $this->createUser('user');
        $admin = $this->createUser('admin');
        $family = Family::create(['name' => 'Books']);

        $product = Product::create([
            'name' => 'Clean Code',
            'family_id' => $family->id,
            'user_id' => $owner->id,
            'price' => 3500,
            'status' => 'available',
        ]);

        $this->actingAs($otherUser)
            ->get(route('products.edit', $product))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->put(route('products.update', $product), [
                'name' => 'Hacked',
                'family_id' => $family->id,
                'price' => '100',
                'status' => 'available',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('products.edit', $product))
            ->assertStatus(200);
    }
}
