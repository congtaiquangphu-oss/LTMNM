<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Đơn COD đang chờ xác nhận, phí ship tính đúng quy tắc của cửa hàng.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(2, 20) * 50000;
        $shippingFee = $subtotal >= config('shop.free_ship_threshold') ? 0 : config('shop.shipping_fee');

        return [
            'user_id' => User::factory(),
            'code' => fn (): string => Order::generateCode(),
            'receiver_name' => UserFactory::vietnameseFemaleName(),
            'phone' => UserFactory::vietnamesePhone(),
            'address' => UserFactory::vietnameseAddress(),
            'note' => null,
            'subtotal' => $subtotal,
            'discount' => 0,
            'shipping_fee' => $shippingFee,
            'total' => $subtotal + $shippingFee,
            'coupon_id' => null,
            'payment_method' => PaymentMethod::Cod,
            'is_paid' => false,
            'status' => OrderStatus::Pending,
            'cancelled_reason' => null,
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
        ]);
    }

    public function confirmed(): static
    {
        return $this->status(OrderStatus::Confirmed);
    }

    public function shipping(): static
    {
        return $this->status(OrderStatus::Shipping);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => OrderStatus::Completed,
            'is_paid' => true,
        ]);
    }

    public function cancelled(string $reason = 'Đổi ý, không muốn mua nữa'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => OrderStatus::Cancelled,
            'cancelled_reason' => $reason,
        ]);
    }

    public function bankTransfer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_method' => PaymentMethod::BankTransfer,
        ]);
    }
}
