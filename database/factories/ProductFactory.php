<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Ghép tên sản phẩm kiểu "Đầm lụa cổ nơ"; slug do trait HasSlug tự sinh khi lưu.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->randomElement(['Áo sơ mi', 'Áo kiểu', 'Đầm', 'Chân váy', 'Quần', 'Áo len', 'Set đồ'])
            .' '.fake()->randomElement(['lụa', 'linen', 'tweed', 'voan', 'cotton', 'len tăm'])
            .' '.fake()->randomElement(['cổ nơ', 'tay phồng', 'xếp ly', 'dáng suông', 'thắt eo', 'cổ vuông']);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'description' => 'Thiết kế nữ tính, phom dáng dễ mặc, hợp cả đi làm lẫn dạo phố.',
            'material' => 'Cotton pha (95% cotton, 5% spandex). Giặt máy chế độ nhẹ, ủi ở nhiệt độ thấp.',
            'price' => fake()->numberBetween(20, 120) * 10000,
            'sale_price' => null,
            'thumbnail' => 'https://picsum.photos/seed/'.Str::slug($name).'-'.fake()->numberBetween(1, 9999).'/600/800',
            'is_featured' => false,
            'is_active' => true,
        ];
    }

    /**
     * Đang giảm giá $percent phần trăm, giá sale làm tròn tới nghìn đồng.
     *
     * Giá trị là một closure nên Laravel chỉ tính SAU KHI đã gộp mọi tham số, vì vậy
     * onSale(20)->create(['price' => 500000]) cho đúng giá sale 400.000₫ chứ không tính theo giá ngẫu nhiên. · GĐ6
     */
    public function onSale(int $percent = 30): static
    {
        return $this->state(fn (array $attributes): array => [
            'sale_price' => fn (array $attributes): int => (int) (round($attributes['price'] * (100 - $percent) / 100 / 1000) * 1000),
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_featured' => true,
        ]);
    }

    /**
     * Sản phẩm bị admin ẩn, không được hiện ở trang khách.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
