<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'product_name' => 'Sản phẩm Bloomie',
            'size' => 'M',
            'color' => 'Hồng phấn',
            'thumbnail' => null,
            'price' => 300000,
            'quantity' => 1,
        ];
    }

    /**
     * Dòng hàng của một biến thể có sẵn: chép tên, size, màu, ảnh, giá hiện tại làm snapshot,
     * giống hệt cách OrderService lưu khi khách đặt hàng.
     */
    public function forVariant(ProductVariant $variant, int $quantity = 1): static
    {
        $variant->loadMissing('product');

        return $this->state(fn (array $attributes): array => [
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'size' => $variant->size,
            'color' => $variant->color,
            'thumbnail' => $variant->product->thumbnail,
            'price' => $variant->product->final_price,
            'quantity' => $quantity,
        ]);
    }
}
