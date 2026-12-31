<?php

namespace App\DTOs\Shop;

/** درخواست تأیید (Verify) یک پرداخت. amount به «تومان» است. */
final readonly class PaymentVerificationData
{
    public function __construct(
        public string $authority,
        public int $amount,
    ) {}
}
