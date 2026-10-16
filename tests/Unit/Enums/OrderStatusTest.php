<?php

namespace Tests\Unit\Enums;

use App\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

/**
 * Luồng trạng thái đơn hàng: chỉ đúng 5 bước chuyển hợp lệ (GĐ1). · [TV1]
 * Unit test thuần PHP, không cần khởi động Laravel hay CSDL nên chạy rất nhanh.
 */
class OrderStatusTest extends TestCase
{
    /**
     * Mọi cặp (từ, sang) hợp lệ; mọi cặp còn lại trong 25 cặp đều phải bị từ chối.
     */
    private const ALLOWED = [
        ['pending', 'confirmed'],
        ['pending', 'cancelled'],
        ['confirmed', 'shipping'],
        ['confirmed', 'cancelled'],
        ['shipping', 'completed'],
    ];

    public function test_allows_only_the_five_transitions_of_the_flow(): void
    {
        foreach (OrderStatus::cases() as $from) {
            foreach (OrderStatus::cases() as $to) {
                $expected = in_array([$from->value, $to->value], self::ALLOWED, true);

                $this->assertSame($expected, $from->canTransitionTo($to), "{$from->value} sang {$to->value}");
            }
        }
    }

    public function test_completed_and_cancelled_are_final_states(): void
    {
        $this->assertSame([], OrderStatus::Completed->nextStatuses());
        $this->assertSame([], OrderStatus::Cancelled->nextStatuses());
    }

    public function test_customer_can_cancel_only_pending_order(): void
    {
        $cancellable = array_filter(OrderStatus::cases(), fn (OrderStatus $status): bool => $status->isCancellableByCustomer());

        $this->assertSame([OrderStatus::Pending], array_values($cancellable));
    }

    public function test_timeline_flow_has_four_steps_without_cancelled(): void
    {
        $this->assertSame(
            [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Shipping, OrderStatus::Completed],
            OrderStatus::flow(),
        );
    }
}
