<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'product_id' => Product::factory(),
            'rating' => fake()->numberBetween(4, 5),
            'comment' => fake()->randomElement([
                'Vải mềm, form chuẩn như hình, mặc rất thích.',
                'Giao hàng nhanh, đóng gói cẩn thận, sẽ ủng hộ tiếp.',
                'Màu ngoài đời xinh hơn ảnh, đáng tiền.',
            ]),
            'is_visible' => true,
        ];
    }

    /**
     * Đánh giá bị admin ẩn.
     */
    public function hidden(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_visible' => false,
        ]);
    }
}
