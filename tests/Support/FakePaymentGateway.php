<?php

namespace Tests\Support;

use App\DTOs\Shop\PaymentRequestData;
use App\DTOs\Shop\PaymentRequestResultData;
use App\DTOs\Shop\PaymentVerificationData;
use App\DTOs\Shop\PaymentVerificationResultData;
use App\Enums\Shop\PaymentGateway;
use App\Exceptions\Shop\PaymentGatewayException;
use App\Services\Shop\Payment\PaymentGatewayInterface;
use App\Services\Shop\Payment\ZarinpalGateway;

/**
 * درگاهِ جعلی برای تست PaymentService بدون هیچ تماس شبکه‌ای. با install() جای ZarinpalGateway توی Container می‌شینه.
 */
final class FakePaymentGateway implements PaymentGatewayInterface
{
    /** @var list<PaymentRequestData> */
    public array $requests = [];

    /** @var list<PaymentVerificationData> */
    public array $verifications = [];

    public bool $failRequest = false;

    public bool $unreachable = false;

    public ?PaymentVerificationResultData $verificationResult = null;

    private int $issued = 0;

    public static function install(): self
    {
        $fake = new self();
        app()->instance(ZarinpalGateway::class, $fake);

        return $fake;
    }

    public static function success(string $refId = '123456'): PaymentVerificationResultData
    {
        return new PaymentVerificationResultData(true, false, $refId, '502229******5995', 100, 'Verified');
    }

    public static function rejected(int $code = -51): PaymentVerificationResultData
    {
        return new PaymentVerificationResultData(false, false, null, null, $code, 'rejected by gateway');
    }

    public function gateway(): PaymentGateway
    {
        return PaymentGateway::Zarinpal;
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function requestPayment(PaymentRequestData $data): PaymentRequestResultData
    {
        $this->requests[] = $data;

        if ($this->failRequest) {
            throw new PaymentGatewayException('request rejected', gatewayCode: -9);
        }

        $authority = 'A' . str_pad((string) ++$this->issued, 35, '0', STR_PAD_LEFT);

        return new PaymentRequestResultData($authority, $this->getRedirectUrl($authority), 100);
    }

    public function verifyPayment(PaymentVerificationData $data): PaymentVerificationResultData
    {
        $this->verifications[] = $data;

        if ($this->unreachable) {
            throw new PaymentGatewayException('gateway unreachable', retryable: true);
        }

        return $this->verificationResult ?? self::success();
    }

    public function getRedirectUrl(string $authority): string
    {
        return 'https://gateway.test/pay/' . $authority;
    }
}
