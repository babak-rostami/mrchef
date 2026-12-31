<?php

namespace App\DTOs\Shop;

/** درخواست تولید خودکار ترکیب‌ها. با defaultPrice، ترکیب‌های تازه فعال و قابل فروش ساخته میشن؛ بدون اون غیرفعالن تا ادمین قیمت بذاره. */
final readonly class VariantGenerationData
{
    /** @param array<int, list<int>> $valueIdsByAttributeId شناسه‌ی ویژگی => مقدارهای انتخاب‌شده */
    public function __construct(
        public array $valueIdsByAttributeId,
        public ?int $defaultPrice = null,
        public int $defaultStock = 0,
    ) {}
}
