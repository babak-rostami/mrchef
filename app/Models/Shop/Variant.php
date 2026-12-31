<?php

namespace App\Models\Shop;

use App\DTOs\Shop\SelectedOptionData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Variant extends Model
{
    use HasFactory;

    protected $table = 'shop_variants';

    /** reserved فقط با InventoryService عوض میشه. */
    protected $fillable = [
        'product_id', 'image_id', 'combination_key', 'sku', 'price', 'sale_price', 'stock', 'is_active', 'sort_order',
    ];

    protected $attributes = ['stock' => 0, 'reserved' => 0, 'is_active' => true, 'sort_order' => 0];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'sale_price' => 'integer',
            'stock' => 'integer',
            'reserved' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(ProductImage::class, 'image_id');
    }

    /** مقدارهای انتخابیِ این تنوع (یکی برای هر ویژگی) */
    public function optionValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'shop_variant_values', 'variant_id', 'attribute_value_id')
            ->withPivot('attribute_id');
    }

    /**
     * انتخاب‌ها به ترتیب نمایش ویژگی‌ها. برای جلوگیری از N+1 قبلش
     * optionValues.attribute رو eager load کن.
     *
     * @return list<SelectedOptionData>
     */
    public function options(): array
    {
        return $this->optionValues
            ->sortBy(fn (AttributeValue $value) => [$value->attribute->sort_order, $value->attribute_id])
            ->map(fn (AttributeValue $value) => new SelectedOptionData($value->attribute->name, $value->value))
            ->values()
            ->all();
    }

    /** مثلاً «۱ لیتر / شیشه‌ای» */
    public function getTitleAttribute(): string
    {
        return implode(' / ', array_map(fn (SelectedOptionData $option) => $option->value, $this->options()));
    }

    public function getAvailableStockAttribute(): int
    {
        return max(0, $this->stock - $this->reserved);
    }
}
