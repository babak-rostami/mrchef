<?php

namespace App\DTOs\Shop;

/** مقدار یک ویژگی اطلاعاتی برای یک محصول: یکی از مقدارهای تعریف‌شده، یا متن آزاد. */
final readonly class InfoAttributeData
{
    public function __construct(
        public int $attributeId,
        public ?int $valueId = null,
        public ?string $valueText = null,
    ) {}
}
