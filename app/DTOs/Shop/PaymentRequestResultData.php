<?php

namespace App\DTOs\Shop;

/** نتیجه‌ی موفق درخواست پرداخت: شناسه‌ی درگاه (authority) و آدرسی که مشتری باید بهش هدایت بشه. */
final readonly class PaymentRequestResultData
{
    public function __construct(
        public string $authority,
        public string $redirectUrl,
        public ?int $gatewayCode = null,
    ) {}
}
