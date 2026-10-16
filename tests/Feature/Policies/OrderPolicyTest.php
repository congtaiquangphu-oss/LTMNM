<?php

namespace Tests\Feature\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Ma trận quyền của OrderPolicy: khách chỉ xem đơn của mình, chỉ tự hủy đơn còn chờ xác nhận (GĐ2). · [TV1]
 */
class OrderPolicyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_owner_can_view_own_order(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create();

        $this->assertTrue($customer->can('view', $order));
    }

    public function test_customer_cannot_view_or_cancel_another_customers_order(): void
    {
        $order = Order::factory()->create();
        $stranger = User::factory()->create();

        $this->assertFalse($stranger->can('view', $order));
        $this->assertFalse($stranger->can('cancel', $order));
    }

    /**
     * @return array<string, array{OrderStatus, bool}>
     */
    public static function statusesForCancellation(): array
    {
        return [
            'chờ xác nhận: được hủy' => [OrderStatus::Pending, true],
            'đã xác nhận: không được hủy' => [OrderStatus::Confirmed, false],
            'đang giao: không được hủy' => [OrderStatus::Shipping, false],
            'hoàn thành: không được hủy' => [OrderStatus::Completed, false],
            'đã hủy: không hủy lần nữa' => [OrderStatus::Cancelled, false],
        ];
    }

    #[DataProvider('statusesForCancellation')]
    public function test_owner_can_cancel_only_pending_order(OrderStatus $status, bool $expected): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->status($status)->create();

        $this->assertSame($expected, $customer->can('cancel', $order));
    }
}
