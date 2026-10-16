<?php

namespace Database\Factories;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = UserFactory::vietnameseFemaleName();

        return [
            'name' => $name,
            'email' => Str::slug($name, '.').'.'.fake()->unique()->numberBetween(1000, 9999).'@example.com',
            'phone' => fake()->boolean(70) ? UserFactory::vietnamesePhone() : null,
            'message' => 'Shop ơi cho mình hỏi sản phẩm này còn size S không ạ?',
            'is_read' => false,
        ];
    }

    /**
     * Tin đã được admin đọc.
     */
    public function read(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_read' => true,
        ]);
    }
}
