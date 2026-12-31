<?php

use App\DTOs\Shop\PaymentRequestData;
use App\DTOs\Shop\PaymentVerificationData;
use App\Exceptions\Shop\PaymentGatewayException;
use App\Services\Shop\Payment\ZarinpalGateway;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const ZARINPAL_TEST_MERCHANT = 'merchant-test-id-0000';
const ZARINPAL_TEST_AUTHORITY = 'A00000000000000000000000000000abcdef';

beforeEach(function () {
    config([
        'shop.gateways.zarinpal.merchant_id' => ZARINPAL_TEST_MERCHANT,
        'shop.gateways.zarinpal.sandbox' => false,
        'shop.currency.rial_multiplier' => 10,
    ]);
});

function zarinpalRequestData(): PaymentRequestData
{
    return new PaymentRequestData(
        orderNumber: 1025,
        amount: 250000,
        description: 'پرداخت سفارش شماره 1025',
        callbackUrl: 'https://shop.test/shop/payment/callback/zarinpal',
        mobile: '09123456789',
    );
}

function zarinpalRequestSuccess(): array
{
    return [
        'data' => ['code' => 100, 'message' => 'Success', 'authority' => ZARINPAL_TEST_AUTHORITY, 'fee_type' => 'Merchant', 'fee' => 100],
        'errors' => [],
    ];
}

test('a payment request sends the amount in rial and returns the authority and the redirect url', function () {
    Http::fake(['payment.zarinpal.com/*' => Http::response(zarinpalRequestSuccess())]);

    $result = (new ZarinpalGateway())->requestPayment(zarinpalRequestData());

    expect($result->authority)->toBe(ZARINPAL_TEST_AUTHORITY)
        ->and($result->redirectUrl)->toBe('https://payment.zarinpal.com/pg/StartPay/' . ZARINPAL_TEST_AUTHORITY)
        ->and($result->gatewayCode)->toBe(100);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://payment.zarinpal.com/pg/v4/payment/request.json'
        && $request['merchant_id'] === ZARINPAL_TEST_MERCHANT
        && $request['amount'] === 2500000
        && $request['callback_url'] === 'https://shop.test/shop/payment/callback/zarinpal'
        && $request['description'] === 'پرداخت سفارش شماره 1025'
        && $request['metadata']['mobile'] === '09123456789'
        && $request['metadata']['order_id'] === '1025');
});

test('sandbox mode uses the sandbox hosts for the request and for the redirect', function () {
    config(['shop.gateways.zarinpal.sandbox' => true]);
    Http::fake(['sandbox.zarinpal.com/*' => Http::response(zarinpalRequestSuccess())]);

    $result = (new ZarinpalGateway())->requestPayment(zarinpalRequestData());

    expect($result->redirectUrl)->toStartWith('https://sandbox.zarinpal.com/pg/StartPay/');

    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://sandbox.zarinpal.com/pg/v4/payment/request.json'));
});

test('a request rejected by the gateway fails for good, with the gateway code and without leaking secrets', function () {
    Http::fake(['payment.zarinpal.com/*' => Http::response([
        'data' => [],
        'errors' => ['code' => -9, 'message' => 'Validation error', 'validations' => []],
    ], 400)]);

    try {
        (new ZarinpalGateway())->requestPayment(zarinpalRequestData());
        $this->fail('expected a gateway exception');
    } catch (PaymentGatewayException $e) {
        expect($e->gatewayCode)->toBe(-9)
            ->and($e->retryable)->toBeFalse()
            ->and($e->getMessage())->toContain('-9')
            ->and($e->getMessage())->not->toContain(ZARINPAL_TEST_MERCHANT);
    }
});

test('a connection failure is retryable and the exception carries nothing from the original request', function () {
    Http::fake(fn () => throw new ConnectionException('cURL error 28 for https://payment.zarinpal.com with ' . ZARINPAL_TEST_MERCHANT));

    try {
        (new ZarinpalGateway())->requestPayment(zarinpalRequestData());
        $this->fail('expected a gateway exception');
    } catch (PaymentGatewayException $e) {
        expect($e->retryable)->toBeTrue()
            ->and($e->getMessage())->not->toContain(ZARINPAL_TEST_MERCHANT)
            ->and($e->getPrevious())->toBeNull();
    }
});

