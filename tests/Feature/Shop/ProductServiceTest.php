<?php

use App\DTOs\Shop\InfoAttributeData;
use App\DTOs\Shop\ProductData;
use App\DTOs\Shop\VariantData;
use App\DTOs\Shop\VariantGenerationData;
use App\Enums\Shop\AttributeType;
use App\Enums\Shop\InventoryChangeType;
use App\Enums\Shop\ProductStatus;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Attribute;
use App\Models\Shop\AttributeValue;
use App\Models\Shop\Category;
use App\Models\Shop\InventoryLog;
use App\Models\Shop\Product;
use App\Models\Shop\ProductAttribute;
use App\Models\Shop\ProductImage;
use App\Models\Shop\Variant;
use App\Models\User;
use App\Services\Shop\InventoryService;
use App\Services\Shop\ProductService;
use Tests\Support\Shop;

function shopProductData(array $overrides = []): ProductData
{
    return new ProductData(...array_merge([
        'title' => 'روغن زیتون فرابکر',
        'slug' => 'extra-virgin-olive-oil',
        'shortDescription' => 'روغن زیتون طبیعی',
        'description' => null,
        'status' => ProductStatus::Published,
        'hasVariants' => false,
        'price' => 250000,
        'salePrice' => null,
        'stock' => 10,
        'sku' => null,
        'seoTitle' => null,
        'seoDescription' => null,
        'categoryIds' => [],
    ], $overrides));
}

/** @return array{0: Attribute, 1: array<string, AttributeValue>} ویژگی با مقدارهاش، با کلید = متن مقدار */
function shopAttribute(string $name, array $values, AttributeType $type = AttributeType::Variant): array
{
    $attribute = Attribute::factory()->create(['name' => $name, 'type' => $type]);
    $created = [];

    foreach ($values as $value) {
        $created[$value] = AttributeValue::factory()->create(['attribute_id' => $attribute->id, 'value' => $value]);
    }

    return [$attribute, $created];
}

function shopVariantProduct(): Product
{
    return Product::factory()->withVariants()->create();
}

// ───────────── ساخت و ویرایش ─────────────

test('creating a simple product stores it, attaches categories and logs the initial stock', function () {
    $admin = User::factory()->admin()->create();
    $categories = Category::factory()->count(2)->create();

    $product = app(ProductService::class)->create(
        shopProductData(['categoryIds' => $categories->pluck('id')->all()]),
        $admin->id
    );

    $log = InventoryLog::sole();

    expect($product->title)->toBe('روغن زیتون فرابکر')
        ->and($product->status)->toBe(ProductStatus::Published)
        ->and($product->price)->toBe(250000)
        ->and($product->stock)->toBe(10)
        ->and($product->categories)->toHaveCount(2)
        ->and($log->quantity_change)->toBe(10)
        ->and($log->stock_after)->toBe(10)
        ->and($log->type)->toBe(InventoryChangeType::Adjustment)
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->product_id)->toBe($product->id);
});

test('the summary columns follow the price, the sale price and the stock', function () {
    $product = app(ProductService::class)->create(shopProductData(['price' => 250000, 'salePrice' => 200000]));

    expect($product->min_price)->toBe(200000)
        ->and($product->min_regular_price)->toBe(250000)
        ->and($product->in_stock)->toBeTrue()
        ->and($product->discount_percent)->toBe(20);

    $soldOut = app(ProductService::class)->create(shopProductData(['slug' => 'sold-out', 'stock' => 0]));

    expect($soldOut->in_stock)->toBeFalse();
});

test('a product with variants never keeps its own price, sale price, sku or stock log', function () {
    $product = app(ProductService::class)->create(shopProductData([
        'hasVariants' => true, 'price' => 250000, 'salePrice' => 200000, 'sku' => 'SKU-1', 'stock' => 10,
    ]));

    expect($product->has_variants)->toBeTrue()
        ->and($product->price)->toBeNull()
        ->and($product->sale_price)->toBeNull()
        ->and($product->sku)->toBeNull()
        ->and($product->min_price)->toBeNull()
        ->and($product->in_stock)->toBeFalse()
        ->and(InventoryLog::count())->toBe(0);
});

