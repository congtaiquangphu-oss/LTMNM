<?php

namespace Tests\Feature\Http\Controllers\Client;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Giỏ hàng: API thêm, sửa, xóa, áp mã giảm giá và trang /gio-hang. · [TV3]
 */
class CartControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_adds_variant_to_session_cart_and_returns_drawer_html(): void
    {
        $variant = $this->variant(price: 300000, stock: 5);

        $response = $this->postJson(route('api.cart.store'), ['product_variant_id' => $variant->id, 'quantity' => 2]);

        $response->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('total', 600000)
            ->assertJsonPath('message', 'Đã thêm Đầm thử nghiệm (M / Hồng phấn) vào giỏ.');
        $this->assertStringContainsString('Đầm thử nghiệm', $response->json('html'));
        $response->assertSessionHas('cart', [$variant->id => 2]);
    }

    public function test_rejects_quantity_above_remaining_stock_with_422(): void
    {
        $variant = $this->variant(price: 300000, stock: 3);

        $response = $this->withSession(['cart' => [$variant->id => 2]])
            ->postJson(route('api.cart.store'), ['product_variant_id' => $variant->id, 'quantity' => 2]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity' => 'Đầm thử nghiệm (M / Hồng phấn) chỉ còn 3 sản phẩm, giỏ của bạn đã có 2.']);
        $response->assertSessionHas('cart', [$variant->id => 2]);
    }

    public function test_rejects_variant_of_hidden_product_with_422(): void
    {
        $variant = $this->variant(price: 300000, stock: 5, productIsActive: false);

        $response = $this->postJson(route('api.cart.store'), ['product_variant_id' => $variant->id, 'quantity' => 1]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity' => 'Sản phẩm này đã ngừng bán.']);
        $response->assertSessionMissing('cart');
    }

    public function test_rejects_request_without_variant_with_422(): void
    {
        $response = $this->postJson(route('api.cart.store'), []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['product_variant_id' => 'Bạn chọn màu và size giúp Bloomie nhé.']);
    }

    public function test_updates_line_quantity_and_returns_new_total(): void
    {
        $variant = $this->variant(price: 200000, stock: 10);

        $response = $this->withSession(['cart' => [$variant->id => 1]])
            ->patchJson(route('api.cart.update', $variant->id), ['quantity' => 3]);

        $response->assertOk()
            ->assertJsonPath('count', 3)
            ->assertJsonPath('total', 600000);
        $response->assertSessionHas('cart', [$variant->id => 3]);
    }

    public function test_removes_line_and_empties_cart(): void
    {
        $variant = $this->variant(price: 300000, stock: 5);

        $response = $this->withSession(['cart' => [$variant->id => 2]])
            ->deleteJson(route('api.cart.destroy', $variant->id));

        $response->assertOk()
            ->assertJsonPath('count', 0)
            ->assertJsonPath('message', 'Đã xóa sản phẩm khỏi giỏ.');
        $response->assertSessionMissing('cart');
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function shippingCases(): array
    {
        return [
            'dưới ngưỡng thì cộng 30.000₫' => [300000, 330000],
            'thiếu 1.000₫ vẫn tính phí' => [498000, 528000],
            'đúng ngưỡng 499.000₫ thì miễn phí' => [499000, 499000],
        ];
    }

    #[DataProvider('shippingCases')]
    public function test_adds_shipping_fee_only_below_free_shipping_threshold(int $price, int $expectedTotal): void
    {
        $variant = $this->variant(price: $price, stock: 5);

        $response = $this->withSession(['cart' => [$variant->id => 1]])->getJson(route('api.cart.show'));

        $response->assertOk()->assertJsonPath('total', $expectedTotal);
    }

    public function test_applies_percent_coupon_capped_by_max_discount(): void
    {
        $variant = $this->variant(price: 600000, stock: 5);
        Coupon::factory()->create(['code' => 'GIAM10', 'value' => 10, 'max_discount' => 100000, 'min_order' => 300000]);

        $response = $this->withSession(['cart' => [$variant->id => 2]])
            ->postJson(route('api.coupon.apply'), ['coupon_code' => ' giam10 ']);

        $response->assertOk()
            ->assertJsonPath('total', 1100000)
            ->assertJsonPath('message', 'Đã áp dụng mã GIAM10.');
        $response->assertSessionHas('cart_coupon', 'GIAM10');
    }

    public function test_rejects_coupon_below_minimum_order_with_422(): void
    {
        $variant = $this->variant(price: 300000, stock: 5);
        Coupon::factory()->fixed(50000)->create(['code' => 'SUMMER50K', 'min_order' => 599000]);

        $response = $this->withSession(['cart' => [$variant->id => 1]])
            ->postJson(route('api.coupon.apply'), ['coupon_code' => 'SUMMER50K']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['coupon_code' => 'Đơn hàng cần tối thiểu 599.000₫ để dùng mã này, bạn mua thêm 299.000₫ nhé.']);
        $response->assertSessionMissing('cart_coupon');
    }

    public function test_drops_applied_coupon_when_cart_falls_below_minimum(): void
    {
        $variant = $this->variant(price: 300000, stock: 5);
        Coupon::factory()->fixed(50000)->create(['code' => 'SUMMER50K', 'min_order' => 599000]);

        $response = $this->withSession(['cart' => [$variant->id => 2], 'cart_coupon' => 'SUMMER50K'])
            ->patchJson(route('api.cart.update', $variant->id), ['quantity' => 1]);

        $response->assertOk()->assertJsonPath('total', 330000);
        $this->assertStringContainsString('Mã SUMMER50K không còn áp dụng được.', $response->json('html'));
        $response->assertSessionMissing('cart_coupon');
    }

    /**
     * Hai dòng thuộc hai sản phẩm: môi trường test bật preventLazyLoading nên nếu CartService quên nạp sẵn
     * sản phẩm của các biến thể (N+1 query) thì trang báo lỗi.
     */
    public function test_cart_page_lists_each_line_with_its_total(): void
    {
        $dress = $this->variant(price: 300000, stock: 5);
        $skirt = ProductVariant::factory()
            ->for(Product::factory()->create(['name' => 'Chân váy thử nghiệm', 'price' => 250000]))
            ->create(['stock' => 5]);

        $response = $this->withSession(['cart' => [$dress->id => 2, $skirt->id => 1]])->get(route('cart.index'));

        $response->assertOk()
            ->assertSee('Đầm thử nghiệm')
            ->assertSee('Chân váy thử nghiệm')
            ->assertSee('600.000₫')
            ->assertSee('850.000₫');
    }

    public function test_cart_page_removes_sold_out_item_and_explains_why(): void
    {
        $soldOut = $this->variant(price: 300000, stock: 0);

        $response = $this->withSession(['cart' => [$soldOut->id => 1]])->get(route('cart.index'));

        $response->assertOk()
            ->assertSee('Đầm thử nghiệm (M / Hồng phấn) vừa hết hàng nên Bloomie đã bỏ ra khỏi giỏ.')
            ->assertSee('Giỏ hàng đang trống');
        $response->assertSessionMissing('cart');
    }

    private function variant(int $price, int $stock, bool $productIsActive = true): ProductVariant
    {
        $productFactory = $productIsActive ? Product::factory() : Product::factory()->inactive();
        $product = $productFactory->create(['name' => 'Đầm thử nghiệm', 'price' => $price]);

        return ProductVariant::factory()->for($product)->create(['size' => 'M', 'color' => 'Hồng phấn', 'stock' => $stock]);
    }
}
