<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $word = fake()->unique()->word();

        return [
            'name_ar' => 'تصنيف '.$word,
            'name_en' => ucfirst($word).' Category',
            'description' => fake()->sentence(),
        ];
    }
}
