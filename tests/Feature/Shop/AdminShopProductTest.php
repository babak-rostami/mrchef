<?php

use App\Enums\Shop\AttributeType;
use App\Enums\Shop\ProductStatus;
use App\Models\Shop\Attribute;
use App\Models\Shop\AttributeValue;
use App\Models\Shop\Category;
use App\Models\Shop\InventoryLog;
use App\Models\Shop\Product;
use App\Models\Shop\ProductAttribute;
use App\Models\Shop\ProductImage;
use App\Models\Shop\Variant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Shop;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

function shopProductPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'روغن زیتون فرابکر',
        'slug' => 'extra-virgin-olive-oil',
        'status' => 1,
        'has_variants' => 0,
        'price' => '250000',
        'sale_price' => '',
        'stock' => '10',
        'sku' => '',
        'short_description' => 'روغن زیتون طبیعی',
        'description' => '<p>توضیحات کامل محصول</p>',
        'seo_title' => '',
        'seo_description' => '',
        'category_ids' => [],
    ], $overrides);
}

// ───────────── لیست ─────────────

test('the product list shows every product and can be filtered', function () {
    $category = Category::factory()->create();
    $oil = Shop::product(attributes: ['title' => 'روغن زیتون', 'slug' => 'olive-oil-x']);
    $oil->categories()->attach($category->id);
    Shop::product(stock: 0, attributes: ['title' => 'برنج طارم', 'slug' => 'tarom-rice', 'status' => ProductStatus::Draft]);

    get(route('admin.shop.products.index'))->assertOk()->assertSee('روغن زیتون')->assertSee('برنج طارم');

    get(route('admin.shop.products.index', ['q' => 'OLIVE']))->assertSee('روغن زیتون')->assertDontSee('برنج طارم');
    get(route('admin.shop.products.index', ['status' => ProductStatus::Draft->value]))->assertSee('برنج طارم')->assertDontSee('روغن زیتون');
    get(route('admin.shop.products.index', ['stock' => 'out']))->assertSee('برنج طارم')->assertDontSee('روغن زیتون');
    get(route('admin.shop.products.index', ['stock' => 'in']))->assertSee('روغن زیتون')->assertDontSee('برنج طارم');
    get(route('admin.shop.products.index', ['category' => $category->id]))->assertSee('روغن زیتون')->assertDontSee('برنج طارم');
});

test('unknown or malformed filters never break the list', function () {
    get('/admin_page/shop/products?status=hacked&stock[]=x&q[]=y&category=abc')->assertOk();
});

test('the product list is paginated and keeps the filters in the page links', function () {
    config(['shop.catalog.admin_per_page' => 5]);
    Product::factory()->count(7)->create();

    get(route('admin.shop.products.index'))
        ->assertViewHas('products', fn ($page) => count($page->items()) === 5 && $page->total() === 7);

    get(route('admin.shop.products.index', ['page' => 2]))
        ->assertViewHas('products', fn ($page) => count($page->items()) === 2);
});

test('only admins reach the shop admin pages', function () {
    actingAs(User::factory()->create());

    get(route('admin.shop.products.index'))->assertRedirect(route('home'));
    post(route('admin.shop.products.store'), shopProductPayload())->assertRedirect(route('home'));

    expect(Product::count())->toBe(0);
});

// ───────────── صفحه‌ها ─────────────

test('the create and edit pages render, including the variant sections', function () {
    get(route('admin.shop.products.create'))->assertOk()->assertSee('name="slug"', false)->assertSee('محصول جدید');

    $simple = Shop::product();
    get(route('admin.shop.products.edit', $simple->id))->assertOk()->assertSee($simple->title);

    [$variantProduct] = Shop::variantProduct(['500ml' => [250000, 5]]);
    Attribute::factory()->info()->create(['name' => 'برند']);

    get(route('admin.shop.products.edit', $variantProduct->id))
        ->assertOk()
        ->assertSee('تولید ترکیب‌ها')
        ->assertSee('500ml')
        ->assertSee('برند');
});

