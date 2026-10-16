<?php

namespace Tests\Feature\Http\Controllers\Client;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * API gợi ý của ô tìm kiếm toàn màn hình (GĐ3). · [TV2]
 */
class SearchControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_keyword_shorter_than_two_characters_returns_nothing(): void
    {
        Product::factory()->create(['name' => 'Đầm lụa hai dây']);

        $response = $this->getJson(route('api.search.suggest', ['q' => 'đ']));

        $response->assertOk()->assertExactJson([
            'items' => [],
            'total' => 0,
            'all_url' => route('products.index'),
        ]);
    }

    public function test_returns_matching_products_with_formatted_prices(): void
    {
        $dresses = Category::factory()->create(['name' => 'Váy/Đầm']);
        $product = Product::factory()->for($dresses)->create(['name' => 'Đầm lụa hai dây', 'price' => 690000, 'sale_price' => 549000]);
        Product::factory()->inactive()->create(['name' => 'Đầm lụa đã ngừng bán']);

        $response = $this->getJson(route('api.search.suggest', ['q' => 'lụa']));

        $response->assertOk()->assertJson([
            'items' => [[
                'name' => 'Đầm lụa hai dây',
                'category' => 'Váy/Đầm',
                'url' => route('products.show', $product),
                'price' => '549.000₫',
                'original_price' => '690.000₫',
            ]],
            'total' => 1,
            'all_url' => route('products.index', ['q' => 'lụa']),
        ]);
    }
}
