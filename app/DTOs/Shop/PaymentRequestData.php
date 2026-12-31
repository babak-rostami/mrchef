<?php

namespace App\DTOs\Shop;

/** درخواست ساخت یک پرداخت برای درگاه. amount به «تومان» است؛ تبدیل به ریال کار خودِ درگاهه. */
final readonly class PaymentRequestData
{
    public function __construct(
        public int $orderNumber,
        public int $amount,
        public string $description,
        public string $callbackUrl,
        public ?string $mobile = null,
    ) {}
}