test('updating a product changes its data, categories and logs only a real stock change', function () {
    $service = app(ProductService::class);
    $product = $service->create(shopProductData(['categoryIds' => [Category::factory()->create()->id]]));
    $newCategory = Category::factory()->create();

    $service->update($product, shopProductData([
        'title' => 'عنوان جدید',
        'slug' => 'new-slug-here',
        'price' => 300000,
        'stock' => 7,
        'categoryIds' => [$newCategory->id],
    ]));

    $fresh = $product->fresh();

    expect($fresh->title)->toBe('عنوان جدید')
        ->and($fresh->slug)->toBe('new-slug-here')
        ->and($fresh->price)->toBe(300000)
        ->and($fresh->stock)->toBe(7)
        ->and($fresh->min_price)->toBe(300000)
        ->and($fresh->categories->pluck('id')->all())->toBe([$newCategory->id])
        ->and(InventoryLog::count())->toBe(2)
        ->and(InventoryLog::latest('id')->first()->quantity_change)->toBe(-3);

    // موجودی بدون تغییر: لاگ جدید نمی‌خوره
    $service->update($fresh, shopProductData(['title' => 'باز هم عنوان', 'slug' => 'new-slug-here', 'price' => 300000, 'stock' => 7]));

    expect(InventoryLog::count())->toBe(2);
});

test('the stock can not drop below the reserved amount and the whole update is rolled back', function () {
    $service = app(ProductService::class);
    $product = $service->create(shopProductData(['stock' => 5]));
    Shop::reservedOrder($product, quantity: 3);

    expect(fn () => $service->update($product->fresh(), shopProductData(['title' => 'نباید ذخیره شود', 'stock' => 1])))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('stock_below_reserved'));

    expect($product->fresh()->title)->toBe('روغن زیتون فرابکر')
        ->and($product->fresh()->stock)->toBe(5);
});

test('switching a product to variants clears its own price', function () {
    $service = app(ProductService::class);
    $product = $service->create(shopProductData());

    $service->update($product, shopProductData(['hasVariants' => true]));

    expect($product->fresh()->price)->toBeNull()
        ->and($product->fresh()->has_variants)->toBeTrue();
});

// ───────────── ویژگی‌های اطلاعاتی ─────────────

test('info attributes are replaced as a whole and unknown input is ignored', function () {
    $service = app(ProductService::class);
    $product = Shop::product();
    [$origin, $originValues] = shopAttribute('کشور سازنده', ['ایران', 'ایتالیا'], AttributeType::Info);
    $brand = Attribute::factory()->info()->create(['name' => 'برند']);
    [$volume, $volumeValues] = shopAttribute('حجم', ['1l']);

    $service->syncInfoAttributes($product, [
        new InfoAttributeData($origin->id, valueId: $originValues['ایران']->id),
        new InfoAttributeData($brand->id, valueText: ' مرغوب '),
        new InfoAttributeData($volume->id, valueText: 'ویژگی انتخابی نباید ذخیره شود'),
    ]);

    $rows = ProductAttribute::where('product_id', $product->id)->get()->keyBy('attribute_id');

    expect($rows)->toHaveCount(2)
        ->and($rows[$origin->id]->attribute_value_id)->toBe($originValues['ایران']->id)
        ->and($rows[$brand->id]->value_text)->toBe('مرغوب');

    // مقدار متعلق به یک ویژگی دیگه پذیرفته نمیشه؛ ردیفِ بدون مقدار ساخته نمیشه
    $service->syncInfoAttributes($product, [
        new InfoAttributeData($origin->id, valueId: $volumeValues['1l']->id),
        new InfoAttributeData($brand->id, valueText: 'برند جدید'),
    ]);

    $rows = ProductAttribute::where('product_id', $product->id)->get();

    expect($rows)->toHaveCount(1)
        ->and($rows->first()->value_text)->toBe('برند جدید');

    $service->syncInfoAttributes($product, []);
    expect(ProductAttribute::where('product_id', $product->id)->count())->toBe(0);
});

// ───────────── تولید ترکیب‌ها ─────────────

