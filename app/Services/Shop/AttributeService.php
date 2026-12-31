<?php

namespace App\Services\Shop;

use App\DTOs\Shop\AttributeData;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Attribute;
use App\Models\Shop\AttributeValue;
use App\Models\Shop\ProductAttribute;
use Illuminate\Support\Facades\DB;

/** مدیریت ویژگی‌های پویا و مقدارهاشون. نوع و اسلاگ ویژگی بعد از ساخت ثابته. */
final class AttributeService
{
    public function create(AttributeData $data): Attribute
    {
        return Attribute::query()->create([
            'name' => $data->name,
            'slug' => $data->slug,
            'type' => $data->type,
            'sort_order' => $data->sortOrder,
        ]);
    }

    public function update(Attribute $attribute, string $name, int $sortOrder): Attribute
    {
        $attribute->update(['name' => $name, 'sort_order' => $sortOrder]);

        return $attribute;
    }

    public function addValue(Attribute $attribute, string $value, int $sortOrder): AttributeValue
    {
        return $attribute->values()->create(['value' => $value, 'sort_order' => $sortOrder]);
    }

    public function updateValue(AttributeValue $value, string $text, int $sortOrder): AttributeValue
    {
        $value->update(['value' => $text, 'sort_order' => $sortOrder]);

        return $value;
    }

    /** @throws ShopException اگه مقدار توی یک تنوع یا ویژگی محصول استفاده شده باشه */
    public function deleteValue(AttributeValue $value): void
    {
        $inUse = DB::table('shop_variant_values')->where('attribute_value_id', $value->getKey())->exists()
            || ProductAttribute::query()->where('attribute_value_id', $value->getKey())->exists();

        if ($inUse) {
            throw ShopException::make('attribute_value_in_use');
        }

        $value->delete();
    }
}
