<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * @var array<string, string>
     */
    private const COLORS = [
        'Trắng' => '#FFFFFF',
        'Kem' => '#F3E9DC',
        'Be' => '#E3D3BC',
        'Hồng phấn' => '#F6CFDD',
        'Đen' => '#1F1A1C',
        'Xanh baby' => '#BFD7EA',
        'Xanh sage' => '#A9C2AB',
        'Tím lavender' => '#CDB9E0',
    ];

    /**
     * Mỗi lần gọi lấy một tổ hợp size + màu CHƯA dùng (fake()->unique()), để tạo nhiều biến thể
     * cho cùng 1 sản phẩm trong test không vi phạm ràng buộc unique(product_id, size, color).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [$size, $color] = fake()->unique()->randomElement($this->sizeColorCombinations());

        return [
            'product_id' => Product::factory(),
            'size' => $size,
            'color' => $color,
            'color_hex' => self::COLORS[$color],
            'sku' => 'SKU-'.Str::upper(fake()->unique()->bothify('??####')),
            'stock' => fake()->numberBetween(5, 30),
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock' => 0,
        ]);
    }

    /**
     * Còn ít hàng, mặc định 3 sản phẩm.
     */
    public function lowStock(int $stock = 3): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock' => $stock,
        ]);
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function sizeColorCombinations(): array
    {
        $combinations = [];

        foreach (['S', 'M', 'L', 'XL'] as $size) {
            foreach (array_keys(self::COLORS) as $color) {
                $combinations[] = [$size, $color];
            }
        }

        return $combinations;
    }
}
