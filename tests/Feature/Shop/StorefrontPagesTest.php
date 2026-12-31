<?php

use App\Enums\Shop\ProductStatus;
use App\Enums\Shop\ShopSettingKey;
use App\Models\Shop\Category;
use App\Models\User;
use App\Services\Shop\CartService;
use App\Services\Shop\ShopSettings;
use Illuminate\Support\Facades\Blade;
use Tests\Support\Shop;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(fn () => $this->withoutVite());

// ───────────── لیست و دسته ─────────────

test('the shop lists published products with their price and links to their pages', function () {
    Shop::product(price: 250000, attributes: ['title' => 'روغن زیتون فرابکر', 'slug' => 'extra-olive-oil']);
    Shop::product(attributes: ['title' => 'پیش‌نویس مخفی', 'status' => ProductStatus::Draft]);

    get(route('shop.index'))
        ->assertOk()
        ->assertSee('روغن زیتون فرابکر')
        ->assertSee('250,000')
        ->assertSee('href="' . route('shop.product', 'extra-olive-oil') . '"', false)
        ->assertDontSee('پیش‌نویس مخفی')
        ->assertSee('<meta name="robots" content="index, follow">', false);
});

test('the shop shows a friendly empty state', function () {
    get(route('shop.index'))->assertOk()->assertSee('محصولی پیدا نشد');
});

test('the search narrows the list and the results page is not indexed', function () {
    Shop::product(attributes: ['title' => 'روغن زیتون']);
    Shop::product(attributes: ['title' => 'برنج طارم']);

    get(route('shop.index', ['q' => 'زیتون']))
        ->assertOk()
        ->assertSee('روغن زیتون')
        ->assertDontSee('برنج طارم')
        ->assertSee('<meta name="robots" content="noindex, follow">', false);
});

test('an unknown sort or a malformed filter never breaks the list', function () {
    Shop::product();

    get('/shop?sort=hacked&q[]=x&page=abc')->assertOk();
    get(route('shop.index', ['sort' => 'price_asc']))->assertOk();
});

test('a category page lists its products and carries its own seo data', function () {
    $category = Category::factory()->create(['slug' => 'oils', 'name' => 'روغن‌ها', 'title' => 'خرید انواع روغن', 'description' => 'روغن‌های طبیعی و اصل']);
    $inside = Shop::product(attributes: ['title' => 'روغن داخل دسته']);
    $outside = Shop::product(attributes: ['title' => 'محصول بیرون دسته']);
    $inside->categories()->attach($category->id);

    get(route('shop.category', 'oils'))
        ->assertOk()
        ->assertSee('<title>خرید انواع روغن</title>', false)
        ->assertSee('روغن‌های طبیعی و اصل')
        ->assertSee('روغن داخل دسته')
        ->assertDontSee('محصول بیرون دسته');
});

test('an inactive or unknown category is a 404', function () {
    Category::factory()->inactive()->create(['slug' => 'closed']);

    get(route('shop.category', 'closed'))->assertNotFound();
    get(route('shop.category', 'missing'))->assertNotFound();
});

test('the shop warns visitors while it is closed but still shows the products', function () {
    Shop::product(attributes: ['title' => 'روغن زیتون']);
    app(ShopSettings::class)->set(ShopSettingKey::ShopEnabled, false);

    get(route('shop.index'))->assertOk()->assertSee('فروشگاه موقتاً بسته است')->assertSee('روغن زیتون');
});

// ───────────── صفحه‌ی محصول ─────────────

test('a product page shows the price, the discount and the add to cart form', function () {
    $product = Shop::product(price: 200000, salePrice: 150000, attributes: ['title' => 'روغن زیتون فرابکر', 'slug' => 'extra-olive-oil', 'description' => '<p>توضیحات کامل</p>']);

    get(route('shop.product', 'extra-olive-oil'))
        ->assertOk()
        ->assertSee('روغن زیتون فرابکر')
        ->assertSee('150,000')
        ->assertSee('200,000')
        ->assertSee('25٪ تخفیف')
        ->assertSee('توضیحات کامل', false)
        ->assertSee('action="' . route('shop.cart.add') . '"', false)
        ->assertSee('name="product_id" value="' . $product->id . '"', false)
        ->assertSee('"@type":"Product"', false)
        ->assertSee('"priceCurrency":"IRR"', false);
});

