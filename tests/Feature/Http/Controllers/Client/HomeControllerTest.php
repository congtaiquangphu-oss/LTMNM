<?php

namespace Tests\Feature\Http\Controllers\Client;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Trang chủ (GĐ3). · [TV2]
 */
class HomeControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Group('de-bai')]
    public function test_home_page_returns_200_and_lists_new_arrivals(): void
    {
        $product = Product::factory()->has(ProductVariant::factory(), 'variants')->create(['name' => 'Đầm lụa hai dây dáng suông']);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Đầm lụa hai dây dáng suông')
            ->assertSee(route('products.show', $product));
    }

    public function test_home_page_hides_products_turned_off_by_admin(): void
    {
        Product::factory()->inactive()->create(['name' => 'Áo măng tô đã ngừng bán']);

        $response = $this->get(route('home'));

        $response->assertOk()->assertDontSee('Áo măng tô đã ngừng bán');
    }

    public function test_flash_sale_block_is_hidden_when_nothing_is_on_sale(): void
    {
        Product::factory()->create(['name' => 'Quần suông giá gốc']);

        $response = $this->get(route('home'));

        $response->assertOk()->assertDontSee('id="flashSaleTitle"', false);
    }

    public function test_flash_sale_block_shows_product_on_sale(): void
    {
        Product::factory()->onSale(40)->create(['name' => 'Chân váy xếp ly đang giảm']);

        $response = $this->get(route('home'));

        $response->assertOk()->assertSeeInOrder(['id="flashSaleTitle"', 'Chân váy xếp ly đang giảm'], false);
    }
}
