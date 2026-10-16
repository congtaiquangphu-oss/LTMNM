<?php

namespace Tests\Feature\Http\Controllers\Client;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Đơn hàng của tôi: lịch sử, chi tiết, khách tự hủy đơn (OrderService::cancel). · [TV3]
 */
class OrderControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('account.orders.index'));

        $response->assertRedirectToRoute('login');
    }

    /**
     * Hai đơn, mỗi đơn có dòng hàng: môi trường test bật preventLazyLoading nên nếu trang quên nạp sẵn
     * items bằng with() (lỗi N+1 query) thì request báo lỗi và test này thất bại.
     */
    public function test_history_lists_only_own_orders(): void
    {
        $customer = User::factory()->create();
        $first = Order::factory()->for($customer)->create(['code' => 'BL261001MINE1']);
        $second = Order::factory()->for($customer)->create(['code' => 'BL261001MINE2']);
        OrderItem::factory()->for($first)->create();
        OrderItem::factory()->for($second)->create();
        Order::factory()->create(['code' => 'BL261001OTHR1']);

        $response = $this->actingAs($customer)->get(route('account.orders.index'));

        $response->assertOk()
            ->assertSee('BL261001MINE1')
            ->assertSee('BL261001MINE2')
            ->assertDontSee('BL261001OTHR1');
    }

    public function test_history_filters_orders_by_status(): void
    {
        $customer = User::factory()->create();
        Order::factory()->for($customer)->completed()->create(['code' => 'BL261001DONE1']);
        Order::factory()->for($customer)->create(['code' => 'BL261001WAIT1']);

        $response = $this->actingAs($customer)->get(route('account.orders.index', ['status' => 'completed']));

        $response->assertOk()
            ->assertSee('BL261001DONE1')
            ->assertDontSee('BL261001WAIT1');
    }

    public function test_pending_order_detail_lists_items_and_offers_cancellation(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create();
        OrderItem::factory()->for($order)->create(['product_name' => 'Áo sơ mi thử nghiệm']);
        OrderItem::factory()->for($order)->create(['product_name' => 'Chân váy thử nghiệm']);

        $response = $this->actingAs($customer)->get(route('account.orders.show', $order));

        $response->assertOk()
            ->assertSee('Áo sơ mi thử nghiệm')
            ->assertSee('Chân váy thử nghiệm')
            ->assertSee(route('account.orders.cancel', $order));
    }

    public function test_cancelled_order_detail_shows_reason_without_cancel_form(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->cancelled('Đặt nhầm sản phẩm')->create();

        $response = $this->actingAs($customer)->get(route('account.orders.show', $order));

        $response->assertOk()
            ->assertSee('Lý do: Đặt nhầm sản phẩm')
            ->assertDontSee(route('account.orders.cancel', $order));
    }

    public function test_completed_order_detail_links_each_product_to_review_form(): void
    {
        $customer = User::factory()->create();
        $reviewed = ProductVariant::factory()->create();
        $notReviewed = ProductVariant::factory()->create();
        $order = Order::factory()->for($customer)->completed()->create();
        OrderItem::factory()->for($order)->forVariant($reviewed)->create();
        OrderItem::factory()->for($order)->forVariant($notReviewed)->create();
        Review::factory()->for($customer)->for($reviewed->product)->create();

        $response = $this->actingAs($customer)->get(route('account.orders.show', $order));

        $response->assertOk()
            ->assertSee('Đã đánh giá · Sửa')
            ->assertSee('Viết đánh giá')
            ->assertSee(route('products.show', $notReviewed->product).'#review-form');
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $order = Order::factory()->create();

        $response = $this->actingAs(User::factory()->create())->get(route('account.orders.show', $order));

        $response->assertForbidden();
    }

    public function test_order_detail_escapes_customer_note(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create(['note' => '<script>alert("xss")</script>']);

        $response = $this->actingAs($customer)->get(route('account.orders.show', $order));

        $response->assertOk()
            ->assertSee('&lt;script&gt;alert', false)
            ->assertDontSee('<script>alert("xss")</script>', false);
    }

    #[Group('de-bai')]
    public function test_cancelling_pending_order_restores_stock_and_coupon_usage(): void
    {
        $customer = User::factory()->create();
        $variant = ProductVariant::factory()->create(['stock' => 3]);
        $coupon = Coupon::factory()->create(['used_count' => 1]);
        $order = Order::factory()->for($customer)->create(['coupon_id' => $coupon->id]);
        OrderItem::factory()->for($order)->forVariant($variant, 2)->create();

        $response = $this->actingAs($customer)->post(route('account.orders.cancel', $order), [
            'cancelled_reason' => 'wrong_order',
            'cancelled_reason_detail' => 'muốn lấy size L',
        ]);

        $response->assertRedirectToRoute('account.orders.show', ['order' => $order->code])
            ->assertSessionHas('success', "Đã hủy đơn {$order->code}. Sản phẩm trong đơn đã được hoàn lại kho.");
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled',
            'cancelled_reason' => 'Đặt nhầm sản phẩm: muốn lấy size L',
        ]);
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_customer_cannot_cancel_confirmed_order(): void
    {
        $customer = User::factory()->create();
        $variant = ProductVariant::factory()->create(['stock' => 3]);
        $order = Order::factory()->for($customer)->confirmed()->create();
        OrderItem::factory()->for($order)->forVariant($variant, 2)->create();

        $response = $this->actingAs($customer)->post(route('account.orders.cancel', $order), ['cancelled_reason' => 'changed_mind']);

        $response->assertForbidden();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'confirmed']);
        $this->assertSame(3, $variant->fresh()->stock);
    }

    public function test_customer_cannot_cancel_another_customers_order(): void
    {
        $order = Order::factory()->create();

        $response = $this->actingAs(User::factory()->create())
            ->post(route('account.orders.cancel', $order), ['cancelled_reason' => 'changed_mind']);

        $response->assertForbidden();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
    }

    public function test_cancellation_requires_detail_when_reason_is_other(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create();

        $response = $this->actingAs($customer)->post(route('account.orders.cancel', $order), ['cancelled_reason' => 'other']);

        $response->assertSessionHasErrors(['cancelled_reason_detail' => 'Bạn ghi rõ lý do hủy đơn nhé.']);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
    }
}
