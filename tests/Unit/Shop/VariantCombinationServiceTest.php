<?php

use App\Services\Shop\VariantCombinationService;

test('the combination key does not depend on the input order', function () {
    $service = new VariantCombinationService();

    expect($service->keyFor([2 => 7, 1 => 3]))->toBe('1:3-2:7')
        ->and($service->keyFor([1 => 3, 2 => 7]))->toBe('1:3-2:7');
});

test('generate returns every combination of the chosen values', function () {
    $combinations = (new VariantCombinationService())->generate([
        1 => [10, 11, 12],   // حجم
        2 => [20, 21],       // بسته‌بندی
    ]);

    expect($combinations)->toHaveCount(6);

    $keys = array_map(fn (array $combination) => (new VariantCombinationService())->keyFor($combination), $combinations);

    expect(array_unique($keys))->toHaveCount(6);

    foreach ($combinations as $combination) {
        expect($combination)->toHaveKeys([1, 2]);
    }
});

test('an attribute without chosen values is ignored', function () {
    $combinations = (new VariantCombinationService())->generate([1 => [10, 11], 2 => []]);

    expect($combinations)->toBe([[1 => 10], [1 => 11]]);
});

test('duplicate values do not create duplicate combinations', function () {
    expect((new VariantCombinationService())->generate([1 => [10, 10, 11]]))->toHaveCount(2);
});

test('nothing selected means no combinations', function () {
    expect((new VariantCombinationService())->generate([]))->toBe([])
        ->and((new VariantCombinationService())->generate([1 => []]))->toBe([]);
});
