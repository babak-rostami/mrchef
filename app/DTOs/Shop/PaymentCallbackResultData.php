<?php

namespace App\DTOs\Shop;

use App\Enums\Shop\PaymentOutcome;
use App\Models\Shop\Order;

/** چیزی که صفحه‌ی نتیجه‌ی پرداخت برای نمایش لازم داره. */
final readonly class PaymentCallbackResultData
{
    public function __construct(
        public PaymentOutcome $outcome,
        public ?Order $order = null,
        public ?string $refId = null,
    ) {}
}