test('generating variants creates every combination, inactive until priced', function () {
    $product = shopVariantProduct();
    [$volume, $v] = shopAttribute('حجم', ['500ml', '1l', '2l']);
    [$packaging, $p] = shopAttribute('بسته‌بندی', ['شیشه‌ای', 'پلاستیکی']);

    $created = app(ProductService::class)->generateVariants($product, new VariantGenerationData([
        $volume->id => [$v['500ml']->id, $v['1l']->id, $v['2l']->id],
        $packaging->id => [$p['شیشه‌ای']->id, $p['پلاستیکی']->id],
    ]));

    $variants = Variant::where('product_id', $product->id)->with('optionValues')->get();

    expect($created)->toBe(6)
        ->and($variants)->toHaveCount(6)
        ->and($variants->pluck('combination_key')->unique())->toHaveCount(6)
        ->and($variants->every(fn (Variant $variant) => ! $variant->is_active && $variant->price === 0))->toBeTrue()
        ->and($variants->every(fn (Variant $variant) => $variant->optionValues->count() === 2))->toBeTrue()
        ->and($product->fresh()->in_stock)->toBeFalse();
});

test('a default price makes the new variants active and a default stock is logged', function () {
    $product = shopVariantProduct();
    [$volume, $v] = shopAttribute('حجم', ['500ml', '1l']);

    app(ProductService::class)->generateVariants(
        $product,
        new VariantGenerationData([$volume->id => [$v['500ml']->id, $v['1l']->id]], defaultPrice: 250000, defaultStock: 5),
    );

    $variants = Variant::where('product_id', $product->id)->get();

    expect($variants->every(fn (Variant $variant) => $variant->is_active && $variant->price === 250000 && $variant->stock === 5))->toBeTrue()
        ->and(InventoryLog::count())->toBe(2)
        ->and($product->fresh()->min_price)->toBe(250000)
        ->and($product->fresh()->in_stock)->toBeTrue();
});

test('generating again never duplicates existing combinations and only adds the missing ones', function () {
    $product = shopVariantProduct();
    [$volume, $v] = shopAttribute('حجم', ['500ml', '1l', '2l']);
    [$packaging, $p] = shopAttribute('بسته‌بندی', ['شیشه‌ای', 'پلاستیکی']);
    $service = app(ProductService::class);

    $first = [$volume->id => [$v['500ml']->id, $v['1l']->id], $packaging->id => [$p['شیشه‌ای']->id]];
    expect($service->generateVariants($product, new VariantGenerationData($first)))->toBe(2);

    expect($service->generateVariants($product, new VariantGenerationData($first)))->toBe(0)
        ->and(Variant::where('product_id', $product->id)->count())->toBe(2);

    // یک مقدار تازه: فقط ترکیب‌های تازه ساخته میشن
    $second = [$volume->id => [$v['500ml']->id, $v['1l']->id, $v['2l']->id], $packaging->id => [$p['شیشه‌ای']->id]];
    expect($service->generateVariants($product, new VariantGenerationData($second)))->toBe(1)
        ->and(Variant::where('product_id', $product->id)->count())->toBe(3);
});

test('invalid selections are rejected and create nothing', function (string $case) {
    $product = shopVariantProduct();
    [$volume, $v] = shopAttribute('حجم', ['500ml', '1l']);
    [$packaging, $p] = shopAttribute('بسته‌بندی', ['شیشه‌ای']);
    [$origin, $o] = shopAttribute('کشور', ['ایران'], AttributeType::Info);
    $service = app(ProductService::class);

    // اولین ترکیب‌ها با حجم + بسته‌بندی ساخته شدن
    $service->generateVariants($product, new VariantGenerationData([$volume->id => [$v['500ml']->id], $packaging->id => [$p['شیشه‌ای']->id]]));
    $existing = Variant::count();

    $selection = match ($case) {
        'info attribute' => [$origin->id => [$o['ایران']->id]],
        'value of another attribute' => [$volume->id => [$p['شیشه‌ای']->id], $packaging->id => [$p['شیشه‌ای']->id]],
        'different attribute set' => [$volume->id => [$v['1l']->id]],
        'empty' => [$volume->id => []],
    };

    $expected = $case === 'different attribute set' ? 'variant_attributes_mismatch' : 'variant_selection_invalid';

    expect(fn () => $service->generateVariants($product, new VariantGenerationData($selection)))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe($expected));

    expect(Variant::count())->toBe($existing);
})->with(['info attribute', 'value of another attribute', 'different attribute set', 'empty']);

