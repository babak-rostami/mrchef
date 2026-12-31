<?php

namespace App\Services\Shop\Payment;

use App\DTOs\Shop\PaymentRequestData;
use App\DTOs\Shop\PaymentRequestResultData;
use App\DTOs\Shop\PaymentVerificationData;
use App\DTOs\Shop\PaymentVerificationResultData;
use App\Enums\Shop\PaymentGateway;
use App\Exceptions\Shop\PaymentGatewayException;
use App\Support\Shop\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * درگاه زرین‌پال (API نسخه ۴). مبلغ به «ریال» ارسال میشه (Money::toRial)؛ بقیه‌ی برنامه فقط تومان می‌شناسه.
 * Merchant ID فقط از config('shop.gateways.zarinpal') خونده میشه و هیچ‌جا لاگ یا نمایش داده نمیشه.
 */
final class ZarinpalGateway implements PaymentGatewayInterface
{
    private const LIVE_URL = 'https://payment.zarinpal.com';

    private const SANDBOX_URL = 'https://sandbox.zarinpal.com';

    private const CODE_SUCCESS = 100;

    private const CODE_ALREADY_VERIFIED = 101;

    public function gateway(): PaymentGateway
    {
        return PaymentGateway::Zarinpal;
    }

    public function isConfigured(): bool
    {
        return filled($this->merchantId());
    }

    public function requestPayment(PaymentRequestData $data): PaymentRequestResultData
    {
        $json = $this->post('/pg/v4/payment/request.json', [
            'merchant_id' => $this->merchantId(),
            'amount' => Money::toRial($data->amount),
            'callback_url' => $data->callbackUrl,
            'description' => $data->description,
            'metadata' => array_filter([
                'mobile' => $data->mobile,
                'order_id' => (string) $data->orderNumber,
            ]),
        ]);

        $code = $this->numeric(data_get($json, 'data.code'));
        $authority = data_get($json, 'data.authority');

        if ($code !== self::CODE_SUCCESS || ! is_string($authority) || $authority === '') {
            throw new PaymentGatewayException($this->describeError($json), $this->errorCode($json));
        }

        return new PaymentRequestResultData($authority, $this->getRedirectUrl($authority), $code);
    }

    public function verifyPayment(PaymentVerificationData $data): PaymentVerificationResultData
    {
        $json = $this->post('/pg/v4/payment/verify.json', [
            'merchant_id' => $this->merchantId(),
            'amount' => Money::toRial($data->amount),
            'authority' => $data->authority,
        ]);

        $code = $this->numeric(data_get($json, 'data.code'));

        if (in_array($code, [self::CODE_SUCCESS, self::CODE_ALREADY_VERIFIED], true)) {
            $refId = data_get($json, 'data.ref_id');
            $cardPan = data_get($json, 'data.card_pan');

            return new PaymentVerificationResultData(
                success: true,
                alreadyVerified: $code === self::CODE_ALREADY_VERIFIED,
                refId: $refId !== null ? (string) $refId : null,
                cardPan: is_string($cardPan) ? $cardPan : null,
                gatewayCode: $code,
                message: (string) data_get($json, 'data.message', ''),
            );
        }

        $rejectionCode = $this->errorCode($json);

        // نه کد موفق، نه کد خطای مشخص: جواب نامعتبره و باید بعداً دوباره بررسی بشه، نه اینکه پرداخت «رد شده» حساب بشه
        if ($rejectionCode === null) {
            throw new PaymentGatewayException('Zarinpal returned an unrecognised verify response.', retryable: true);
        }

        return new PaymentVerificationResultData(
            success: false,
            alreadyVerified: false,
            refId: null,
            cardPan: null,
            gatewayCode: $rejectionCode,
            message: $this->describeError($json),
        );
    }

    public function getRedirectUrl(string $authority): string
    {
        return $this->baseUrl() . '/pg/StartPay/' . $authority;
    }

    // ───────────── داخلی ─────────────

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws PaymentGatewayException با retryable=true اگه ارتباط برقرار نشد یا درگاه خطای سرور داد
     */
    private function post(string $path, array $payload): array
    {
        try {
            $response = Http::acceptJson()
                ->asJson()
                ->connectTimeout(5)
                ->timeout((int) config('shop.gateways.zarinpal.timeout', 15))
                ->post($this->baseUrl() . $path, $payload);
        } catch (ConnectionException) {
            // عمداً exception اصلی زنجیر نمیشه تا جزئیات درخواست به لاگ نرسه
            throw new PaymentGatewayException('Zarinpal is unreachable.', retryable: true);
        }

        $json = $response->json();

        if ($response->serverError() || ! is_array($json)) {
            throw new PaymentGatewayException(
                "Zarinpal answered with an unusable response (HTTP {$response->status()}).",
                retryable: true
            );
        }

        return $json;
    }

    /** کد خطای درگاه (errors.code، یا data.code وقتی غیر از موفقیته)؛ null = کد خطای مشخصی نیومده */
    private function errorCode(array $json): ?int
    {
        $code = $this->numeric(data_get($json, 'errors.code'));

        if ($code !== null) {
            return $code;
        }

        $dataCode = $this->numeric(data_get($json, 'data.code'));

        return $dataCode !== null && $dataCode !== self::CODE_SUCCESS ? $dataCode : null;
    }

    /** @param array<string, mixed> $json */
    private function describeError(array $json): string
    {
        $message = data_get($json, 'errors.message') ?? data_get($json, 'data.message') ?? 'unknown error';

        return 'Zarinpal error ' . ($this->errorCode($json) ?? '?') . ': ' . (is_string($message) ? $message : 'unknown error');
    }

    private function numeric(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private function merchantId(): ?string
    {
        $merchantId = config('shop.gateways.zarinpal.merchant_id');

        return is_string($merchantId) && $merchantId !== '' ? $merchantId : null;
    }

    private function baseUrl(): string
    {
        return config('shop.gateways.zarinpal.sandbox') ? self::SANDBOX_URL : self::LIVE_URL;
    }
}
