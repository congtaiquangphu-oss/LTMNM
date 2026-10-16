<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Slug không khai báo ở đây: trait HasSlug tự sinh từ name khi lưu.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Danh mục '.fake()->unique()->numberBetween(1, 99999),
            'parent_id' => null,
            'image' => null,
            'sort_order' => 0,
        ];
    }

    /**
     * Danh mục con của một danh mục cha có sẵn.
     */
    public function childOf(Category $parent): static
    {
        return $this->state(fn (array $attributes): array => [
            'parent_id' => $parent->id,
        ]);
    }
}
