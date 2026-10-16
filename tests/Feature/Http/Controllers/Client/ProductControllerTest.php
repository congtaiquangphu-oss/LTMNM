<?php

namespace Tests\Feature\Http\Controllers\Client;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Danh sách, danh mục, tìm kiếm, chi tiết sản phẩm, API lọc và xem nhanh (GĐ3). · [TV2]
 */
class ProductControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_listing_shows_only_active_products(): void
    {
        Product::factory()->create(['name' => 'Đầm voan đang bán']);
        Product::factory()->inactive()->create(['name' => 'Đầm voan đã ẩn']);

        $response = $this->get(route('products.index'));

        $response->assertOk()
            ->assertSee('Đầm voan đang bán')
            ->assertDontSee('Đầm voan đã ẩn');
    }

    public function test_listing_shows_twelve_products_per_page_and_keeps_filters_in_page_links(): void
    {
        foreach (range(1, 13) as $number) {
            Product::factory()->create(['name' => sprintf('Mẫu thử số %02d', $number), 'price' => $number * 100000]);
        }

        $response = $this->get(route('products.index', ['sort' => 'price_asc', 'page' => 2]));

        $response->assertOk()
            ->assertSee('Mẫu thử số 13')
            ->assertDontSee('Mẫu thử số 12')
            ->assertSee('?sort=price_asc&amp;page=1', false);
    }

    public function test_category_page_includes_products_of_child_categories(): void
    {
        $tops = Category::factory()->create(['name' => 'Áo', 'slug' => 'ao']);
        $shirts = Category::factory()->childOf($tops)->create(['name' => 'Áo sơ mi']);
        $skirts = Category::factory()->create(['name' => 'Chân váy']);
        Product::factory()->for($shirts)->create(['name' => 'Áo sơ mi lụa cổ nơ']);
        Product::factory()->for($skirts)->create(['name' => 'Chân váy tennis kẻ caro']);

        $response = $this->get(route('categories.show', $tops));

        $response->assertOk()
            ->assertSee('Áo sơ mi lụa cổ nơ')
            ->assertDontSee('Chân váy tennis kẻ caro');
    }

    public function test_category_query_parameter_redirects_to_category_url(): void
    {
        Category::factory()->create(['name' => 'Áo', 'slug' => 'ao']);

        $response = $this->get('/san-pham?category=ao&sort=price_asc&page=3');

        $response->assertRedirect(route('categories.show', 'ao').'?sort=price_asc');
    }

    public function test_unknown_filter_values_are_ignored_instead_of_failing(): void
    {
        Product::factory()->create(['name' => 'Áo kiểu tay phồng']);

        $response = $this->get('/san-pham?sort=abc&price=re-nhat&sizes[]=XXL&sale=hay');

        $response->assertOk()->assertSee('Áo kiểu tay phồng');
    }

    public function test_search_lists_products_whose_name_contains_keyword(): void
    {
        Product::factory()->create(['name' => 'Đầm lụa hai dây']);
        Product::factory()->create(['name' => 'Quần jeans ống rộng']);

        $response = $this->get(route('products.index', ['q' => 'lụa']));

        $response->assertOk()
            ->assertSee('Kết quả cho “lụa”')
            ->assertSee('Đầm lụa hai dây')
            ->assertDontSee('Quần jeans ống rộng');
    }

    public function test_filter_api_returns_rendered_cards_total_and_title(): void
    {
        Product::factory()->create(['name' => 'Đầm lụa hai dây']);
        Product::factory()->create(['name' => 'Quần jeans ống rộng']);

        $response = $this->getJson(route('api.products.filter', ['q' => 'lụa']));

        $response->assertOk()->assertJson(['total' => 1, 'title' => 'Kết quả cho “lụa”']);
        $this->assertStringContainsString('Đầm lụa hai dây', $response->json('html'));
        $this->assertStringNotContainsString('Quần jeans ống rộng', $response->json('html'));
    }

    public function test_product_page_shows_average_of_visible_reviews_only(): void
    {
        $product = Product::factory()->create();
        Review::factory()->for($product)->create(['rating' => 5]);
        Review::factory()->for($product)->create(['rating' => 4]);
        Review::factory()->for($product)->hidden()->create(['rating' => 1]);

        $response = $this->get(route('products.show', $product));

        $response->assertOk()->assertSee('4,5 · 2 đánh giá');
    }

    public function test_hidden_product_returns_404_on_detail_and_quick_view(): void
    {
        $product = Product::factory()->inactive()->create();

        $this->get(route('products.show', $product))->assertNotFound();
        $this->getJson(route('api.products.quick-view', $product))->assertNotFound();
    }

    public function test_product_page_lists_products_viewed_before(): void
    {
        $viewedFirst = Product::factory()->create(['name' => 'Áo len cardigan ngọc trai']);
        $viewedNow = Product::factory()->create();
        $this->get(route('products.show', $viewedFirst));

        $response = $this->get(route('products.show', $viewedNow));

        $response->assertOk()->assertSeeInOrder(['Bạn đã xem', 'Áo len cardigan ngọc trai'], false);
        $this->assertSame([$viewedNow->id, $viewedFirst->id], session('recently_viewed'));
    }

    public function test_quick_view_returns_product_html(): void
    {
        $product = Product::factory()->create(['name' => 'Set vest blazer và chân váy']);

        $response = $this->getJson(route('api.products.quick-view', $product));

        $response->assertOk();
        $this->assertStringContainsString('Set vest blazer và chân váy', $response->json('html'));
    }
}
