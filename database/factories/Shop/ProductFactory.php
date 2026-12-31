<?php

namespace Database\Factories\Shop;

use App\Enums\Shop\ProductStatus;
use App\Models\Shop\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * پیش‌فرض: محصول ساده‌ی منتشرشده با قیمت ۱۰۰٬۰۰۰ تومان و موجودی ۱۰.
 *
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $title = $this->faker->words(3, true);

        return [
            'title' => $title,
            'slug' => Str::slug($title) . '-' . uniqid(),
            'short_description' => $this->faker->sentence(),
            'description' => $this->faker->paragraph(),
            'status' => ProductStatus::Published,
            'has_variants' => false,
            'price' => 100000,
            'sale_price' => null,
            'stock' => 10,
            'in_stock' => true,
            'min_price' => 100000,
            'min_regular_price' => 100000,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => ProductStatus::Draft]);
    }

    public function inactive(): static
    {
        return $this->state(['status' => ProductStatus::Inactive]);
    }

    /** قیمت و موجودی روی تنوع‌هاست، نه خودِ محصول */
    public function withVariants(): static
    {
        return $this->state([
            'has_variants' => true,
            'price' => null,
            'sale_price' => null,
            'stock' => 0,
            'in_stock' => false,
            'min_price' => null,
            'min_regular_price' => null,
        ]);
    }
}
