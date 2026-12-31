<?php

namespace App\DTOs\Shop;

/** یک ویژگی انتخابی صفحه‌ی محصول (مثل «حجم») با مقدارهایی که واقعاً توی تنوع‌های فعال وجود دارن. */
final readonly class ProductOptionGroupData
{
    /** @param list<array{id: int, value: string}> $values */
    public function __construct(
        public int $attributeId,
        public string $name,
        public array $values,
    ) {}

    /** @return array{id: int, name: string, values: list<array{id: int, value: string}>} */
    public function toArray(): array
    {
        return ['id' => $this->attributeId, 'name' => $this->name, 'values' => $this->values];
    }
}
