<?php

namespace Database\Factories\Shop;

use App\Models\Shop\Attribute;
use App\Models\Shop\AttributeValue;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<AttributeValue> */
class AttributeValueFactory extends Factory
{
    protected $model = AttributeValue::class;

    public function definition(): array
    {
        return [
            'attribute_id' => Attribute::factory(),
            'value' => 'value-' . Str::random(8),
            'sort_order' => 0,
        ];
    }
}
