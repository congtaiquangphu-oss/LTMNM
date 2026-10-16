<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Quản lý đơn: chuyển trạng thái đúng luồng (OrderService::changeStatus), hủy hoàn kho, xác nhận thanh toán, in, lọc. · [TV4]
 */
class OrderControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_moves_pending_order_to_confirmed(): void
    {
        $order = Order::factory()->create(['code' => 'BL261015CONF1']);

        $response = $this->actingAs($this->admin())->patch(route('admin.orders.status', $order), ['status' => 'confirmed']);

        $response->assertSessionHas('success', 'Đơn BL261015CONF1 đã chuyển sang “Đã xác nhận”.');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'confirmed']);
    }

    #[Group('de-bai')]
    public function test_rejects_skipping_a_step_in_the_flow(): void
    {
        $order = Order::factory()->create();

        $response = $this->actingAs($this->admin())->patch(route('admin.orders.status', $order), ['status' => 'shipping']);

        $response->assertSessionHasErrors(['status' => 'Không thể chuyển đơn từ “Chờ xác nhận” sang “Đang giao”.']);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
    }

    #[Group('de-bai')]
    public function test_rejects_moving_completed_order_backwards(): void
    {
        $order = Order::factory()->completed()->create();

        $response = $this->actingAs($this->admin())->patch(route('admin.orders.status', $order), ['status' => 'pending']);

        $response->assertSessionHasErrors(['status' => 'Không thể chuyển đơn từ “Hoàn thành” sang “Chờ xác nhận”.']);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'completed']);
    }

    public function test_completing_cash_on_delivery_order_marks_it_paid(): void
    {
        $order = Order::factory()->shipping()->create(['is_paid' => false]);

        $this->actingAs($this->admin())->patch(route('admin.orders.status', $order), ['status' => 'completed']);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'completed', 'is_paid' => 1]);
    }

    public function test_cancelling_confirmed_order_restores_stock_and_coupon_usage(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 1]);
        $coupon = Coupon::factory()->create(['used_count' => 3]);
        $order = Order::factory()->confirmed()->create(['coupon_id' => $coupon->id]);
        OrderItem::factory()->for($order)->forVariant($variant, 2)->create();

        $response = $this->actingAs($this->admin())->patch(route('admin.orders.status', $order), [
            'status' => 'cancelled',
            'cancelled_reason' => 'Hết hàng màu khách chọn, đã gọi báo khách',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'cancelled', 'cancelled_reason' => 'Hết hàng màu khách chọn, đã gọi báo khách']);
        $this->assertSame(3, $variant->fresh()->stock);
        $this->assertSame(2, $coupon->fresh()->used_count);
    }

    public function test_cancelling_requires_a_reason(): void
    {
        $order = Order::factory()->create();

        $response = $this->actingAs($this->admin())->patch(route('admin.orders.status', $order), ['status' => 'cancelled']);

        $response->assertSessionHasErrors(['cancelled_reason' => 'Hủy đơn cần ghi lý do để khách nắm được.']);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
    }

    public function test_cannot_cancel_order_already_out_for_delivery(): void
    {
        $order = Order::factory()->shipping()->create();

        $response = $this->actingAs($this->admin())->patch(route('admin.orders.status', $order), [
            'status' => 'cancelled',
            'cancelled_reason' => 'Thử hủy',
        ]);

        $response->assertSessionHasErrors(['cancelled_reason' => 'Không thể hủy đơn đang ở trạng thái “Đang giao”.']);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'shipping']);
    }

    public function test_marks_bank_transfer_order_as_paid(): void
    {
        $order = Order::factory()->bankTransfer()->create(['code' => 'BL261015PAID1']);

        $response = $this->actingAs($this->admin())->patch(route('admin.orders.paid', $order));

        $response->assertSessionHas('success', 'Đã xác nhận đơn BL261015PAID1 đã thanh toán.');
        $this->assertTrue($order->fresh()->is_paid);
    }

    public function test_cannot_mark_cancelled_order_as_paid(): void
    {
        $order = Order::factory()->cancelled()->create();

        $response = $this->actingAs($this->admin())->patch(route('admin.orders.paid', $order));

        $response->assertSessionHasErrors(['is_paid' => 'Đơn đã hủy nên không đánh dấu thanh toán được.']);
        $this->assertFalse($order->fresh()->is_paid);
    }

    public function test_index_filters_by_code_and_date_range(): void
    {
        $this->travelTo('2026-10-15 10:00:00');
        Order::factory()->create(['code' => 'BL261010KEEP1', 'created_at' => '2026-10-10 09:00:00']);
        Order::factory()->create(['code' => 'BL261001DROP1', 'created_at' => '2026-10-01 09:00:00']);
        Order::factory()->create(['code' => 'BL261011SKIP1', 'created_at' => '2026-10-11 09:00:00']);

        $response = $this->actingAs($this->admin())->get(route('admin.orders.index', [
            'code' => 'keep',
            'from' => '2026-10-05',
            'to' => '2026-10-12',
        ]));

        $response->assertOk()
            ->assertSee('BL261010KEEP1')
            ->assertDontSee('BL261001DROP1')
            ->assertDontSee('BL261011SKIP1');
    }

    public function test_index_ignores_invalid_date_filter(): void
    {
        Order::factory()->create(['code' => 'BL261015SHOW1']);

        $response = $this->actingAs($this->admin())->get(route('admin.orders.index', ['from' => 'khong-phai-ngay']));

        $response->assertOk()->assertSee('BL261015SHOW1');
    }

    public function test_detail_offers_only_valid_next_steps(): void
    {
        $order = Order::factory()->confirmed()->create();

        $response = $this->actingAs($this->admin())->get(route('admin.orders.show', $order));

        $response->assertOk()
            ->assertSee('Chuyển sang “Đang giao”')
            ->assertDontSee('Chuyển sang “Hoàn thành”')
            ->assertSee('Hủy đơn và hoàn kho');
    }

    public function test_print_page_shows_invoice_with_items(): void
    {
        $order = Order::factory()->create(['code' => 'BL261015BILL1']);
        OrderItem::factory()->for($order)->create(['product_name' => 'Đầm in hóa đơn', 'price' => 350000, 'quantity' => 2]);

        $response = $this->actingAs($this->admin())->get(route('admin.orders.print', $order));

        $response->assertOk()
            ->assertSee('Hóa đơn bán hàng')
            ->assertSee('BL261015BILL1')
            ->assertSee('Đầm in hóa đơn')
            ->assertSee('700.000₫');
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }
}
