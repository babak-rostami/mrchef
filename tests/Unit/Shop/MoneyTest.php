<?php

use App\Support\Shop\Money;

test('toman converts to rial and back using the configured multiplier', function () {
    config(['shop.currency.rial_multiplier' => 10]);

    expect(Money::toRial(25000))->toBe(250000)
        ->and(Money::toToman(250000))->toBe(25000)
        ->and(Money::toToman(Money::toRial(1234567)))->toBe(1234567);
});

test('amounts are formatted with thousands separators and the currency label', function () {
    expect(Money::format(1250000))->toBe('1,250,000')
        ->and(Money::formatWithLabel(450000))->toBe('450,000 ' . config('shop.currency.label'));
});
