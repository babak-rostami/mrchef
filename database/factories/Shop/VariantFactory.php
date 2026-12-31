<?php

namespace Database\Factories\Shop;

use App\Models\Shop\AttributeValue;
use App\Models\Shop\Product;
use App\Models\Shop\Variant;
use App\Services\Shop\VariantCombinationService;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Variant> */
class VariantFactory extends Factory
{
    protected $model = Variant::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory()->withVariants(),
            'combination_key' => 'k' . Str::random(12),
            'price' => 250000,
            'stock' => 10,
            'is_active' => true,
        ];
    }

    public function forProduct(Product $product): static
    {
        return $this->state(['product_id' => $product->getKey()]);
    }

    /** مقدارهای انتخابی این تنوع؛ کلید ترکیب هم از روی همین‌ها ساخته میشه. */
    public function withOptions(AttributeValue ...$values): static
    {
        $valueIdByAttributeId = [];
        foreach ($values as $value) {
            $valueIdByAttributeId[$value->attribute_id] = $value->getKey();
        }

        return $this
            ->state(['combination_key' => app(VariantCombinationService::class)->keyFor($valueIdByAttributeId)])
            ->afterCreating(function (Variant $variant) use ($values) {
                foreach ($values as $value) {
                    $variant->optionValues()->attach($value->getKey(), ['attribute_id' => $value->attribute_id]);
                }
            });
    }
}
