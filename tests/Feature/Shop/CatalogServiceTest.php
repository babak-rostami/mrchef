<?php

use App\DTOs\Shop\CatalogQueryData;
use App\Enums\Shop\AttributeType;
use App\Enums\Shop\ProductSort;
use App\Models\Shop\Attribute;
use App\Models\Shop\AttributeValue;
use App\Models\Shop\Category;
use App\Models\Shop\Product;
use App\Models\Shop\ProductAttribute;
use App\Models\Shop\ProductImage;
use App\Models\Shop\Variant;
use App\Services\Shop\CatalogService;
use App\Services\Shop\ProductSummaryService;
use Illuminate\Support\Facades\DB;
use Tests\Support\Shop;

beforeEach(function () {
    $this->catalog = app(CatalogService::class);
});

function shopListedIds(CatalogService $catalog, ?CatalogQueryData $filters = null): array
{
    return collect($catalog->listing($filters ?? new CatalogQueryData())->items())->pluck('id')->all();
}

// ───────────── لیست ─────────────

test('only published products with a price are listed', function () {
    $published = Shop::product();
    Shop::product(attributes: ['status' => App\Enums\Shop\ProductStatus::Draft]);
    Shop::product(attributes: ['status' => App\Enums\Shop\ProductStatus::Inactive]);

    // محصول با تنوع که هیچ ترکیب قیمت‌داری نداره، قابل خرید نیست و نمایش داده نمیشه
    $noPrice = Product::factory()->withVariants()->create();
    app(ProductSummaryService::class)->refresh($noPrice);

    expect(shopListedIds($this->catalog))->toBe([$published->id]);
});

test('products in stock come before out of stock ones, whatever the sort', function () {
    $outOfStock = Shop::product(stock: 0, attributes: ['title' => 'ناموجود تازه']);
    $inStock = Shop::product(stock: 5, attributes: ['title' => 'موجود قدیمی', 'created_at' => now()->subDay()]);

    expect(shopListedIds($this->catalog))->toBe([$inStock->id, $outOfStock->id]);
});

test('every sort option orders the list as its label says', function () {
    $cheap = Shop::product(price: 100000, attributes: ['created_at' => now()->subDays(3)]);
    $mid = Shop::product(price: 200000, attributes: ['created_at' => now()->subDays(2)]);
    $expensive = Shop::product(price: 300000, attributes: ['created_at' => now()->subDay()]);

    DB::table('shop_products')->where('id', $mid->id)->update(['sales_count' => 50]);
    DB::table('shop_products')->where('id', $cheap->id)->update(['sales_count' => 10]);

    $ids = fn (ProductSort $sort) => shopListedIds($this->catalog, new CatalogQueryData(sort: $sort));

    expect($ids(ProductSort::Newest))->toBe([$expensive->id, $mid->id, $cheap->id])
        ->and($ids(ProductSort::PriceAsc))->toBe([$cheap->id, $mid->id, $expensive->id])
        ->and($ids(ProductSort::PriceDesc))->toBe([$expensive->id, $mid->id, $cheap->id])
        ->and($ids(ProductSort::Popular))->toBe([$mid->id, $cheap->id, $expensive->id]);
});

test('a category lists its own products and those of its active sub categories', function () {
    $oils = Category::factory()->create();
    $olive = Category::factory()->create(['parent_id' => $oils->id]);
    $hidden = Category::factory()->inactive()->create(['parent_id' => $oils->id]);
    $rice = Category::factory()->create();

    $inRoot = Shop::product();
    $inChild = Shop::product();
    $inHiddenChild = Shop::product();
    $inOther = Shop::product();
    $inRoot->categories()->attach($oils->id);
    $inChild->categories()->attach($olive->id);
    $inHiddenChild->categories()->attach($hidden->id);
    $inOther->categories()->attach($rice->id);

    $ids = shopListedIds($this->catalog, new CatalogQueryData(category: $oils));

    expect($ids)->toContain($inRoot->id, $inChild->id)
        ->not->toContain($inHiddenChild->id)
        ->not->toContain($inOther->id);

    // خودِ زیردسته فقط محصولات خودش رو داره
    expect(shopListedIds($this->catalog, new CatalogQueryData(category: $olive)))->toBe([$inChild->id]);
});

