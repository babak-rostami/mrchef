<?php

namespace App\DTOs\Shop;

final readonly class CartSummaryData
{
    /** @param list<CartLineData> $lines */
    public function __construct(public array $lines) {}

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    /** مجموع تعداد اقلام */
    public function itemsCount(): int
    {
        return array_sum(array_map(fn (CartLineData $line) => $line->quantity, $this->lines));
    }

    /** مجموع «قیمت اصلی × تعداد» */
    public function subtotal(): int
    {
        return array_sum(array_map(fn (CartLineData $line) => $line->lineRegularTotal(), $this->lines));
    }

    public function discountTotal(): int
    {
        return array_sum(array_map(fn (CartLineData $line) => $line->lineDiscount(), $this->lines));
    }

    /** مبلغ بعد از تخفیف و قبل از هزینه ارسال */
    public function payableSubtotal(): int
    {
        return $this->subtotal() - $this->discountTotal();
    }

    /** @return list<CartLineData> */
    public function problems(): array
    {
        return array_values(array_filter($this->lines, fn (CartLineData $line) => ! $line->isPurchasable()));
    }

    public function hasProblems(): bool
    {
        return $this->problems() !== [];
    }
}
