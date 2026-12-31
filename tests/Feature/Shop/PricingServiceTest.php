<?php

use App\DTOs\Shop\CartLineData;
use App\DTOs\Shop\CartSummaryData;
use App\Enums\Shop\ShopSettingKey;
use App\Services\Shop\PricingService;
use App\Services\Shop\ShopSettings;

test('the sale price applies only when it is positive and lower than the regular price', function () {
    $pricing = app(PricingService::class);

    expect($pricing->finalPrice(250000, 230000))->toBe(230000)
        ->and($pricing->finalPrice(250000, null))->toBe(250000)
        ->and($pricing->finalPrice(250000, 0))->toBe(250000)
        ->and($pricing->finalPrice(250000, 250000))->toBe(250000)
        ->and($pricing->finalPrice(250000, 300000))->toBe(250000)
        ->and($pricing->hasDiscount(250000, 230000))->toBeTrue()
        ->and($pricing->hasDiscount(250000, 250000))->toBeFalse();
});

test('the discount percent is calculated from the regular and final price', function () {
    $pricing = app(PricingService::class);

    expect($pricing->discountPercent(250000, 230000))->toBe(8)
        ->and($pricing->discountPercent(200000, 100000))->toBe(50)
        ->and($pricing->discountPercent(250000, 250000))->toBe(0)
        ->and($pricing->discountPercent(0, 0))->toBe(0);
});

test('shipping uses the configured cost and becomes free at the threshold', function () {
    $settings = app(ShopSettings::class);
    $pricing = app(PricingService::class);

    expect($pricing->shippingCost(300000))->toBe(0); // هزینه‌ی پیش‌فرض صفر است

    $settings->set(ShopSettingKey::ShippingCost, 40000);
    expect($pricing->shippingCost(300000))->toBe(40000);

    $settings->set(ShopSettingKey::FreeShippingEnabled, true);
    $settings->set(ShopSettingKey::FreeShippingThreshold, 500000);

    expect($pricing->shippingCost(499999))->toBe(40000)
        ->and($pricing->shippingCost(500000))->toBe(0)
        ->and($pricing->shippingCost(0))->toBe(0);
});

test('free shipping is ignored while the option is switched off', function () {
    $settings = app(ShopSettings::class);

    $settings->set(ShopSettingKey::ShippingCost, 40000);
    $settings->set(ShopSettingKey::FreeShippingEnabled, false);
    $settings->set(ShopSettingKey::FreeShippingThreshold, 1000);

    expect(app(PricingService::class)->shippingCost(900000))->toBe(40000);
});

test('totals combine the cart amounts with the shipping cost', function () {
    app(ShopSettings::class)->set(ShopSettingKey::ShippingCost, 40000);

    $summary = new CartSummaryData([
        new CartLineData(
            cartItemId: 1, productId: 1, variantId: null, productTitle: 'روغن زیتون', productSlug: 'olive-oil',
            variantTitle: null, options: [], sku: null, imagePath: null, thumbUrl: 'https://cdn.test/a.webp',
            unitRegularPrice: 100000, unitPrice: 80000, quantity: 2, availableStock: 5,
        ),
    ]);

    $totals = app(PricingService::class)->totals($summary);

    expect($totals->subtotal)->toBe(200000)
        ->and($totals->discountTotal)->toBe(40000)
        ->and($totals->shippingCost)->toBe(40000)
        ->and($totals->total())->toBe(200000);
});
