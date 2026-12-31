<?php

namespace App\DTOs\Shop;

/** یک ترکیب قابل‌خرید برای انتخابگر صفحه‌ی محصول؛ قیمت‌ها قبلاً توسط PricingService حساب شدن. */
final readonly class ProductVariantOptionData
{
    /** @param array<int, int> $optionValueIds attribute_id => attribute_value_id */
    public function __construct(
        public int $id,
        public array $optionValueIds,
        public int $price,
        public int $regularPrice,
        public int $discountPercent,
        public int $available,
        public ?string $imageUrl,
        public ?string $sku,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'options' => $this->optionValueIds,
            'price' => $this->price,
            'regular' => $this->regularPrice,
            'discount' => $this->discountPercent,
            'available' => $this->available,
            'image' => $this->imageUrl,
            'sku' => $this->sku,
        ];
    }
}
