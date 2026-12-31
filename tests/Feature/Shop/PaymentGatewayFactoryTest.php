<?php

use App\Enums\Shop\PaymentGateway;
use App\Enums\Shop\ShopSettingKey;
use App\Services\Shop\Payment\PaymentGatewayFactory;
use App\Services\Shop\Payment\PaymentGatewayInterface;
use App\Services\Shop\Payment\ZarinpalGateway;
use App\Services\Shop\PaymentService;
use App\Services\Shop\ShopSettings;

test('every gateway in the enum has an implementation that reports its own identity', function () {
    $factory = app(PaymentGatewayFactory::class);

    foreach (PaymentGateway::cases() as $gateway) {
        $driver = $factory->make($gateway);

        expect($driver)->toBeInstanceOf(PaymentGatewayInterface::class)
            ->and($driver->gateway())->toBe($gateway)
            ->and($gateway->label())->toBeString()->not->toBeEmpty()
            ->and($gateway->enabledSetting())->toBeInstanceOf(ShopSettingKey::class);
    }
});

test('zarinpal is created by the factory', function () {
    expect(app(PaymentGatewayFactory::class)->make(PaymentGateway::Zarinpal))->toBeInstanceOf(ZarinpalGateway::class);
});

test('a gateway is available only when enabled by the admin and configured in the environment', function () {
    $factory = app(PaymentGatewayFactory::class);
    $settings = app(ShopSettings::class);

    config(['shop.gateways.zarinpal.merchant_id' => null]);
    expect($factory->available())->toBe([]);

    config(['shop.gateways.zarinpal.merchant_id' => 'merchant-test-id']);
    expect($factory->available())->toBe([PaymentGateway::Zarinpal])
        ->and(app(PaymentService::class)->defaultGateway())->toBe(PaymentGateway::Zarinpal);

    $settings->set(ShopSettingKey::ZarinpalEnabled, false);
    expect($factory->available())->toBe([])
        ->and(app(PaymentService::class)->defaultGateway())->toBeNull();
});
