<?php

namespace App\Exceptions\Shop;

use RuntimeException;

/**
 * خطای فنی در ارتباط با درگاه یا رد شدن درخواست توسط درگاه. پیامش هیچ‌وقت شامل Merchant ID یا آدرس
 * درخواست نیست، پس لاگ کردنش امنه. به کاربر نشون داده نمیشه (PaymentService پیام فارسی جداگانه میده).
 */
class PaymentGatewayException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $gatewayCode = null,
        /** خطای موقتی (قطعی شبکه، ۵۰۰ درگاه): ارزش تلاش دوباره داره */
        public readonly bool $retryable = false,
    ) {
        parent::__construct($message);
    }
}
