<?php

namespace Database\Factories\Shop;

use App\Models\Shop\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $name = $this->faker->words(2, true);

        return [
            'name' => $name,
            'slug' => Str::slug($name) . '-' . uniqid(),
            'title' => $name,
            'description' => $this->faker->sentence(),
            'status' => 1,
            'priority' => 0,
            'parent_id' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => 0]);
    }
}
