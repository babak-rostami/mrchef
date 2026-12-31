<?php

use App\DTOs\Shop\ProductOptionGroupData;
use App\DTOs\Shop\ProductPageData;
use App\DTOs\Shop\ProductVariantOptionData;
use App\Enums\Shop\ProductSort;
use App\Models\Shop\Product;

test('every sort has a persian label and a unique url value', function () {
    $values = ProductSort::values();

    expect($values)->toHaveCount(count(ProductSort::cases()))->and(array_unique($values))->toBe($values);

    foreach (ProductSort::cases() as $sort) {
        expect($sort->label())->not->toBe('')->and(ProductSort::tryFrom($sort->value))->toBe($sort);
    }
});

test('an unknown sort value is not a sort', function () {
    expect(ProductSort::tryFrom('hacked'))->toBeNull()->and(ProductSort::tryFrom(''))->toBeNull();
});

test('each sort orders by the column its label promises', function (ProductSort $sort, string $expectedSql) {
    $sql = $sort->apply(Product::query())->toSql();

    expect($sql)->toContain($expectedSql);
})->with([
    'newest' => [ProductSort::Newest, 'order by "created_at" desc'],
    'popular' => [ProductSort::Popular, 'order by "sales_count" desc'],
    'cheapest' => [ProductSort::PriceAsc, 'order by "min_price" asc'],
    'most expensive' => [ProductSort::PriceDesc, 'order by "min_price" desc'],
]);

test('the page data exposes what the selector script reads', function () {
    $variant = new ProductVariantOptionData(7, [1 => 11], 150000, 200000, 25, 4, 'https://img.test/a.webp', 'SKU-7');
    $group = new ProductOptionGroupData(1, 'حجم', [['id' => 11, 'value' => '500ml']]);

    $page = new ProductPageData(
        product: new Product(),
        gallery: [],
        optionGroups: [$group],
        variants: [$variant],
        infoAttributes: [],
        minPrice: 150000,
        maxPrice: 150000,
        regularPrice: 200000,
        discountPercent: 25,
        available: 4,
        preselectedVariantId: 7,
    );

    expect($page->selectorConfig(20))->toBe([
        'groups' => [['id' => 1, 'name' => 'حجم', 'values' => [['id' => 11, 'value' => '500ml']]]],
        'variants' => [[
            'id' => 7,
            'options' => [1 => 11],
            'price' => 150000,
            'regular' => 200000,
            'discount' => 25,
            'available' => 4,
            'image' => 'https://img.test/a.webp',
            'sku' => 'SKU-7',
        ]],
        'selected' => 7,
        'simple' => ['available' => 4, 'price' => 150000, 'regular' => 200000, 'discount' => 25],
        'maxQuantity' => 20,
    ])->and($page->hasVariants())->toBeTrue()->and($page->inStock())->toBeTrue()->and($page->hasPriceRange())->toBeFalse();
});