test('a server error or a non-json answer is retryable', function ($response) {
    Http::fake(['payment.zarinpal.com/*' => $response]);

    expect(fn () => (new ZarinpalGateway())->verifyPayment(new PaymentVerificationData(ZARINPAL_TEST_AUTHORITY, 250000)))
        ->toThrow(fn (PaymentGatewayException $e) => expect($e->retryable)->toBeTrue());
})->with([
    'http 500' => fn () => Http::response(['data' => [], 'errors' => []], 500),
    'html page' => fn () => Http::response('<html>Bad gateway</html>', 200),
]);

test('verify accepts code 100 and returns the reference id and the masked card', function () {
    Http::fake(['payment.zarinpal.com/*' => Http::response([
        'data' => ['code' => 100, 'message' => 'Verified', 'card_hash' => 'abc', 'card_pan' => '502229******5995', 'ref_id' => 201, 'fee_type' => 'Merchant', 'fee' => 1000],
        'errors' => [],
    ])]);

    $result = (new ZarinpalGateway())->verifyPayment(new PaymentVerificationData(ZARINPAL_TEST_AUTHORITY, 250000));

    expect($result->success)->toBeTrue()
        ->and($result->alreadyVerified)->toBeFalse()
        ->and($result->refId)->toBe('201')
        ->and($result->cardPan)->toBe('502229******5995')
        ->and($result->gatewayCode)->toBe(100);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://payment.zarinpal.com/pg/v4/payment/verify.json'
        && $request['merchant_id'] === ZARINPAL_TEST_MERCHANT
        && $request['amount'] === 2500000
        && $request['authority'] === ZARINPAL_TEST_AUTHORITY);
});

test('verify treats code 101 as a successful, already verified payment', function () {
    Http::fake(['payment.zarinpal.com/*' => Http::response([
        'data' => ['code' => 101, 'message' => 'Verified', 'card_pan' => '502229******5995', 'ref_id' => 201],
        'errors' => [],
    ])]);

    $result = (new ZarinpalGateway())->verifyPayment(new PaymentVerificationData(ZARINPAL_TEST_AUTHORITY, 250000));

    expect($result->success)->toBeTrue()
        ->and($result->alreadyVerified)->toBeTrue()
        ->and($result->refId)->toBe('201');
});

test('verify reports a payment the gateway did not confirm as a definite rejection', function () {
    Http::fake(['payment.zarinpal.com/*' => Http::response([
        'data' => [],
        'errors' => ['code' => -51, 'message' => 'Session is not valid, session is not active paid try'],
    ])]);

    $result = (new ZarinpalGateway())->verifyPayment(new PaymentVerificationData(ZARINPAL_TEST_AUTHORITY, 250000));

    expect($result->success)->toBeFalse()
        ->and($result->gatewayCode)->toBe(-51)
        ->and($result->refId)->toBeNull()
        ->and($result->message)->toContain('-51');
});

test('an unrecognised verify answer is never treated as a rejection', function () {
    Http::fake(['payment.zarinpal.com/*' => Http::response(['foo' => 'bar'])]);

    expect(fn () => (new ZarinpalGateway())->verifyPayment(new PaymentVerificationData(ZARINPAL_TEST_AUTHORITY, 250000)))
        ->toThrow(fn (PaymentGatewayException $e) => expect($e->retryable)->toBeTrue());
});

test('the gateway is configured only when a merchant id exists', function () {
    expect((new ZarinpalGateway())->isConfigured())->toBeTrue();

    config(['shop.gateways.zarinpal.merchant_id' => null]);
    expect((new ZarinpalGateway())->isConfigured())->toBeFalse();

    config(['shop.gateways.zarinpal.merchant_id' => '']);
    expect((new ZarinpalGateway())->isConfigured())->toBeFalse();
});
