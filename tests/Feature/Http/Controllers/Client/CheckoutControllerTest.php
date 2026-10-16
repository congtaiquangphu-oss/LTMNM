<?php

namespace Tests\Feature\Http\Controllers\Client;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Thanh toán, đặt hàng (OrderService::place) và trang đặt hàng thành công. · [TV3]
 */
class CheckoutControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Group('de-bai')]
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('checkout.index'));

        $response->assertRedirectToRoute('login');
    }

    public function test_empty_cart_redirects_to_cart_page(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('checkout.index'));

        $response->assertRedirectToRoute('cart.index')
            ->assertSessionHas('info', 'Giỏ hàng đang trống, bạn chọn vài món xinh rồi quay lại thanh toán nhé.');
    }

    public function test_form_is_prefilled_from_customer_profile(): void
    {
        $customer = User::factory()->create(['name' => 'Trần Thu Hà', 'phone' => '0938111222']);
        $variant = $this->variant(price: 300000, stock: 5);

        $response = $this->actingAs($customer)
            ->withSession(['cart' => [$variant->id => 1]])
            ->get(route('checkout.index'));

        $response->assertOk()
            ->assertSee('value="Trần Thu Hà"', false)
            ->assertSee('value="0938111222"', false);
    }

    #[Group('de-bai')]
    public function test_places_order_decrements_stock_and_clears_cart(): void
    {
        $customer = User::factory()->create();
        $variant = $this->variant(price: 300000, stock: 5);

        $response = $this->actingAs($customer)
            ->withSession(['cart' => [$variant->id => 2]])
            ->post(route('checkout.store'), $this->shippingData());

        $order = Order::query()->sole();
        $response->assertRedirectToRoute('checkout.success', ['order' => $order->code]);
        $response->assertSessionMissing('cart');
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'user_id' => $customer->id,
            'receiver_name' => 'Trần Thu Hà',
            'phone' => '0938111222',
            'subtotal' => 600000,
            'discount' => 0,
            'shipping_fee' => 0,
            'total' => 600000,
            'payment_method' => 'cod',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Đầm thử nghiệm',
            'size' => 'M',
            'color' => 'Hồng phấn',
            'price' => 300000,
            'quantity' => 2,
        ]);
        $this->assertSame(3, $variant->fresh()->stock);
    }

    public function test_coupon_is_recorded_on_order_and_counts_one_usage(): void
    {
        $variant = $this->variant(price: 300000, stock: 5);
        $coupon = Coupon::factory()->fixed(50000)->create(['code' => 'GIAM50K', 'min_order' => 0]);

        $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$variant->id => 2], 'cart_coupon' => 'GIAM50K'])
            ->post(route('checkout.store'), $this->shippingData());

        $this->assertDatabaseHas('orders', [
            'coupon_id' => $coupon->id,
            'subtotal' => 600000,
            'discount' => 50000,
            'shipping_fee' => 0,
            'total' => 550000,
        ]);
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_shipping_fee_is_charged_when_discount_drops_amount_below_threshold(): void
    {
        $variant = $this->variant(price: 520000, stock: 5);
        Coupon::factory()->fixed(50000)->create(['code' => 'GIAM50K', 'min_order' => 0]);

        $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$variant->id => 1], 'cart_coupon' => 'GIAM50K'])
            ->post(route('checkout.store'), $this->shippingData());

        $this->assertDatabaseHas('orders', [
            'subtotal' => 520000,
            'discount' => 50000,
            'shipping_fee' => 30000,
            'total' => 500000,
        ]);
    }

    #[Group('de-bai')]
    public function test_rejects_quantity_above_stock_without_creating_order(): void
    {
        $variant = $this->variant(price: 300000, stock: 1);

        $response = $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$variant->id => 2]])
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), $this->shippingData());

        $response->assertRedirectToRoute('checkout.index')
            ->assertSessionHasErrors(['cart' => 'Đầm thử nghiệm (M / Hồng phấn) chỉ còn 1 sản phẩm.']);
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $variant->fresh()->stock);
    }

    public function test_rejects_used_up_coupon_without_creating_order(): void
    {
        $variant = $this->variant(price: 300000, stock: 5);
        $coupon = Coupon::factory()->usedUp()->create(['code' => 'HETLUOT']);

        $response = $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$variant->id => 1], 'cart_coupon' => 'HETLUOT'])
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), $this->shippingData());

        $response->assertSessionHasErrors(['coupon_code' => 'Mã giảm giá đã hết lượt sử dụng.']);
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $coupon->fresh()->used_count);
        $this->assertSame(5, $variant->fresh()->stock);
    }

    public function test_requires_receiver_details_and_payment_method(): void
    {
        $variant = $this->variant(price: 300000, stock: 5);

        $response = $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$variant->id => 1]])
            ->post(route('checkout.store'), []);

        $response->assertSessionHasErrors([
            'receiver_name' => 'Tên người nhận không được để trống.',
            'phone' => 'Số điện thoại không được để trống.',
            'address' => 'Địa chỉ không được để trống.',
            'payment_method' => 'Bạn chọn phương thức thanh toán giúp Bloomie nhé.',
        ]);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_rejects_phone_number_with_wrong_format(): void
    {
        $variant = $this->variant(price: 300000, stock: 5);

        $response = $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$variant->id => 1]])
            ->post(route('checkout.store'), [...$this->shippingData(), 'phone' => '12345']);

        $response->assertSessionHasErrors(['phone' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.']);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_ignores_prices_and_status_sent_by_the_browser(): void
    {
        $variant = $this->variant(price: 300000, stock: 5);

        $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$variant->id => 1]])
            ->post(route('checkout.store'), [
                ...$this->shippingData(),
                'subtotal' => 1000,
                'discount' => 999999,
                'total' => 1000,
                'status' => 'completed',
                'is_paid' => 1,
            ]);

        $this->assertDatabaseHas('orders', [
            'subtotal' => 300000,
            'discount' => 0,
            'shipping_fee' => 30000,
            'total' => 330000,
            'status' => 'pending',
            'is_paid' => 0,
        ]);
    }

    public function test_success_page_shows_vietqr_for_unpaid_bank_transfer(): void
    {
        config(['shop.bank.id' => 'MB', 'shop.bank.account' => '0123456789', 'shop.bank.name' => 'BLOOMIE TEST']);
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->bankTransfer()->create(['code' => 'BL261015TEST1', 'total' => 330000]);

        $response = $this->actingAs($customer)->get(route('checkout.success', $order));

        $response->assertOk()
            ->assertSee('https://img.vietqr.io/image/MB-0123456789-compact2.png?amount=330000&addInfo=BL261015TEST1&accountName=BLOOMIE%20TEST');
    }

    public function test_success_page_hides_vietqr_for_cash_on_delivery(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create();

        $response = $this->actingAs($customer)->get(route('checkout.success', $order));

        $response->assertOk()->assertDontSee('img.vietqr.io');
    }

    public function test_customer_cannot_open_another_customers_success_page(): void
    {
        $order = Order::factory()->create();

        $response = $this->actingAs(User::factory()->create())->get(route('checkout.success', $order));

        $response->assertForbidden();
    }

    /**
     * @return array{receiver_name: string, phone: string, address: string, note: string, payment_method: string}
     */
    private function shippingData(): array
    {
        return [
            'receiver_name' => 'Trần Thu Hà',
            'phone' => '0938 111 222',
            'address' => '12 Nguyễn Huệ, Phường Sài Gòn, TP. Hồ Chí Minh',
            'note' => 'Gọi trước khi giao',
            'payment_method' => 'cod',
        ];
    }

    private function variant(int $price, int $stock): ProductVariant
    {
        $product = Product::factory()->create(['name' => 'Đầm thử nghiệm', 'price' => $price]);

        return ProductVariant::factory()->for($product)->create(['size' => 'M', 'color' => 'Hồng phấn', 'stock' => $stock]);
    }
}
