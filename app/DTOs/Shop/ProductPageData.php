<?php

namespace App\DTOs\Shop;

use App\Models\Shop\Product;
use App\Models\Shop\ProductImage;

/**
 * همه‌ی چیزی که صفحه‌ی محصول لازم داره. قیمت‌ها برای محصول بدون تنوع، قیمت خودش و برای محصول
 * با تنوع، قیمت «ارزان‌ترین ترکیب» هستن (minPrice/maxPrice بازه‌ی قیمت رو نشون میدن).
 */
final readonly class ProductPageData
{
    /**
     * @param  list<ProductImage>  $gallery  عکس اصلی اول
     * @param  list<ProductOptionGroupData>  $optionGroups
     * @param  list<ProductVariantOptionData>  $variants
     * @param  list<array{name: string, value: string}>  $infoAttributes
     */
    public function __construct(
        public Product $product,
        public array $gallery,
        public array $optionGroups,
        public array $variants,
        public array $infoAttributes,
        public int $minPrice,
        public int $maxPrice,
        public int $regularPrice,
        public int $discountPercent,
        public int $available,
        public ?int $preselectedVariantId,
    ) {}

    public function hasVariants(): bool
    {
        return $this->variants !== [];
    }

    public function inStock(): bool
    {
        return $this->available > 0;
    }

    public function hasPriceRange(): bool
    {
        return $this->minPrice !== $this->maxPrice;
    }

    /** تنظیمات انتخابگر (JSON) برای resources/js/shop/product.js */
    public function selectorConfig(int $maxLineQuantity): array
    {
        return [
            'groups' => array_map(fn (ProductOptionGroupData $group) => $group->toArray(), $this->optionGroups),
            'variants' => array_map(fn (ProductVariantOptionData $variant) => $variant->toArray(), $this->variants),
            'selected' => $this->preselectedVariantId,
            'simple' => [
                'available' => $this->available,
                'price' => $this->minPrice,
                'regular' => $this->regularPrice,
                'discount' => $this->discountPercent,
            ],
            'maxQuantity' => $maxLineQuantity,
        ];
    }
}
