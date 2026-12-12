<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'title' => rtrim(fake()->unique()->sentence(3), '.'),
            'author' => fake()->name(),
            'description' => fake()->paragraph(),
            'quantity' => fake()->numberBetween(1, 20),
            'price' => fake()->randomFloat(2, 500, 5000),
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => ['quantity' => 0]);
    }
}