test('the search matches titles and treats like wildcards literally', function () {
    $oil = Shop::product(attributes: ['title' => 'روغن زیتون فرابکر']);
    $percent = Shop::product(attributes: ['title' => 'شربت ۱۰۰% طبیعی']);
    $plain = Shop::product(attributes: ['title' => 'برنج طارم']);

    expect(shopListedIds($this->catalog, new CatalogQueryData(search: 'زیتون')))->toBe([$oil->id])
        ->and(shopListedIds($this->catalog, new CatalogQueryData(search: '%')))->toBe([$percent->id])
        ->and(shopListedIds($this->catalog, new CatalogQueryData(search: 'نداره')))->toBe([]);
});

test('the listing is paginated with the configured page size', function () {
    config(['shop.catalog.per_page' => 3]);
    Product::factory()->count(5)->create()->each(fn ($product) => app(ProductSummaryService::class)->refresh($product->fresh()));

    $page = $this->catalog->listing(new CatalogQueryData());

    expect($page->perPage())->toBe(3)->and($page->total())->toBe(5)->and(count($page->items()))->toBe(3);
});

test('root categories carry only active children, in priority order', function () {
    $second = Category::factory()->create(['priority' => 2]);
    $first = Category::factory()->create(['priority' => 1]);
    Category::factory()->inactive()->create();
    $activeChild = Category::factory()->create(['parent_id' => $first->id]);
    Category::factory()->inactive()->create(['parent_id' => $first->id]);

    $roots = $this->catalog->rootCategories();

    expect($roots->pluck('id')->all())->toBe([$first->id, $second->id])
        ->and($roots->first()->children->pluck('id')->all())->toBe([$activeChild->id]);
});

test('an inactive category can not be found by slug', function () {
    Category::factory()->create(['slug' => 'open']);
    Category::factory()->inactive()->create(['slug' => 'closed']);

    expect($this->catalog->activeCategory('open'))->not->toBeNull()
        ->and($this->catalog->activeCategory('closed'))->toBeNull()
        ->and($this->catalog->activeCategory('missing'))->toBeNull();
});

// ───────────── صفحه‌ی محصول: محصول ساده ─────────────

test('a simple product page carries its price, discount and available stock', function () {
    $product = Shop::product(price: 200000, stock: 10, salePrice: 150000);
    Shop::reservedOrder($product, quantity: 3);

    $page = $this->catalog->productPage($product->fresh());

    expect($page->hasVariants())->toBeFalse()
        ->and($page->minPrice)->toBe(150000)
        ->and($page->maxPrice)->toBe(150000)
        ->and($page->hasPriceRange())->toBeFalse()
        ->and($page->regularPrice)->toBe(200000)
        ->and($page->discountPercent)->toBe(25)
        ->and($page->available)->toBe(7)
        ->and($page->inStock())->toBeTrue()
        ->and($page->optionGroups)->toBe([])
        ->and($page->preselectedVariantId)->toBeNull();
});

test('a sold out simple product page says so', function () {
    $page = $this->catalog->productPage(Shop::product(stock: 0));

    expect($page->inStock())->toBeFalse()->and($page->available)->toBe(0);
});

test('the gallery shows the main image first', function () {
    $product = Shop::product();
    ProductImage::create(['product_id' => $product->id, 'image' => 'shop/a.webp', 'is_main' => false, 'sort_order' => 1]);
    $main = ProductImage::create(['product_id' => $product->id, 'image' => 'shop/b.webp', 'is_main' => true, 'sort_order' => 2]);

    $page = $this->catalog->productPage($product);

    expect($page->gallery[0]->id)->toBe($main->id)->and($page->gallery)->toHaveCount(2);
});

