<?php

namespace App\DTOs\Shop;

use App\Enums\Shop\ProductStatus;

/** اطلاعات اصلی محصول از فرم ادمین. قیمت و موجودی فقط برای محصول بدون تنوع معنی دارن. */
final readonly class ProductData
{
    /** @param list<int> $categoryIds */
    public function __construct(
        public string $title,
        public string $slug,
        public ?string $shortDescription,
        public ?string $description,
        public ProductStatus $status,
        public bool $hasVariants,
        public ?int $price,
        public ?int $salePrice,
        public int $stock,
        public ?string $sku,
        public ?string $seoTitle,
        public ?string $seoDescription,
        public array $categoryIds = [],
    ) {}
}
