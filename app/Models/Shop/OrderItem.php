<?php

namespace App\Models\Shop;

use App\DTOs\Shop\SelectedOptionData;
use App\Traits\Imageable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** قلم سفارش؛ همه‌چیزش snapshot لحظه‌ی خریده و با تغییر محصول عوض نمیشه. */
class OrderItem extends Model
{
    use Imageable;

    protected $table = 'shop_order_items';

    protected $fillable = [
        'order_id', 'product_id', 'variant_id', 'product_title', 'variant_title', 'variant_values', 'sku', 'image',
        'unit_regular_price', 'unit_price', 'quantity', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'variant_values' => 'array',
            'unit_regular_price' => 'integer',
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'line_total' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }

    /** @return list<SelectedOptionData> */
    public function options(): array
    {
        return array_map(
            fn (array $option) => SelectedOptionData::fromArray($option),
            $this->variant_values ?? []
        );
    }

    public function defaultImage(): string
    {
        return config('images.ftp_path') . '/files/icon/default-image.png';
    }
}
