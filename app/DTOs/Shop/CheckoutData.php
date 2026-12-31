<?php

namespace App\DTOs\Shop;

/** اطلاعاتی که مشتری توی فرم تسویه حساب پر می‌کنه. */
final readonly class CheckoutData
{
    public function __construct(
        public string $checkoutToken,
        public string $recipientName,
        public string $recipientMobile,
        public string $address,
        public ?string $postalCode = null,
        public ?string $customerNote = null,
    ) {}
}
