<?php

use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\PaymentStatus;
use App\Enums\Shop\ProductStatus;
use App\Enums\Shop\ShopSettingKey;
use App\Enums\Shop\StockState;
use App\Models\Shop\Cart;
use App\Models\Shop\CartItem;
use App\Models\Shop\Order;
use App\Models\Shop\Payment;
use App\Models\Shop\Product;
use App\Models\User;
use App\Services\Shop\CartService;
use App\Services\Shop\ShopSettings;
use Illuminate\Support\Str;
use Tests\Support\FakePaymentGateway;
use Tests\Support\Shop;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    $this->withoutVite();
    $this->gateway = FakePaymentGateway::install();
});

function shopCheckoutFormData(array $overrides = []): array
{
    return array_merge([
        'checkout_token' => (string) Str::uuid(),
        'recipient_name' => 'علی محمدی',
        'recipient_mobile' => '09123456789',
        'address' => 'تهران، خیابان ولیعصر، پلاک ۱۲، واحد ۳',
        'postal_code' => '1234567890',
        'customer_note' => 'لطفاً قبل از ارسال تماس بگیرید',
    ], $overrides);
}

/** کاربر لاگین‌شده‌ای که یک محصول توی سبدش داره */
function shopCartedUser(object $test, ?Product $product = null, int $quantity = 1, ?User $user = null): User
{
    $user ??= User::factory()->create();
    $test->actingAs($user);

    app(CartService::class)->add(($product ?? Shop::product(price: 200000, stock: 10))->id, null, $quantity);

    return $user;
}

// ───────────── صفحه‌ی تسویه‌حساب ─────────────

