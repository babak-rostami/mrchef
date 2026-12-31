<?php

namespace Database\Factories\Shop;

use App\Enums\Shop\AttributeType;
use App\Models\Shop\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Attribute> */
class AttributeFactory extends Factory
{
    protected $model = Attribute::class;

    public function definition(): array
    {
        $name = 'attr-' . Str::random(8);

        return [
            'name' => $name,
            'slug' => Str::slug($name) . '-' . uniqid(),
            'type' => AttributeType::Variant,
            'sort_order' => 0,
        ];
    }

    public function info(): static
    {
        return $this->state(['type' => AttributeType::Info]);
    }
}