test('editing a product that does not exist is a 404', function () {
    get(route('admin.shop.products.edit', 999999))->assertNotFound();
});

// ───────────── ساخت ─────────────

test('an admin can create a simple product', function () {
    $category = Category::factory()->create();

    post(route('admin.shop.products.store'), shopProductPayload(['category_ids' => [$category->id], 'sale_price' => '230000']))
        ->assertSessionHas('success');

    $product = Product::where('slug', 'extra-virgin-olive-oil')->firstOrFail();

    expect($product->title)->toBe('روغن زیتون فرابکر')
        ->and($product->status)->toBe(ProductStatus::Published)
        ->and($product->price)->toBe(250000)
        ->and($product->sale_price)->toBe(230000)
        ->and($product->stock)->toBe(10)
        ->and($product->min_price)->toBe(230000)
        ->and($product->categories->pluck('id')->all())->toBe([$category->id])
        ->and(InventoryLog::sole()->user_id)->toBe($this->admin->id);
});

test('persian digits and separators are accepted in numeric fields', function () {
    post(route('admin.shop.products.store'), shopProductPayload(['price' => '۲۵۰٬۰۰۰', 'stock' => '۱۲']))
        ->assertSessionHasNoErrors();

    $product = Product::firstOrFail();

    expect($product->price)->toBe(250000)->and($product->stock)->toBe(12);
});

test('a product with variants needs no price of its own', function () {
    post(route('admin.shop.products.store'), shopProductPayload(['has_variants' => 1, 'price' => '', 'stock' => '']))
        ->assertSessionHasNoErrors();

    $product = Product::firstOrFail();

    expect($product->has_variants)->toBeTrue()->and($product->price)->toBeNull();
});

test('invalid products are rejected and nothing is stored', function (array $overrides, string $field) {
    post(route('admin.shop.products.store'), shopProductPayload($overrides))->assertSessionHasErrors($field);

    expect(Product::count())->toBe(0);
})->with([
    'title too short' => [['title' => 'ab'], 'title'],
    'slug in persian' => [['slug' => 'روغن-زیتون'], 'slug'],
    'slug with spaces' => [['slug' => 'my slug'], 'slug'],
    'slug missing' => [['slug' => ''], 'slug'],
    'price missing' => [['price' => ''], 'price'],
    'price zero' => [['price' => '0'], 'price'],
    'price not a number' => [['price' => 'abc'], 'price'],
    'sale price not lower' => [['price' => '100000', 'sale_price' => '100000'], 'sale_price'],
    'negative stock' => [['stock' => '-1'], 'stock'],
    'unknown status' => [['status' => 9], 'status'],
    'unknown category' => [['category_ids' => [999999]], 'category_ids.0'],
]);

test('a slug or an sku already in use is rejected', function () {
    Shop::product(attributes: ['slug' => 'extra-virgin-olive-oil', 'sku' => 'SKU-1']);

    post(route('admin.shop.products.store'), shopProductPayload())->assertSessionHasErrors('slug');
    post(route('admin.shop.products.store'), shopProductPayload(['slug' => 'another-slug', 'sku' => 'SKU-1']))->assertSessionHasErrors('sku');

    expect(Product::count())->toBe(1);
});

// ───────────── ویرایش ─────────────

test('an admin can update a product, including its slug', function () {
    $product = Shop::product(attributes: ['title' => 'عنوان قدیمی', 'slug' => 'old-slug']);

    put(route('admin.shop.products.update', $product->id), shopProductPayload([
        'title' => 'عنوان جدید',
        'slug' => 'new-slug',
        'price' => '300000',
        'stock' => '4',
        'status' => 2,
    ]))->assertRedirect(route('admin.shop.products.edit', $product->id))->assertSessionHas('success');

    $fresh = $product->fresh();

    expect($fresh->title)->toBe('عنوان جدید')
        ->and($fresh->slug)->toBe('new-slug')
        ->and($fresh->price)->toBe(300000)
        ->and($fresh->stock)->toBe(4)
        ->and($fresh->status)->toBe(ProductStatus::Inactive);
});