test('only info attributes with a value are listed as specifications', function () {
    $product = Shop::product();
    $brand = Attribute::factory()->info()->create(['name' => 'برند']);
    $origin = Attribute::factory()->info()->create(['name' => 'مبدأ']);
    $empty = Attribute::factory()->info()->create(['name' => 'خالی']);
    $originValue = AttributeValue::factory()->create(['attribute_id' => $origin->id, 'value' => 'ایران']);

    ProductAttribute::create(['product_id' => $product->id, 'attribute_id' => $brand->id, 'value_text' => 'مرغوب', 'sort_order' => 1]);
    ProductAttribute::create(['product_id' => $product->id, 'attribute_id' => $origin->id, 'attribute_value_id' => $originValue->id, 'sort_order' => 2]);
    ProductAttribute::create(['product_id' => $product->id, 'attribute_id' => $empty->id, 'value_text' => '', 'sort_order' => 3]);

    expect($this->catalog->productPage($product)->infoAttributes)->toBe([
        ['name' => 'برند', 'value' => 'مرغوب'],
        ['name' => 'مبدأ', 'value' => 'ایران'],
    ]);
});

// ───────────── صفحه‌ی محصول: تنوع‌ها ─────────────

test('a variant product page lists the options of its purchasable variants only', function () {
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 10], '1l' => [450000, 5], '5l' => [900000, 2]]);

    $variants['5l']->update(['is_active' => false]);
    $unpriced = Variant::factory()->forProduct($product)->withOptions(
        AttributeValue::factory()->create(['attribute_id' => $variants['500ml']->optionValues()->first()->attribute_id, 'value' => '2l'])
    )->create(['price' => null, 'stock' => 4]);

    $page = $this->catalog->productPage($product->fresh());

    expect($page->hasVariants())->toBeTrue()
        ->and(collect($page->variants)->pluck('id')->sort()->values()->all())->toBe(collect([$variants['500ml']->id, $variants['1l']->id])->sort()->values()->all())
        ->and($page->optionGroups)->toHaveCount(1)
        ->and($page->optionGroups[0]->name)->toBe('حجم')
        ->and(collect($page->optionGroups[0]->values)->pluck('value')->all())->toBe(['500ml', '1l']);
});

test('the price range, stock and preselection follow the purchasable variants', function () {
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 0], '1l' => [450000, 5], '5l' => [900000, 2]]);

    $page = $this->catalog->productPage($product->fresh());

    expect($page->minPrice)->toBe(250000)
        ->and($page->maxPrice)->toBe(900000)
        ->and($page->hasPriceRange())->toBeTrue()
        ->and($page->available)->toBe(7)
        // ارزان‌ترین ترکیبِ «موجود» از قبل انتخاب میشه، نه ارزان‌ترینِ ناموجود
        ->and($page->preselectedVariantId)->toBe($variants['1l']->id);
});

test('when every variant is sold out the cheapest one is preselected and the page is out of stock', function () {
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 0], '1l' => [450000, 0]]);

    $page = $this->catalog->productPage($product->fresh());

    expect($page->inStock())->toBeFalse()->and($page->preselectedVariantId)->toBe($variants['500ml']->id);
});

test('variant prices are final prices with their own discount', function () {
    [$product, $variants] = Shop::variantProduct(['500ml' => [200000, 5]]);
    $variants['500ml']->update(['sale_price' => 150000]);

    $variant = $this->catalog->productPage($product->fresh())->variants[0];

    expect($variant->price)->toBe(150000)
        ->and($variant->regularPrice)->toBe(200000)
        ->and($variant->discountPercent)->toBe(25)
        ->and($variant->available)->toBe(5)
        ->and($variant->toArray()['options'])->toBe($variants['500ml']->optionValues->mapWithKeys(fn ($value) => [$value->attribute_id => $value->id])->all());
});

test('the selector config exposes everything the product script needs', function () {
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 10]]);

    $config = $this->catalog->productPage($product->fresh())->selectorConfig(20);

    expect($config)->toHaveKeys(['groups', 'variants', 'selected', 'simple', 'maxQuantity'])
        ->and($config['selected'])->toBe($variants['500ml']->id)
        ->and($config['maxQuantity'])->toBe(20)
        ->and($config['variants'][0])->toHaveKeys(['id', 'options', 'price', 'regular', 'discount', 'available', 'image', 'sku']);
});
