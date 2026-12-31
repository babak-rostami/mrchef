<?php

namespace App\DTOs\Shop;

/** مبلغ‌های یک سفارش (تومان). total = subtotal − discountTotal + shippingCost */
final readonly class OrderTotalsData
{
    public function __construct(
        public int $subtotal,
        public int $discountTotal,
        public int $shippingCost,
    ) {}

    public function total(): int
    {
        return $this->subtotal - $this->discountTotal + $this->shippingCost;
    }
}
