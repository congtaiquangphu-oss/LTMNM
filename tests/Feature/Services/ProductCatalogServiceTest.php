<?php

namespace Tests\Feature\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ProductCatalogService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Truy vấn sản phẩm phía khách: lọc giá, lọc size + màu, bán chạy, flash sale, gợi ý tìm kiếm, đã xem gần đây (GĐ3). · [TV2]
 */
class ProductCatalogServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_price_filter_uses_the_price_customer_actually_pays(): void
    {
        Product::factory()->create(['name' => 'Đầm giá gốc 450k', 'price' => 450000]);
        Product::factory()->create(['name' => 'Đầm 600k giảm còn 450k', 'price' => 600000, 'sale_price' => 450000]);
        Product::factory()->create(['name' => 'Đầm giá gốc 700k', 'price' => 700000]);

        $names = app(ProductCatalogService::class)->paginate($this->filters(['price' => '300-500']))->pluck('name');

        $this->assertEqualsCanonicalizing(['Đầm giá gốc 450k', 'Đầm 600k giảm còn 450k'], $names->all());
    }

    public function test_size_and_colour_filter_needs_one_in_stock_variant_matching_both(): void
    {
        $match = Product::factory()->create(['name' => 'Có M hồng còn hàng']);
        ProductVariant::factory()->for($match)->create(['size' => 'M', 'color' => 'Hồng phấn', 'stock' => 5]);
        $split = Product::factory()->create(['name' => 'Có M đen và S hồng']);
        ProductVariant::factory()->for($split)->create(['size' => 'M', 'color' => 'Đen', 'stock' => 5]);
        ProductVariant::factory()->for($split)->create(['size' => 'S', 'color' => 'Hồng phấn', 'stock' => 5]);
        $soldOut = Product::factory()->create(['name' => 'Có M hồng nhưng hết hàng']);
        ProductVariant::factory()->for($soldOut)->outOfStock()->create(['size' => 'M', 'color' => 'Hồng phấn']);

        $names = app(ProductCatalogService::class)
            ->paginate($this->filters(['sizes' => ['M'], 'colors' => ['Hồng phấn']]))
            ->pluck('name');

        $this->assertSame(['Có M hồng còn hàng'], $names->all());
    }

    public function test_best_sellers_count_only_quantities_in_completed_orders(): void
    {
        $steady = $this->productSold('Áo len bán đều', completed: 3, cancelled: 0);
        $returned = $this->productSold('Áo kiểu bị hủy nhiều', completed: 1, cancelled: 5);

        $bestSellers = app(ProductCatalogService::class)->bestSellers();

        $this->assertSame([$steady->id, $returned->id], $bestSellers->modelKeys());
        $this->assertSame([3, 1], $bestSellers->pluck('sold_quantity')->map(fn ($quantity): int => (int) $quantity)->all());
    }

    public function test_flash_sale_lists_deepest_discount_first_and_skips_full_price(): void
    {
        Product::factory()->onSale(20)->create(['name' => 'Giảm 20%', 'price' => 500000]);
        Product::factory()->onSale(50)->create(['name' => 'Giảm 50%', 'price' => 500000]);
        Product::factory()->create(['name' => 'Giá gốc', 'price' => 500000]);

        $names = app(ProductCatalogService::class)->flashSale()->pluck('name');

        $this->assertSame(['Giảm 50%', 'Giảm 20%'], $names->all());
    }

    public function test_suggestions_put_names_starting_with_keyword_first(): void
    {
        Product::factory()->create(['name' => 'Đầm lụa hai dây']);
        $this->travel(1)->minutes();
        Product::factory()->create(['name' => 'Lụa satin cổ nơ']);
        Product::factory()->inactive()->create(['name' => 'Lụa đã ngừng bán']);

        $names = app(ProductCatalogService::class)->suggest('lụa')->pluck('name');

        $this->assertSame(['Lụa satin cổ nơ', 'Đầm lụa hai dây'], $names->all());
    }

    public function test_recently_viewed_keeps_viewing_order_and_skips_current_product(): void
    {
        [$first, $second, $current] = Product::factory()->count(3)->create();
        $catalog = app(ProductCatalogService::class);
        $catalog->rememberViewed($first);
        $catalog->rememberViewed($second);
        $catalog->rememberViewed($current);

        $recentlyViewed = $catalog->recentlyViewed($current);

        $this->assertSame([$second->id, $first->id], $recentlyViewed->modelKeys());
    }

    private function productSold(string $name, int $completed, int $cancelled): Product
    {
        $product = Product::factory()->create(['name' => $name]);
        $variant = ProductVariant::factory()->for($product)->create();

        OrderItem::factory()->for(Order::factory()->completed())->forVariant($variant, $completed)->create();

        if ($cancelled > 0) {
            OrderItem::factory()->for(Order::factory()->cancelled())->forVariant($variant, $cancelled)->create();
        }

        return $product;
    }

    /**
     * Bộ lọc rỗng đúng định dạng ProductFilterRequest::filters() trả về, ghi đè vài khóa khi cần.
     *
     * @param  array<string, mixed>  $overrides
     * @return array{q: string|null, category: string|null, price: string|null, sizes: list<string>, colors: list<string>, sale: bool, sort: string}
     */
    private function filters(array $overrides = []): array
    {
        return [
            'q' => null,
            'category' => null,
            'price' => null,
            'sizes' => [],
            'colors' => [],
            'sale' => false,
            'sort' => 'newest',
            ...$overrides,
        ];
    }
}
