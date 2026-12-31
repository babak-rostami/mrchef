<?php

use App\Enums\Shop\ShopSettingKey;

test('raw values are cast to the declared type and a missing value falls back to the default', function () {
    expect(ShopSettingKey::ShippingCost->cast('45000'))->toBe(45000)
        ->and(ShopSettingKey::ShopEnabled->cast('1'))->toBeTrue()
        ->and(ShopSettingKey::ShopEnabled->cast('0'))->toBeFalse()
        ->and(ShopSettingKey::StoreName->cast('فروشگاه من'))->toBe('فروشگاه من')
        ->and(ShopSettingKey::ShippingCost->cast(null))->toBe(0)
        ->and(ShopSettingKey::ShopEnabled->cast(null))->toBeTrue();
});

test('every key survives a serialize and cast round trip', function () {
    foreach (ShopSettingKey::cases() as $key) {
        expect($key->cast($key->serialize($key->default())))->toBe($key->default());
    }
});

test('every key has a label', function () {
    foreach (ShopSettingKey::cases() as $key) {
        expect($key->label())->toBeString()->not->toBeEmpty();
    }
});
