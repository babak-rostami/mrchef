<?php

namespace App\Services\Shop;

use App\Models\Shop\Product;
use App\Models\Shop\Variant;

/**
 * ستون‌های خلاصه‌ی محصول (min_price، min_regular_price، in_stock) رو از روی گزینه‌های واقعی دوباره می‌سازه
 * تا لیست محصولات بدون join و با مرتب‌سازی ساده کار کنه. هر جا قیمت/موجودی/وضعیت تنوع عوض میشه باید صدا زده بشه.
 */
final class ProductSummaryService
{
    public function __construct(private PricingService $pricing) {}

    public function refresh(Product|int $product): void
    {
        $product = $product instanceof Product ? $product : Product::query()->findOrFail($product);

        /** گزینه‌های قابل‌فروش: تنوع‌های فعال، یا خودِ محصول */
        $options = $product->has_variants
            ? Variant::query()->where('product_id', $product->getKey())->where('is_active', true)->get()
            : collect([$product]);

        $priced = $options->filter(fn ($option) => $option->price !== null);

        $cheapest = $priced
            ->sortBy(fn ($option) => $this->finalPriceOf($option))
            ->first();

        Product::query()->whereKey($product->getKey())->toBase()->update([
            'min_price' => $cheapest ? $this->finalPriceOf($cheapest) : null,
            'min_regular_price' => $cheapest?->price,
            'in_stock' => $options->contains(fn ($option) => ($option->stock - $option->reserved) > 0),
        ]);
    }

    private function finalPriceOf(Product|Variant $option): int
    {
        return $this->pricing->finalPrice(
            (int) $option->price,
            $option->sale_price !== null ? (int) $option->sale_price : null
        );
    }
}
