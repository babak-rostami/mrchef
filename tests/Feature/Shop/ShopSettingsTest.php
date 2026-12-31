<?php

use App\Enums\Shop\ShopSettingKey;
use App\Services\Shop\ShopSettings;
use Illuminate\Support\Facades\DB;

test('keys that were never saved fall back to their defaults', function () {
    $settings = app(ShopSettings::class);

    expect($settings->int(ShopSettingKey::ShippingCost))->toBe(0)
        ->and($settings->bool(ShopSettingKey::ShopEnabled))->toBeTrue()
        ->and($settings->bool(ShopSettingKey::FreeShippingEnabled))->toBeFalse()
        ->and($settings->string(ShopSettingKey::StoreName))->toBe(ShopSettingKey::StoreName->default());
});

test('a saved value is returned typed and replaces the cached one', function () {
    $settings = app(ShopSettings::class);

    expect($settings->int(ShopSettingKey::ShippingCost))->toBe(0); // مقدار پیش‌فرض کش میشه

    $settings->set(ShopSettingKey::ShippingCost, 45000);
    expect($settings->int(ShopSettingKey::ShippingCost))->toBe(45000);

    $settings->set(ShopSettingKey::ShippingCost, 50000);
    expect($settings->int(ShopSettingKey::ShippingCost))->toBe(50000)
        ->and(DB::table('shop_settings')->where('key', 'shipping_cost')->count())->toBe(1);
});

test('booleans survive a round trip', function () {
    $settings = app(ShopSettings::class);

    $settings->set(ShopSettingKey::FreeShippingEnabled, true);
    expect($settings->bool(ShopSettingKey::FreeShippingEnabled))->toBeTrue();

    $settings->set(ShopSettingKey::FreeShippingEnabled, false);
    expect($settings->bool(ShopSettingKey::FreeShippingEnabled))->toBeFalse();
});
