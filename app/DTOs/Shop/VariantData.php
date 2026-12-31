<?php

namespace App\DTOs\Shop;

/** ویرایش یک تنوع موجود (ترکیب ویژگی‌ها بعد از ساخت تغییر نمی‌کنه). */
final readonly class VariantData
{
    public function __construct(
        public int $id,
        public int $price,
        public ?int $salePrice,
        public int $stock,
        public ?string $sku,
        public ?int $imageId,
        public bool $isActive,
    ) {}
}