test('a guest sees the order summary and a login button instead of the form', function () {
    $product = Shop::product(attributes: ['title' => 'روغن زیتون']);
    $cart = Cart::create(['token' => str_repeat('g', 40)]);
    $cart->items()->create(['product_id' => $product->id, 'variant_id' => null, 'quantity' => 2]);
    $this->withCookie(config('shop.cart.cookie'), $cart->token);

    get(route('shop.checkout.show'))
        ->assertOk()
        ->assertSee('برای ثبت سفارش وارد شوید')
        ->assertSee("openModal('user-login')", false)
        ->assertSee('روغن زیتون')
        ->assertDontSee('id="shop-checkout-form"', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

test('an empty cart can not be checked out', function () {
    get(route('shop.checkout.show'))->assertRedirect(route('shop.cart.show'))->assertSessionHas('info');

    actingAs(User::factory()->create());
    get(route('shop.checkout.show'))->assertRedirect(route('shop.cart.show'));
});

test('a logged-in user gets the form prefilled with the account data and a fresh token', function () {
    shopCartedUser($this, user: User::factory()->create(['name' => 'سارا احمدی', 'phone' => '09121112233']));

    $response = get(route('shop.checkout.show'))
        ->assertOk()
        ->assertSee('id="shop-checkout-form"', false)
        ->assertSee('value="سارا احمدی"', false)
        ->assertSee('value="09121112233"', false)
        ->assertSee('action="' . route('shop.checkout.store') . '"', false)
        ->assertDontSee('برای ثبت سفارش وارد شوید');

    preg_match('/name="checkout_token" value="([0-9a-f-]{36})"/', $response->getContent(), $match);

    expect($match[1] ?? null)->not->toBeNull();
});

test('the checkout page is closed while the shop is closed', function () {
    shopCartedUser($this);
    app(ShopSettings::class)->set(ShopSettingKey::ShopEnabled, false);

    get(route('shop.checkout.show'))->assertRedirect(route('shop.index'))->assertSessionHas('error');
});

test('lines with problems are shown on the checkout page and block the button', function () {
    $product = Shop::product();
    shopCartedUser($this, $product);
    $product->update(['status' => ProductStatus::Inactive]);

    get(route('shop.checkout.show'))->assertOk()->assertSee('role="alert"', false)->assertSee('type="submit" disabled', false);
});

// ───────────── ثبت سفارش ─────────────

test('placing an order reserves the stock, empties the cart and sends the customer to the gateway', function () {
    $product = Shop::product(price: 200000, stock: 10);
    $user = shopCartedUser($this, $product, 2);
    $token = (string) Str::uuid();

    $response = post(route('shop.checkout.store'), shopCheckoutFormData(['checkout_token' => $token]));

    $order = Order::sole();
    $payment = Payment::sole();

    $response->assertRedirect('https://gateway.test/pay/' . $payment->authority);

    expect($order->user_id)->toBe($user->id)
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->checkout_token)->toBe($token)
        ->and($order->recipient_name)->toBe('علی محمدی')
        ->and($order->recipient_mobile)->toBe('09123456789')
        ->and($order->address)->toContain('ولیعصر')
        ->and($order->subtotal)->toBe(400000)
        ->and($order->total)->toBe(400000)
        ->and($order->stock_state)->toBe(StockState::Reserved)
        ->and($order->items->sole()->quantity)->toBe(2)
        ->and($order->items->sole()->unit_price)->toBe(200000)
        ->and($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->amount)->toBe(400000)
        ->and($product->fresh()->reserved)->toBe(2)
        ->and($product->fresh()->stock)->toBe(10)
        ->and(CartItem::count())->toBe(0);

    // به درگاه آدرس بازگشت سایت و مبلغ تومانی سفارش داده میشه
    expect($this->gateway->requests)->toHaveCount(1)
        ->and($this->gateway->requests[0]->callbackUrl)->toBe(route('shop.payment.callback', 'zarinpal'))
        ->and($this->gateway->requests[0]->amount)->toBe(400000);
});

test('prices come from the database, never from the request', function () {
    shopCartedUser($this, Shop::product(price: 200000));

    post(route('shop.checkout.store'), shopCheckoutFormData() + ['total' => 1, 'subtotal' => 1, 'unit_price' => 1, 'price' => 1])->assertRedirect();

    expect(Order::sole()->total)->toBe(200000);
});

test('the same form submitted twice never makes a second order or a second payment', function () {
    shopCartedUser($this);
    $form = shopCheckoutFormData();

    post(route('shop.checkout.store'), $form);
    $second = post(route('shop.checkout.store'), $form);

    $order = Order::sole();

    $second->assertRedirect(route('dashboard.orders.show', $order))->assertSessionHas('info');

    expect(Payment::count())->toBe(1)->and(Order::count())->toBe(1);
});

test('without an available gateway the order is kept and the customer lands on it', function () {
    shopCartedUser($this);
    app(ShopSettings::class)->set(ShopSettingKey::ZarinpalEnabled, false);

    post(route('shop.checkout.store'), shopCheckoutFormData());

    $order = Order::sole();

    expect(Payment::count())->toBe(0)->and($order->stock_state)->toBe(StockState::Reserved);
});

test('a gateway that refuses the request keeps the order payable and shows the error on the order page', function () {
    shopCartedUser($this);
    $this->gateway->failRequest = true;

    post(route('shop.checkout.store'), shopCheckoutFormData())
        ->assertRedirect(route('dashboard.orders.show', Order::sole()))
        ->assertSessionHas('error');

    expect(Order::sole()->status)->toBe(OrderStatus::Pending);
});

test('an empty cart can not place an order', function () {
    actingAs(User::factory()->create());

    post(route('shop.checkout.store'), shopCheckoutFormData())->assertRedirect(route('shop.cart.show'));

    expect(Order::count())->toBe(0);
});

test('a cart with an unavailable line is refused and nothing is reserved', function () {
    $product = Shop::product(stock: 5);
    shopCartedUser($this, $product, 3);
    $product->update(['stock' => 1]);

    post(route('shop.checkout.store'), shopCheckoutFormData())->assertSessionHas('error')->assertSessionHasInput('recipient_name');

    expect(Order::count())->toBe(0)->and($product->fresh()->reserved)->toBe(0)->and(CartItem::count())->toBe(1);
});

test('invalid delivery data is rejected and nothing is created', function (array $overrides, string $field) {
    shopCartedUser($this);

    post(route('shop.checkout.store'), shopCheckoutFormData($overrides))->assertSessionHasErrors($field);

    expect(Order::count())->toBe(0)->and(CartItem::count())->toBe(1);
})->with([
    'name missing' => [['recipient_name' => ''], 'recipient_name'],
    'name too short' => [['recipient_name' => 'ab'], 'recipient_name'],
    'mobile missing' => [['recipient_mobile' => ''], 'recipient_mobile'],
    'mobile malformed' => [['recipient_mobile' => '12345'], 'recipient_mobile'],
    'address missing' => [['address' => ''], 'address'],
    'address too short' => [['address' => 'تهران'], 'address'],
    'postal code malformed' => [['postal_code' => '123'], 'postal_code'],
    'note too long' => [['customer_note' => str_repeat('ا', 501)], 'customer_note'],
    'token missing' => [['checkout_token' => ''], 'checkout_token'],
]);

test('persian digits and international prefixes are normalized in the mobile and postal code', function () {
    shopCartedUser($this);

    post(route('shop.checkout.store'), shopCheckoutFormData(['recipient_mobile' => '+98 912 345 6789', 'postal_code' => '۱۲۳۴۵۶۷۸۹۰']))
        ->assertSessionHasNoErrors();

    $order = Order::sole();

    expect($order->recipient_mobile)->toBe('09123456789')->and($order->postal_code)->toBe('1234567890');
});

test('the order is optional-field friendly: postal code and note can be left empty', function () {
    shopCartedUser($this);

    post(route('shop.checkout.store'), shopCheckoutFormData(['postal_code' => '', 'customer_note' => '']))->assertSessionHasNoErrors();

    expect(Order::sole()->postal_code)->toBeNull()->and(Order::sole()->customer_note)->toBeNull();
});

test('a guest can not place an order', function () {
    post(route('shop.checkout.store'), shopCheckoutFormData())->assertRedirect(route('home'))->assertSessionHas('error');

    $this->postJson(route('shop.checkout.store'), shopCheckoutFormData())->assertUnauthorized();

    expect(Order::count())->toBe(0);
});

test('placing an order is blocked while the shop is closed', function () {
    shopCartedUser($this);
    app(ShopSettings::class)->set(ShopSettingKey::ShopEnabled, false);

    post(route('shop.checkout.store'), shopCheckoutFormData())->assertRedirect(route('shop.index'))->assertSessionHas('error');

    expect(Order::count())->toBe(0);
});

test('checkout is rate limited per client', function () {
    actingAs(User::factory()->create());

    foreach (range(1, 10) as $attempt) {
        expect(post(route('shop.checkout.store'), [])->getStatusCode())->not->toBe(429);
    }

    post(route('shop.checkout.store'), [])->assertStatus(429);
});
