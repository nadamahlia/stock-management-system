<?php

namespace Tests\Feature\DataTable;

use App\Models\Family;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ProductsExportBulkTest extends TestCase
{
    use RefreshDatabase;

    private Family $family;

    protected function setUp(): void
    {
        parent::setUp();

        $this->family = Family::create(['name' => 'Catalogue']);
    }

    private function makeUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    private function makeProduct(User $owner, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Article',
            'family_id' => $this->family->id,
            'selling_price' => 1500,
            'price' => 1500,
            'status' => 'available',
            'is_active' => true,
            'user_id' => $owner->id,
        ], $overrides));
    }

    /**
     * @return list<list<mixed>>
     */
    private function readExcelRows(string $binaryPath): array
    {
        $spreadsheet = IOFactory::load($binaryPath);

        return $spreadsheet->getActiveSheet()->toArray();
    }

    public function test_export_requires_dedicated_gate_admin_only(): void
    {
        $user = $this->makeUser('user');
        $admin = $this->makeUser('admin');
        $this->makeProduct($user, ['name' => 'Clavier']);

        $this->actingAs($user)
            ->get(route('products.export'))
            ->assertForbidden();

        $response = $this->actingAs($admin)
            ->get(route('products.export'));

        $response->assertOk();
        $this->assertSame('excel', $response->headers->get('X-Export-Mode'));
    }

    public function test_export_respects_filters_sort_visible_columns_and_selection(): void
    {
        $admin = $this->makeUser('admin');

        $p1 = $this->makeProduct($admin, ['name' => 'Zebra USB', 'sku' => 'Z-1', 'selling_price' => 900]);
        $p2 = $this->makeProduct($admin, ['name' => 'Alpha USB', 'sku' => 'A-1', 'selling_price' => 2500]);
        $this->makeProduct($admin, ['name' => 'Écran HDMI', 'sku' => 'H-1', 'selling_price' => 45000]);

        // Filtered by "USB", sorted by name asc, exporting only name + sku + effective_price.
        $response = $this->actingAs($admin)->get(route('products.export', [
            'filters' => [
                ['column' => 'name', 'operator' => 'contains', 'value' => 'USB'],
            ],
            'sort' => 'name',
            'direction' => 'asc',
            'columns' => ['name', 'sku', 'effective_price'],
        ]));

        $response->assertOk();
        $rows = $this->readExcelRows($response->baseResponse->getFile()->getPathname());

        $this->assertSame(['Produit', 'SKU', 'Prix de vente (DZD)'], $rows[0]);
        $this->assertCount(3, $rows); // 1 header + 2 matching rows
        $this->assertSame('Alpha USB', $rows[1][0]);
        $this->assertSame('A-1', $rows[1][1]);
        $this->assertEquals(2500, $rows[1][2]);
        $this->assertSame('Zebra USB', $rows[2][0]);

        // Restrict export to selected IDs only ($p1).
        $selectedResponse = $this->actingAs($admin)->get(route('products.export', [
            'columns' => ['name', 'sku'],
            'ids' => [$p1->id],
        ]));

        $selectedRows = $this->readExcelRows($selectedResponse->baseResponse->getFile()->getPathname());
        $this->assertCount(2, $selectedRows);
        $this->assertSame('Zebra USB', $selectedRows[1][0]);

        // Non-whitelisted export column is rejected with 422.
        $this->actingAs($admin)
            ->get(route('products.export', ['columns' => ['name', 'secret_column']]))
            ->assertStatus(422);
    }

    public function test_export_switches_to_streamed_mode_above_configurable_threshold(): void
    {
        config(['datatable.export_stream_threshold' => 2, 'datatable.chunk_size' => 2]);

        $admin = $this->makeUser('admin');
        $this->makeProduct($admin, ['name' => 'P1', 'sku' => 'S1']);
        $this->makeProduct($admin, ['name' => 'P2', 'sku' => 'S2']);
        $this->makeProduct($admin, ['name' => 'P3', 'sku' => 'S3']);

        $response = $this->actingAs($admin)->get(route('products.export', [
            'columns' => ['name', 'sku'],
            'sort' => 'name',
            'direction' => 'asc',
        ]));

        $response->assertOk();
        $this->assertSame('streamed', $response->headers->get('X-Export-Mode'));

        $csvContent = $response->streamedContent();
        $this->assertStringContainsString('Produit;SKU', $csvContent);
        $this->assertStringContainsString('P1;S1', $csvContent);
        $this->assertStringContainsString('P3;S3', $csvContent);
    }

    public function test_bulk_actions_by_ids_enforce_row_permissions_and_protect_marketplace_orders(): void
    {
        $owner = $this->makeUser('user');
        $other = $this->makeUser('user');
        $buyer = $this->makeUser('user');

        $ownClean = $this->makeProduct($owner, ['name' => 'Mon Produit Libre', 'sku' => 'OWN-1']);
        $ownWithOrder = $this->makeProduct($owner, ['name' => 'Mon Produit Commandé', 'sku' => 'OWN-ORD', 'status' => 'sold']);
        $otherProduct = $this->makeProduct($other, ['name' => 'Produit Autrui', 'sku' => 'OTH-1']);

        Order::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $owner->id,
            'product_id' => $ownWithOrder->id,
            'product_name' => $ownWithOrder->name,
            'price' => 1500,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($owner)->postJson(route('products.bulk'), [
            'action' => 'delete',
            'ids' => [$ownClean->id, $ownWithOrder->id, $otherProduct->id],
        ]);

        $response->assertOk()
            ->assertJson([
                'action' => 'delete',
                'total' => 3,
                'succeeded' => 1,
                'refused' => 2,
            ]);

        $this->assertDatabaseMissing('products', ['id' => $ownClean->id]);
        $this->assertDatabaseHas('products', ['id' => $ownWithOrder->id]);
        $this->assertDatabaseHas('products', ['id' => $otherProduct->id]);
        $this->assertDatabaseHas('orders', ['product_id' => $ownWithOrder->id]);
    }

    public function test_bulk_actions_on_all_filtered_results_recalculates_query_server_side(): void
    {
        $owner = $this->makeUser('user');
        $other = $this->makeUser('user');

        $p1 = $this->makeProduct($owner, ['name' => 'Câble A', 'sku' => 'CA-1', 'is_active' => true]);
        $p2 = $this->makeProduct($owner, ['name' => 'Câble B', 'sku' => 'CA-2', 'is_active' => true]);
        $p3 = $this->makeProduct($other, ['name' => 'Câble Autre', 'sku' => 'CA-3', 'is_active' => true]);
        $unmatched = $this->makeProduct($owner, ['name' => 'Souris Sans Fil', 'sku' => 'SO-1', 'is_active' => true]);

        $response = $this->actingAs($owner)->postJson(route('products.bulk'), [
            'action' => 'deactivate',
            'all' => true,
            'filters' => [
                ['column' => 'name', 'operator' => 'starts_with', 'value' => 'Câble'],
            ],
        ]);

        $response->assertOk()
            ->assertJson([
                'action' => 'deactivate',
                'total' => 3,
                'succeeded' => 2,
                'refused' => 1,
            ]);

        $this->assertFalse($p1->fresh()->is_active);
        $this->assertFalse($p2->fresh()->is_active);
        $this->assertTrue($p3->fresh()->is_active);
        $this->assertTrue($unmatched->fresh()->is_active);

        // Unknown bulk action is rejected with 422.
        $this->actingAs($owner)
            ->postJson(route('products.bulk'), [
                'action' => 'drop_database',
                'ids' => [$p1->id],
            ])
            ->assertStatus(422);
    }
}
