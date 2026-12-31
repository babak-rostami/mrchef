<?php

namespace App\Services\Shop\Payment;

use App\DTOs\Shop\PaymentRequestData;
use App\DTOs\Shop\PaymentRequestResultData;
use App\DTOs\Shop\PaymentVerificationData;
use App\DTOs\Shop\PaymentVerificationResultData;
use App\Enums\Shop\PaymentGateway;
use App\Exceptions\Shop\PaymentGatewayException;

/**
 * قرارداد مشترک درگاه‌های پرداخت (Strategy). منطق سفارش و پرداخت فقط با همین Interface حرف می‌زنه؛
 * درگاه جدید = یک کلاس جدید که این Interface رو پیاده کنه + ثبت توی PaymentGatewayFactory.
 */
interface PaymentGatewayInterface
{
    public function gateway(): PaymentGateway;

    /** تنظیمات محیطی لازم (مثل Merchant ID) کامله؟ */
    public function isConfigured(): bool;

    /** @throws PaymentGatewayException */
    public function requestPayment(PaymentRequestData $data): PaymentRequestResultData;

    /**
     * @throws PaymentGatewayException فقط برای خطای فنی/ارتباطی؛ رد شدن پرداخت توسط درگاه
     *                                 با success=false برمی‌گرده
     */
    public function verifyPayment(PaymentVerificationData $data): PaymentVerificationResultData;

    /** آدرس صفحه‌ی پرداخت درگاه برای هدایت مشتری */
    public function getRedirectUrl(string $authority): string;
}
