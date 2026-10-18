<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Recipe>
 */
class RecipeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = $this->faker->words(5, true);
        return [
            // lazy: فقط وقتی category_id/user_id دستی داده نشده باشه ساخته میشن.
            // قبلاً ->create()->id بود و حتی با override هم یه Category/User
            // اضافه توی دیتابیس می‌ساخت (که شمارش‌ها رو توی تست‌ها خراب می‌کرد).
            'category_id'    => Category::factory(),
            'user_id'        => User::factory(),
            'title'          => $title,
            'slug'           => Str::slug($title) . uniqid(),
            'description'    => $this->faker->paragraph(),
            'body'           => $this->faker->paragraph(),
            'status'         => $this->faker->randomElement([0, 1]),
            'time_prepare'   => rand(5, 600),
            'time_cook'      => rand(5, 600),
            'servings'       => rand(1, 20),
        ];
    }

    /**
     * status پیش‌فرض رندومه؛ هر تستی که به وضعیت وابسته‌ست باید یکی از این‌ها
     * رو صریح بگه تا تست flaky نشه.
     */
    public function published(): static
    {
        return $this->state(fn () => ['status' => Recipe::STATUS_PUBLISHED]);
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => Recipe::STATUS_DRAFT]);
    }
}