test('variants can only be generated for a product that uses them', function () {
    [$volume, $v] = shopAttribute('حجم', ['500ml']);

    expect(fn () => app(ProductService::class)->generateVariants(Shop::product(), new VariantGenerationData([$volume->id => [$v['500ml']->id]])))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('variants_disabled'));
});

test('the number of combinations per product is capped', function () {
    config(['shop.catalog.max_variants_per_product' => 4]);

    $product = shopVariantProduct();
    [$volume, $v] = shopAttribute('حجم', ['500ml', '1l', '2l']);
    [$packaging, $p] = shopAttribute('بسته‌بندی', ['شیشه‌ای', 'پلاستیکی']);

    expect(fn () => app(ProductService::class)->generateVariants($product, new VariantGenerationData([
        $volume->id => [$v['500ml']->id, $v['1l']->id, $v['2l']->id],
        $packaging->id => [$p['شیشه‌ای']->id, $p['پلاستیکی']->id],
    ])))->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('too_many_variants'));

    expect(Variant::count())->toBe(0);
});

// ───────────── ویرایش ترکیب‌ها ─────────────

test('variant rows are updated and a stock change is logged', function () {
    $admin = User::factory()->admin()->create();
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 10], '1l' => [450000, 5]]);

    app(ProductService::class)->updateVariants($product, [
        new VariantData($variants['500ml']->id, price: 260000, salePrice: 240000, stock: 12, sku: 'OIL-500', imageId: null, isActive: true),
        new VariantData($variants['1l']->id, price: 450000, salePrice: null, stock: 5, sku: null, imageId: null, isActive: false),
    ], $admin->id);

    $small = $variants['500ml']->fresh();

    expect($small->price)->toBe(260000)
        ->and($small->sale_price)->toBe(240000)
        ->and($small->stock)->toBe(12)
        ->and($small->sku)->toBe('OIL-500')
        ->and($variants['1l']->fresh()->is_active)->toBeFalse()
        ->and(InventoryLog::count())->toBe(1)
        ->and(InventoryLog::sole()->user_id)->toBe($admin->id)
        ->and(InventoryLog::sole()->variant_id)->toBe($variants['500ml']->id);

    // فقط تنوع فعال توی قیمت «از ...» حساب میشه
    expect($product->fresh()->min_price)->toBe(240000);
});

test('a variant image must belong to the same product', function () {
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 10]]);
    $mine = ProductImage::create(['product_id' => $product->id, 'image' => 'shop/a.webp', 'is_main' => true, 'sort_order' => 1]);
    $other = ProductImage::create(['product_id' => Shop::product()->id, 'image' => 'shop/b.webp', 'is_main' => true, 'sort_order' => 1]);
    $variant = $variants['500ml'];

    app(ProductService::class)->updateVariants($product, [new VariantData($variant->id, 250000, null, 10, null, $mine->id, true)]);
    expect($variant->fresh()->image_id)->toBe($mine->id);

    app(ProductService::class)->updateVariants($product, [new VariantData($variant->id, 250000, null, 10, null, $other->id, true)]);
    expect($variant->fresh()->image_id)->toBeNull();
});

test('variants of other products are ignored and a failing row rolls back the whole save', function () {
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 10], '1l' => [450000, 5]]);
    [, $foreign] = Shop::variantProduct(['2l' => [800000, 3]]);

    $order = Shop::draftOrder([[$product, $variants['1l'], 4]]);
    app(InventoryService::class)->reserve($order);

    expect(fn () => app(ProductService::class)->updateVariants($product, [
        new VariantData($variants['500ml']->id, 111111, null, 10, null, null, true),
        new VariantData($variants['1l']->id, 450000, null, 2, null, null, true), // کمتر از ۴ رزروشده
        new VariantData($foreign['2l']->id, 1, null, 0, null, null, true),
    ]))->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('stock_below_reserved'));

    expect($variants['500ml']->fresh()->price)->toBe(250000)
        ->and($foreign['2l']->fresh()->price)->toBe(800000);
});