test('a variant product page carries the selector config and its options', function () {
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 10], '1l' => [450000, 5]]);
    $product->update(['title' => 'روغن با تنوع', 'slug' => 'oil-variants']);

    get(route('shop.product', 'oil-variants'))
        ->assertOk()
        ->assertSee('data-config=', false)
        ->assertSee('500ml')
        ->assertSee('1l')
        ->assertSee('data-option', false)
        ->assertSee('name="variant_id"', false)
        // ارزان‌ترین ترکیبِ موجود از قبل انتخاب شده
        ->assertSee('data-variant-input value="' . $variants['500ml']->id . '"', false)
        ->assertSee('"@type":"AggregateOffer"', false);
});

test('info attributes are shown as specifications', function () {
    $product = Shop::product(attributes: ['slug' => 'with-specs']);
    $brand = App\Models\Shop\Attribute::factory()->info()->create(['name' => 'برند']);
    App\Models\Shop\ProductAttribute::create(['product_id' => $product->id, 'attribute_id' => $brand->id, 'value_text' => 'مرغوب', 'sort_order' => 1]);

    get(route('shop.product', 'with-specs'))->assertOk()->assertSee('مشخصات')->assertSee('برند')->assertSee('مرغوب');
});

test('a sold out product can not be added to the cart', function () {
    Shop::product(stock: 0, attributes: ['slug' => 'sold-out']);

    get(route('shop.product', 'sold-out'))->assertOk()->assertSee('ناموجود')->assertSee('data-add disabled', false);
});

test('the add button is disabled while the shop is closed', function () {
    Shop::product(attributes: ['slug' => 'closed-shop']);
    app(ShopSettings::class)->set(ShopSettingKey::ShopEnabled, false);

    get(route('shop.product', 'closed-shop'))->assertOk()->assertSee('data-add disabled', false)->assertSee('فروشگاه موقتاً بسته است');
});

test('the shipping terms from the settings are shown on the product page', function () {
    Shop::product(attributes: ['slug' => 'with-terms']);
    app(ShopSettings::class)->set(ShopSettingKey::ShippingTerms, 'ارسال با پست پیشتاز، ۳ تا ۵ روز کاری');

    get(route('shop.product', 'with-terms'))->assertOk()->assertSee('ارسال با پست پیشتاز، ۳ تا ۵ روز کاری');
});

test('an unpublished product is a 404 for the public but a noindex preview for admins', function () {
    Shop::product(attributes: ['slug' => 'draft-one', 'status' => ProductStatus::Draft]);
    Shop::product(attributes: ['slug' => 'inactive-one', 'status' => ProductStatus::Inactive]);

    get(route('shop.product', 'draft-one'))->assertNotFound();

    actingAs(User::factory()->create());
    get(route('shop.product', 'draft-one'))->assertNotFound();
    get(route('shop.product', 'inactive-one'))->assertNotFound();

    actingAs(User::factory()->admin()->create());
    get(route('shop.product', 'draft-one'))
        ->assertOk()
        ->assertSee('پیش‌نمایش')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

test('an unknown product is a 404', function () {
    get(route('shop.product', 'no-such-product'))->assertNotFound();
});

// ───────────── لینک سبد برای هدر ─────────────

test('the cart link component shows the number of items in the cart', function () {
    $user = User::factory()->create();
    actingAs($user);

    $empty = Blade::render('<x-shop.cart-link />');

    expect($empty)->toContain(route('shop.cart.show'))->not->toContain('bg-rose-600');

    app(CartService::class)->add(Shop::product()->id, null, 3);

    expect(Blade::render('<x-shop.cart-link />'))->toContain('>3</span>');
});
