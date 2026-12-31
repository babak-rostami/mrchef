<?php

use App\DTOs\Shop\CartLineData;
use App\DTOs\Shop\CartSummaryData;
use App\DTOs\Shop\OrderTotalsData;
use App\Enums\Shop\CartLineProblem;

function shopTestLine(array $overrides = []): CartLineData
{
    return new CartLineData(...array_merge([
        'cartItemId' => 1,
        'productId' => 1,
        'variantId' => null,
        'productTitle' => 'روغن زیتون',
        'productSlug' => 'olive-oil',
        'variantTitle' => null,
        'options' => [],
        'sku' => null,
        'imagePath' => null,
        'thumbUrl' => 'https://cdn.test/a-thumb.webp',
        'unitRegularPrice' => 100000,
        'unitPrice' => 80000,
        'quantity' => 2,
        'availableStock' => 5,
        'problem' => null,
    ], $overrides));
}

test('a line knows its totals and discount', function () {
    $line = shopTestLine();

    expect($line->lineTotal())->toBe(160000)
        ->and($line->lineRegularTotal())->toBe(200000)
        ->and($line->lineDiscount())->toBe(40000)
        ->and($line->isPurchasable())->toBeTrue()
        ->and($line->problemMessage())->toBeNull();
});

test('a line with a problem is not purchasable and explains why', function () {
    $line = shopTestLine(['problem' => CartLineProblem::InsufficientStock, 'availableStock' => 1]);

    expect($line->isPurchasable())->toBeFalse()
        ->and($line->problemMessage())->toContain('1');
});

test('the summary aggregates every line', function () {
    $summary = new CartSummaryData([
        shopTestLine(),
        shopTestLine(['unitRegularPrice' => 50000, 'unitPrice' => 50000, 'quantity' => 1]),
    ]);

    expect($summary->isEmpty())->toBeFalse()
        ->and($summary->itemsCount())->toBe(3)
        ->and($summary->subtotal())->toBe(250000)
        ->and($summary->discountTotal())->toBe(40000)
        ->and($summary->payableSubtotal())->toBe(210000)
        ->and($summary->hasProblems())->toBeFalse();
});

test('the summary lists the lines that can not be bought', function () {
    $summary = new CartSummaryData([
        shopTestLine(),
        shopTestLine(['productId' => 2, 'problem' => CartLineProblem::Unavailable]),
    ]);

    expect($summary->hasProblems())->toBeTrue()
        ->and($summary->problems())->toHaveCount(1)
        ->and($summary->problems()[0]->productId)->toBe(2);
});

test('an empty summary has zero totals', function () {
    $summary = new CartSummaryData([]);

    expect($summary->isEmpty())->toBeTrue()
        ->and($summary->subtotal())->toBe(0)
        ->and($summary->payableSubtotal())->toBe(0);
});

test('the order total is subtotal minus discount plus shipping', function () {
    expect((new OrderTotalsData(subtotal: 400000, discountTotal: 100000, shippingCost: 40000))->total())->toBe(340000);
});
