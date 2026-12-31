<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** ویژگی‌های یک محصول (نگاه کن به توضیح ستون‌ها توی مایگریشن shop_product_attributes). */
class ProductAttribute extends Model
{
    protected $table = 'shop_product_attributes';

    protected $fillable = ['product_id', 'attribute_id', 'attribute_value_id', 'value_text', 'sort_order'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class, 'attribute_id');
    }

    public function value(): BelongsTo
    {
        return $this->belongsTo(AttributeValue::class, 'attribute_value_id');
    }
}
