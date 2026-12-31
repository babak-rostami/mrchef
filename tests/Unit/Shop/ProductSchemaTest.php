<?php

use App\DTOs\Shop\ProductPageData;
use App\DTOs\Shop\ProductVariantOptionData;
use App\Models\Shop\Product;
use App\Models\Shop\ProductImage;
use App\Support\Schema\ProductSchema;

// آدرس عمومی عکس‌ها از دیسک ftp میاد؛ بدون این تنظیم Storage برای ساخت URL خطا میده
beforeEach(fn () => config(['filesystems.disks.ftp.url' => 'https://cdn.test/files']));

/** صفحه‌ی محصول بدون دیتابیس (رابطه‌ی عکس دستی ست میشه تا lazy-load اتفاق نیفته) */
function shopSchemaPage(array $overrides = []): ProductPageData
{
    $product = new Product([
        'title' => 'روغن زیتون فرابکر',
        'slug' => 'extra-olive-oil',
        'sku' => 'OIL-1',
        'short_description' => '<b>روغن</b> طبیعی',
        'description' => '<p>توضیحات   کامل</p>',
    ]);
    $product->setRelation('mainImage', null);

    return new ProductPageData(...array_merge([
        'product' => $product,
        'gallery' => [new ProductImage(['image' => 'shop/a.webp']), new ProductImage(['image' => 'shop/b.webp'])],
        'optionGroups' => [],
        'variants' => [],
        'infoAttributes' => [],
        'minPrice' => 250000,
        'maxPrice' => 250000,
        'regularPrice' => 250000,
        'discountPercent' => 0,
        'available' => 5,
        'preselectedVariantId' => null,
    ], $overrides));
}

function shopSchemaVariant(int $id, int $price): ProductVariantOptionData
{
    return new ProductVariantOptionData($id, [1 => $id], $price, $price, 0, 5, null, null);
}

test('builds the schema.org Product basics', function () {
    $schema = ProductSchema::build(shopSchemaPage(), 'https://example.test/shop/products/extra-olive-oil');

    expect($schema)->toMatchArray([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => 'روغن زیتون فرابکر',
        'url' => 'https://example.test/shop/products/extra-olive-oil',
        'sku' => 'OIL-1',
    ])->and($schema['image'])->toHaveCount(2);
});

test('the description is plain text with collapsed spaces, short description first', function () {
    expect(ProductSchema::build(shopSchemaPage(), 'u')['description'])->toBe('روغن طبیعی');

    $noShort = shopSchemaPage(['product' => tap(new Product(['title' => 'x', 'description' => '<p>توضیحات   کامل</p>']))->setRelation('mainImage', null)]);

    expect(ProductSchema::build($noShort, 'u')['description'])->toBe('توضیحات کامل');
});

test('a long description is cut to 300 characters', function () {
    $page = shopSchemaPage(['product' => tap(new Product(['title' => 'x', 'description' => str_repeat('ا', 1000)]))->setRelation('mainImage', null)]);

    expect(mb_strlen(ProductSchema::build($page, 'u')['description']))->toBeLessThanOrEqual(301);
});

test('the sku is left out when the product has none', function () {
    $product = tap(new Product(['title' => 'x']))->setRelation('mainImage', null);

    expect(ProductSchema::build(shopSchemaPage(['product' => $product]), 'u'))->not->toHaveKey('sku');
});

test('a single price becomes an Offer in rial, because ISO 4217 has no toman', function () {
    $offers = ProductSchema::build(shopSchemaPage(), 'https://example.test/p')['offers'];

    expect($offers)->toMatchArray([
        '@type' => 'Offer',
        'priceCurrency' => 'IRR',
        'price' => 2500000,
        'availability' => 'https://schema.org/InStock',
        'url' => 'https://example.test/p',
    ]);
});

test('a price range becomes an AggregateOffer with the number of variants', function () {
    $page = shopSchemaPage([
        'variants' => [shopSchemaVariant(1, 250000), shopSchemaVariant(2, 900000)],
        'minPrice' => 250000,
        'maxPrice' => 900000,
    ]);

    expect(ProductSchema::build($page, 'u')['offers'])->toMatchArray([
        '@type' => 'AggregateOffer',
        'priceCurrency' => 'IRR',
        'lowPrice' => 2500000,
        'highPrice' => 9000000,
        'offerCount' => 2,
    ]);
});

test('a sold out product is marked OutOfStock', function () {
    $offers = ProductSchema::build(shopSchemaPage(['available' => 0]), 'u')['offers'];

    expect($offers['availability'])->toBe('https://schema.org/OutOfStock');
});

test('a product without any price has no offer at all', function () {
    $page = shopSchemaPage(['minPrice' => 0, 'maxPrice' => 0, 'regularPrice' => 0, 'available' => 0]);

    expect(ProductSchema::build($page, 'u'))->not->toHaveKey('offers');
});

test('without a gallery the default image is used', function () {
    $schema = ProductSchema::build(shopSchemaPage(['gallery' => []]), 'u');

    expect($schema['image'])->toHaveCount(1)->and($schema['image'][0])->toContain('default-');
});