test('saving a product with its own slug is not a duplicate, a slug of another product is', function () {
    $product = Shop::product(attributes: ['slug' => 'mine']);
    Shop::product(attributes: ['slug' => 'taken']);

    put(route('admin.shop.products.update', $product->id), shopProductPayload(['slug' => 'mine']))->assertSessionHasNoErrors();
    put(route('admin.shop.products.update', $product->id), shopProductPayload(['slug' => 'taken']))->assertSessionHasErrors('slug');

    expect($product->fresh()->slug)->toBe('mine');
});

test('a stock below the reserved amount is refused and nothing is saved', function () {
    $product = Shop::product(stock: 5);
    Shop::reservedOrder($product, quantity: 3);

    put(route('admin.shop.products.update', $product->id), shopProductPayload(['title' => 'نباید ذخیره شود', 'stock' => '1']))
        ->assertSessionHas('error');

    expect($product->fresh()->stock)->toBe(5)
        ->and($product->fresh()->title)->not->toBe('نباید ذخیره شود');
});

// ───────────── تصاویر ─────────────

test('an admin can upload, reorder, pick and delete product images', function () {
    if (! function_exists('imagewebp')) {
        $this->markTestSkipped('GD بدون پشتیبانی WebP؛ آپلود تصویر تست نمیشه.');
    }

    Storage::fake('ftp');
    $product = Shop::product(attributes: ['slug' => 'olive-oil']);

    post(route('admin.shop.products.images.store', $product->id), [
        'images' => [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.jpg', 800, 600)],
    ])->assertSessionHas('success');

    [$first, $second] = ProductImage::where('product_id', $product->id)->orderBy('sort_order')->get()->all();

    expect($first->is_main)->toBeTrue();

    post(route('admin.shop.products.images.main', [$product->id, $second->id]))->assertSessionHas('success');
    expect($second->fresh()->is_main)->toBeTrue()->and($first->fresh()->is_main)->toBeFalse();

    post(route('admin.shop.products.images.move', [$product->id, $second->id]), ['direction' => 'up'])->assertSessionHas('success');
    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order);

    delete(route('admin.shop.products.images.destroy', [$product->id, $second->id]))->assertSessionHas('success');
    expect(ProductImage::find($second->id))->toBeNull()->and($first->fresh()->is_main)->toBeTrue();
});

