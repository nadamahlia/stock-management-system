<?php

namespace Tests\Feature\DataTable;

use App\Models\Brand;
use App\Models\Family;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProductsDataTableTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Family $family;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->user->forceFill(['role' => 'user'])->save();
        $this->family = Family::create(['name' => 'Électronique']);
    }

    private function product(array $attributes = []): Product
    {
        $createdAt = $attributes['created_at'] ?? null;
        unset($attributes['created_at']);

        $product = Product::create(array_merge([
            'name' => 'Produit',
            'family_id' => $this->family->id,
            'status' => 'available',
            'is_active' => true,
            'user_id' => $this->user->id,
        ], $attributes));

        if ($createdAt !== null) {
            $product->forceFill(['created_at' => Carbon::parse($createdAt)])->saveQuietly();
        }

        return $product;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function table(array $params = []): TestResponse
    {
        return $this->actingAs($this->user)->get(route('products.index', $params));
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function props(array $params = []): array
    {
        $response = $this->table($params);
        $response->assertOk();

        return $response->viewData('page')['props'];
    }

    /**
     * @param  list<array{0: string, 1: string, 2?: string|int|float|null}>  $filters
     * @return list<string>
     */
    private function namesFor(array $filters, array $extra = []): array
    {
        $payload = array_map(fn (array $f) => [
            'column' => $f[0],
            'operator' => $f[1],
            'value' => $f[2] ?? null,
        ], $filters);

        $props = $this->props(array_merge(['filters' => $payload, 'sort' => 'name', 'direction' => 'asc'], $extra));

        return array_column($props['products']['data'], 'name');
    }

    public function test_text_operators(): void
    {
        $this->product(['name' => 'Alpha', 'model' => 'SM-A15']);
        $this->product(['name' => 'Bravo', 'model' => 'IPHONE-15']);
        $this->product(['name' => 'Charlie', 'model' => null]);

        $this->assertSame(['Alpha', 'Bravo'], $this->namesFor([['model', 'contains', '15']]));
        $this->assertSame(['Alpha'], $this->namesFor([['model', 'contains', 'sm-']]));
        $this->assertSame(['Bravo', 'Charlie'], $this->namesFor([['model', 'not_contains', 'SM']]));
        $this->assertSame(['Bravo'], $this->namesFor([['model', 'starts_with', 'iph']]));
        $this->assertSame(['Alpha'], $this->namesFor([['model', 'ends_with', 'a15']]));
        $this->assertSame(['Charlie'], $this->namesFor([['model', 'is_null']]));
        $this->assertSame(['Alpha', 'Bravo'], $this->namesFor([['model', 'not_null']]));

        // Multi-word contains matches every word regardless of position.
        $this->product(['name' => 'MacBook Air Professionnel']);
        $this->assertSame(['MacBook Air Professionnel'], $this->namesFor([['name', 'contains', 'MacBook Professionnel']]));
    }

    public function test_numeric_operators(): void
    {
        $this->product(['name' => 'A', 'purchase_cost' => 100]);
        $this->product(['name' => 'B', 'purchase_cost' => 200]);
        $this->product(['name' => 'C', 'purchase_cost' => 300]);
        $this->product(['name' => 'D', 'purchase_cost' => null]);

        $this->assertSame(['B'], $this->namesFor([['purchase_cost', 'eq', '200']]));
        $this->assertSame(['A', 'C'], $this->namesFor([['purchase_cost', 'neq', '200']]));
        $this->assertSame(['C'], $this->namesFor([['purchase_cost', 'gt', '200']]));
        $this->assertSame(['A'], $this->namesFor([['purchase_cost', 'lt', '200']]));
        $this->assertSame(['B', 'C'], $this->namesFor([['purchase_cost', 'gte', '200']]));
        $this->assertSame(['A', 'B'], $this->namesFor([['purchase_cost', 'lte', '200']]));
        $this->assertSame(['D'], $this->namesFor([['purchase_cost', 'is_null']]));
        $this->assertSame(['A', 'B', 'C'], $this->namesFor([['purchase_cost', 'not_null']]));

        // Expression column (COALESCE(selling_price, price)).
        $this->assertSame(['A', 'B', 'C', 'D'], $this->namesFor([['effective_price', 'is_null']]));
    }

    public function test_boolean_and_date_operators(): void
    {
        $this->product(['name' => 'Ancien', 'is_active' => false, 'created_at' => '2026-01-10 10:00:00']);
        $this->product(['name' => 'Milieu', 'is_active' => true, 'created_at' => '2026-06-15 08:30:00']);
        $this->product(['name' => 'Récent', 'is_active' => true, 'created_at' => '2026-11-20 23:00:00']);

        $this->assertSame(['Milieu', 'Récent'], $this->namesFor([['is_active', 'eq', '1']]));
        $this->assertSame(['Ancien'], $this->namesFor([['is_active', 'eq', 'false']]));
        $this->assertSame([], $this->namesFor([['is_active', 'is_null']]));
        $this->assertSame(['Ancien', 'Milieu', 'Récent'], $this->namesFor([['is_active', 'not_null']]));

        $this->assertSame(['Milieu'], $this->namesFor([['created_at', 'eq', '2026-06-15']]));
        $this->assertSame(['Ancien', 'Récent'], $this->namesFor([['created_at', 'neq', '2026-06-15']]));
        $this->assertSame(['Récent'], $this->namesFor([['created_at', 'gt', '2026-06-15']]));
        $this->assertSame(['Ancien'], $this->namesFor([['created_at', 'lt', '2026-06-15']]));
        $this->assertSame(['Milieu', 'Récent'], $this->namesFor([['created_at', 'gte', '2026-06-15']]));
        $this->assertSame(['Ancien', 'Milieu'], $this->namesFor([['created_at', 'lte', '2026-06-15']]));
    }

    public function test_relation_columns_are_filtered_through_where_has(): void
    {
        $samsung = Brand::create(['name' => 'Samsung', 'is_active' => true]);

        $this->product(['name' => 'Galaxy', 'brand_id' => $samsung->id]);
        $this->product(['name' => 'Sans marque', 'brand_id' => null]);

        $this->assertSame(['Galaxy'], $this->namesFor([['brand', 'contains', 'sams']]));
        $this->assertSame(['Sans marque'], $this->namesFor([['brand', 'is_null']]));
        $this->assertSame(['Sans marque'], $this->namesFor([['brand', 'not_contains', 'sams']]));
        $this->assertSame(['Galaxy', 'Sans marque'], $this->namesFor([['family', 'starts_with', 'élec']]));
    }

    public function test_like_wildcards_typed_by_user_are_escaped(): void
    {
        $this->product(['name' => 'Remise 100% garantie']);
        $this->product(['name' => 'Remise 1000 DZD']);
        $this->product(['name' => 'code_promo']);
        $this->product(['name' => 'codeXpromo']);

        $this->assertSame(['Remise 100% garantie'], $this->namesFor([['name', 'contains', '100%']]));
        $this->assertSame(['code_promo'], $this->namesFor([['name', 'contains', 'code_']]));
        $this->assertSame([], $this->namesFor([['name', 'contains', '%']], ['name' => '']) === [] ? [] : array_diff($this->namesFor([['name', 'contains', '%']]), ['Remise 100% garantie']));
    }

    public function test_filters_are_combined_with_and_across_and_within_columns(): void
    {
        $this->product(['name' => 'Câble USB', 'purchase_cost' => 150]);
        $this->product(['name' => 'Câble HDMI', 'purchase_cost' => 450]);
        $this->product(['name' => 'Chargeur USB', 'purchase_cost' => 180]);
        $this->product(['name' => 'Câble USB-C', 'purchase_cost' => 90]);

        // Across columns.
        $this->assertSame(['Câble USB'], $this->namesFor([
            ['name', 'contains', 'usb'],
            ['name', 'starts_with', 'câble'],
            ['purchase_cost', 'gte', '100'],
        ]));

        // Several filters on the same column.
        $this->assertSame(['Chargeur USB', 'Câble USB'], $this->namesFor([
            ['purchase_cost', 'gte', '100'],
            ['purchase_cost', 'lte', '200'],
        ], ['sort' => 'purchase_cost', 'direction' => 'desc']));

        // Dynamic filters combined with a static filter.
        $this->assertSame([], $this->namesFor([['name', 'contains', 'usb']], ['is_active' => '0']));
    }

    public function test_legacy_operator_names_and_json_payload_are_still_accepted(): void
    {
        $this->product(['name' => 'A', 'purchase_cost' => 100]);
        $this->product(['name' => 'B', 'purchase_cost' => 200]);

        $props = $this->props([
            'filters' => json_encode([['column' => 'purchase_cost', 'operator' => 'equals', 'value' => 200]]),
        ]);

        $this->assertSame(['B'], array_column($props['products']['data'], 'name'));
        $this->assertSame('eq', $props['table']['state']['filters'][0]['operator']);
    }

    public function test_non_whitelisted_values_are_rejected_with_422(): void
    {
        $this->product();

        $invalid = [
            'unknown column' => ['filters' => [['column' => 'password', 'operator' => 'contains', 'value' => 'x']]],
            'sql injection column' => ['filters' => [['column' => 'name; drop table products', 'operator' => 'contains', 'value' => 'x']]],
            'unknown operator' => ['filters' => [['column' => 'name', 'operator' => 'regex', 'value' => 'x']]],
            'contains on numeric' => ['filters' => [['column' => 'purchase_cost', 'operator' => 'contains', 'value' => '1']]],
            'gt on text' => ['filters' => [['column' => 'name', 'operator' => 'gt', 'value' => 'a']]],
            'non numeric value' => ['filters' => [['column' => 'purchase_cost', 'operator' => 'gt', 'value' => '1 or 1=1']]],
            'invalid date' => ['filters' => [['column' => 'created_at', 'operator' => 'eq', 'value' => '2026-13-45']]],
            'invalid boolean' => ['filters' => [['column' => 'is_active', 'operator' => 'eq', 'value' => 'peut-être']]],
            'malformed filters' => ['filters' => 'not-json'],
            'unknown sort' => ['sort' => 'password'],
            'relation sort' => ['sort' => 'family'],
            'invalid direction' => ['sort' => 'name', 'direction' => 'sideways'],
            'per_page not allowed' => ['per_page' => 30],
            'per_page too large' => ['per_page' => 1000],
            'page zero' => ['page' => 0],
            'page not integer' => ['page' => 'abc'],
        ];

        foreach ($invalid as $label => $params) {
            $this->table($params)->assertStatus(422);

            $this->actingAs($this->user)
                ->getJson(route('products.index', $params))
                ->assertStatus(422)
                ->assertJsonStructure(['message', 'errors']);
        }
    }

    public function test_per_page_defaults_to_25_and_accepts_allowed_values(): void
    {
        foreach (range(1, 30) as $i) {
            $this->product(['name' => sprintf('Produit %02d', $i)]);
        }

        $props = $this->props();
        $this->assertCount(25, $props['products']['data']);
        $this->assertSame(25, $props['products']['per_page']);
        $this->assertSame(30, $props['products']['total']);
        $this->assertSame(2, $props['products']['last_page']);

        $props = $this->props(['per_page' => 10, 'page' => 3]);
        $this->assertCount(10, $props['products']['data']);
        $this->assertSame(3, $props['products']['current_page']);
        $this->assertSame(10, $props['table']['state']['per_page']);
    }

    public function test_page_beyond_last_page_is_clamped_to_last_page(): void
    {
        foreach (range(1, 12) as $i) {
            $this->product(['name' => "P{$i}"]);
        }

        $props = $this->props(['per_page' => 10, 'page' => 99]);

        $this->assertSame(2, $props['products']['current_page']);
        $this->assertCount(2, $props['products']['data']);
        $this->assertSame(2, $props['table']['state']['page']);
    }

    public function test_generic_column_sort_in_both_directions(): void
    {
        $this->product(['name' => 'Moyen', 'selling_price' => 2000]);
        $this->product(['name' => 'Cher', 'selling_price' => 9000]);
        $this->product(['name' => 'Bon marché', 'selling_price' => 500]);
        $this->product(['name' => 'Sans prix']);

        $asc = array_column($this->props(['sort' => 'effective_price', 'direction' => 'asc'])['products']['data'], 'name');
        $desc = array_column($this->props(['sort' => 'effective_price', 'direction' => 'desc'])['products']['data'], 'name');

        $this->assertSame(['Bon marché', 'Moyen', 'Cher', 'Sans prix'], $asc);
        $this->assertSame(['Cher', 'Moyen', 'Bon marché', 'Sans prix'], $desc);
    }

    public function test_page_and_global_aggregates_are_computed_in_sql_and_consistent_across_pages(): void
    {
        // 15 products priced 100, 200, ..., 1500 DZD (selling_price) and purchase cost = half.
        foreach (range(1, 15) as $i) {
            $this->product([
                'name' => sprintf('Article %02d', $i),
                'selling_price' => $i * 100,
                'purchase_cost' => $i * 50,
            ]);
        }

        $params = ['sort' => 'name', 'direction' => 'asc', 'per_page' => 10];

        $page1 = $this->props([...$params, 'page' => 1])['aggregates'];
        $page2 = $this->props([...$params, 'page' => 2])['aggregates'];

        // Global totals are identical whatever the page.
        $this->assertSame($page1['global'], $page2['global']);
        $this->assertSame('12000.00', $page1['global']['effective_price']['sum']);
        $this->assertSame('800.00', $page1['global']['effective_price']['avg']);
        $this->assertSame('100.00', $page1['global']['effective_price']['min']);
        $this->assertSame('1500.00', $page1['global']['effective_price']['max']);
        $this->assertSame('6000.00', $page1['global']['purchase_cost']['sum']);

        // Page totals: rows 1..10 then 11..15.
        $this->assertSame('5500.00', $page1['page']['effective_price']['sum']);
        $this->assertSame('6500.00', $page2['page']['effective_price']['sum']);
        $this->assertSame('1100.00', $page2['page']['effective_price']['min']);

        // Page totals add up to the global total.
        $this->assertEqualsWithDelta(
            (float) $page1['global']['effective_price']['sum'],
            (float) $page1['page']['effective_price']['sum'] + (float) $page2['page']['effective_price']['sum'],
            0.001,
        );

        // Global totals follow the filters (whole filtered set, not just the page).
        $filtered = $this->props([...$params, 'filters' => [
            ['column' => 'effective_price', 'operator' => 'gt', 'value' => '1000'],
        ]])['aggregates'];

        $this->assertSame('6500.00', $filtered['global']['effective_price']['sum']);
        $this->assertSame('6500.00', $filtered['page']['effective_price']['sum']);
    }

    public function test_table_meta_exposes_whitelisted_columns_and_state(): void
    {
        $props = $this->props(['per_page' => 50, 'sort' => 'price_desc']);

        $this->assertSame('products', $props['table']['name']);
        $this->assertSame([10, 25, 50, 100], $props['table']['perPageOptions']);
        $this->assertSame('effective_price', $props['table']['state']['sort']);
        $this->assertSame('desc', $props['table']['state']['direction']);

        $columns = collect($props['table']['columns'])->keyBy('key');
        $this->assertSame(['contains', 'not_contains', 'starts_with', 'ends_with', 'is_null', 'not_null'], $columns['name']['operators']);
        $this->assertSame(['eq', 'neq', 'gt', 'lt', 'gte', 'lte', 'is_null', 'not_null'], $columns['effective_price']['operators']);
        $this->assertSame(['sum', 'avg', 'min', 'max'], $columns['effective_price']['aggregates']);
        $this->assertFalse($columns['family']['sortable']);
        $this->assertTrue($columns->has('unit'));
    }

    public function test_selection_aggregates_compute_sql_totals_strictly_for_selected_rows(): void
    {
        $p1 = $this->product(['name' => 'P1', 'purchase_cost' => 1000, 'selling_price' => 1500]);
        $p2 = $this->product(['name' => 'P2', 'purchase_cost' => 2000, 'selling_price' => 3000]);
        $p3 = $this->product(['name' => 'P3', 'purchase_cost' => 5000, 'selling_price' => 8000]);

        $response = $this->actingAs($this->user)->getJson(route('products.aggregates', [
            'ids' => [$p1->id, $p3->id],
        ]));

        $response->assertOk();
        $selected = $response->json('selected');

        $this->assertSame(2, $selected['name']['count']);
        $this->assertSame('6000.00', $selected['purchase_cost']['sum']);
        $this->assertSame('9500.00', $selected['effective_price']['sum']);
    }
}
