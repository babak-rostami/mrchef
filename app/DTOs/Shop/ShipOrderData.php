<?php

namespace App\DTOs\Shop;

/** ثبت ارسال سفارش؛ شماره رهگیری اختیاریه. */
final readonly class ShipOrderData
{
    public function __construct(public ?string $trackingCode = null) {}
}