test('invalid image uploads are rejected', function (array $images) {
    Storage::fake('ftp');
    $product = Shop::product();

    post(route('admin.shop.products.images.store', $product->id), ['images' => $images])->assertSessionHasErrors();

    expect(ProductImage::count())->toBe(0);
})->with([
    'a pdf' => fn () => [[UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')]],
    'too big' => fn () => [[UploadedFile::fake()->image('big.jpg')->size(5000)]],
    'nothing selected' => fn () => [[]],
]);

test('an image of another product can not be touched', function () {
    $mine = Shop::product();
    $other = Shop::product();
    $image = ProductImage::create(['product_id' => $other->id, 'image' => 'shop/x.webp', 'is_main' => true, 'sort_order' => 1]);

    post(route('admin.shop.products.images.main', [$mine->id, $image->id]))->assertNotFound();
    delete(route('admin.shop.products.images.destroy', [$mine->id, $image->id]))->assertNotFound();

    expect(ProductImage::find($image->id))->not->toBeNull();
});

test('an unknown move direction is rejected', function () {
    $product = Shop::product();
    $image = ProductImage::create(['product_id' => $product->id, 'image' => 'shop/x.webp', 'is_main' => true, 'sort_order' => 1]);

    post(route('admin.shop.products.images.move', [$product->id, $image->id]), ['direction' => 'sideways'])->assertStatus(422);
});

// ───────────── ویژگی‌های اطلاعاتی ─────────────

test('the info attributes of a product can be saved', function () {
    $product = Shop::product();
    $brand = Attribute::factory()->info()->create(['name' => 'برند']);

    put(route('admin.shop.products.attributes.update', $product->id), ['info' => [$brand->id => ['text' => 'مرغوب']]])
        ->assertSessionHas('success');

    expect(ProductAttribute::where('product_id', $product->id)->sole()->value_text)->toBe('مرغوب');
});

// ───────────── تنوع‌ها ─────────────

test('variants are generated from the chosen values', function () {
    $product = Product::factory()->withVariants()->create();
    $volume = Attribute::factory()->create(['name' => 'حجم']);
    $small = AttributeValue::factory()->create(['attribute_id' => $volume->id, 'value' => '500ml']);
    $big = AttributeValue::factory()->create(['attribute_id' => $volume->id, 'value' => '1l']);

    post(route('admin.shop.products.variants.generate', $product->id), [
        'attribute_values' => [$volume->id => [$small->id, $big->id]],
        'default_price' => '250000',
        'default_stock' => '5',
    ])->assertSessionHas('success');

    $variants = Variant::where('product_id', $product->id)->get();

    expect($variants)->toHaveCount(2)
        ->and($variants->every(fn (Variant $variant) => $variant->is_active && $variant->price === 250000 && $variant->stock === 5))->toBeTrue();

    // تکرار: چیزی ساخته نمیشه و پیام اطلاع‌رسانی نشون داده میشه
    post(route('admin.shop.products.variants.generate', $product->id), [
        'attribute_values' => [$volume->id => [$small->id, $big->id]],
    ])->assertSessionHas('info');

    expect(Variant::where('product_id', $product->id)->count())->toBe(2);
});

test('generating without a selection or for a simple product is refused', function () {
    $volume = Attribute::factory()->create();
    $value = AttributeValue::factory()->create(['attribute_id' => $volume->id]);

    post(route('admin.shop.products.variants.generate', Product::factory()->withVariants()->create()->id), [])
        ->assertSessionHasErrors('attribute_values');

    post(route('admin.shop.products.variants.generate', Shop::product()->id), ['attribute_values' => [$volume->id => [$value->id]]])
        ->assertSessionHas('error', trans('shop.errors.variants_disabled', [], 'fa'));

    expect(Variant::count())->toBe(0);
});

test('the variant table is saved row by row', function () {
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 10], '1l' => [450000, 5]]);
    $small = $variants['500ml'];
    $big = $variants['1l'];

    put(route('admin.shop.products.variants.update', $product->id), ['variants' => [
        $small->id => ['price' => '۲۶۰٬۰۰۰', 'sale_price' => '240000', 'stock' => '12', 'sku' => 'OIL-500', 'image_id' => '', 'is_active' => '1'],
        $big->id => ['price' => '450000', 'sale_price' => '', 'stock' => '5', 'sku' => '', 'image_id' => '', 'is_active' => '0'],
    ]])->assertSessionHas('success');

    expect($small->fresh()->price)->toBe(260000)
        ->and($small->fresh()->sale_price)->toBe(240000)
        ->and($small->fresh()->stock)->toBe(12)
        ->and($small->fresh()->sku)->toBe('OIL-500')
        ->and($big->fresh()->is_active)->toBeFalse()
        ->and($big->fresh()->sale_price)->toBeNull();
});

test('invalid variant rows are rejected and nothing is saved', function (array $row, string $field) {
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 10], '1l' => [450000, 5]]);
    $small = $variants['500ml'];
    $big = $variants['1l'];
    $big->update(['sku' => 'TAKEN']);

    $valid = ['price' => '250000', 'sale_price' => '', 'stock' => '10', 'sku' => '', 'image_id' => '', 'is_active' => '1'];

    put(route('admin.shop.products.variants.update', $product->id), ['variants' => [$small->id => array_merge($valid, $row)]])
        ->assertSessionHasErrors("variants.{$small->id}.{$field}");

    expect($small->fresh()->price)->toBe(250000);
})->with([
    'price zero' => [['price' => '0'], 'price'],
    'price missing' => [['price' => ''], 'price'],
    'sale price not lower' => [['sale_price' => '250000'], 'sale_price'],
    'negative stock' => [['stock' => '-1'], 'stock'],
    'sku of another variant' => [['sku' => 'TAKEN'], 'sku'],
]);
