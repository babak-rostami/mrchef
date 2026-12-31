<?php

namespace App\DTOs\Shop;

/** یک انتخاب مشتری: «حجم: ۱ لیتر». هم توی سبد استفاده میشه، هم به‌صورت snapshot توی آیتم سفارش ذخیره میشه. */
final readonly class SelectedOptionData
{
    public function __construct(
        public string $attribute,
        public string $value,
    ) {}

    /** @return array{attribute: string, value: string} */
    public function toArray(): array
    {
        return ['attribute' => $this->attribute, 'value' => $this->value];
    }

    /** @param array{attribute?: mixed, value?: mixed} $data */
    public static function fromArray(array $data): self
    {
        return new self((string) ($data['attribute'] ?? ''), (string) ($data['value'] ?? ''));
    }
}
