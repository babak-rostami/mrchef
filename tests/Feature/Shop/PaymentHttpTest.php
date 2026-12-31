<?php

use App\Enums\Shop\OrderPaymentStatus;
use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\PaymentGateway;
use App\Enums\Shop\PaymentOutcome;
use App\Enums\Shop\PaymentStatus;
use App\Enums\Shop\ShopSettingKey;
use App\Models\Shop\Order;
use App\Models\Shop\Payment;
use App\Models\User;
use App\Services\Shop\PaymentService;
use App\Services\Shop\ShopSettings;
use Tests\Support\FakePaymentGateway;
use Tests\Support\Shop;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    $this->withoutVite();
    $this->gateway = FakePaymentGateway::install();
    $this->customer = User::factory()->create();
    $this->product = Shop::product(price: 200000, stock: 10);
    $this->order = Shop::reservedOrder($this->product, quantity: 2, total: 400000, user: $this->customer);
});

/** پرداخت در انتظارِ سفارش (مثل لحظه‌ای که مشتری به درگاه رفته) */
function shopStartedPayment(Order $order): Payment
{
    app(PaymentService::class)->start($order, PaymentGateway::Zarinpal, route('shop.payment.callback', 'zarinpal'));

    return Payment::where('order_id', $order->id)->latest('id')->firstOrFail();
}

/** آدرس بازگشت درگاه، همون‌طور که زرین‌پال میفرسته */
function shopCallbackUrl(string $authority, string $status = 'OK'): string
{
    return route('shop.payment.callback', ['gateway' => 'zarinpal', 'Authority' => $authority, 'Status' => $status]);
}

// ───────────── شروع پرداخت ─────────────

test('the owner starts a payment and is sent to the gateway', function () {
    actingAs($this->customer);

    $response = post(route('shop.payment.start', $this->order));

    $payment = Payment::sole();

    $response->assertRedirect('https://gateway.test/pay/' . $payment->authority);

    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->amount)->toBe(400000)
        ->and($this->gateway->requests[0]->callbackUrl)->toBe(route('shop.payment.callback', 'zarinpal'));
});

test('nobody but the owner can start a payment', function () {
    actingAs(User::factory()->create());

    post(route('shop.payment.start', $this->order))->assertForbidden();

    expect(Payment::count())->toBe(0);
});

test('a guest can not start a payment', function () {
    post(route('shop.payment.start', $this->order))->assertRedirect(route('home'));
    $this->postJson(route('shop.payment.start', $this->order))->assertUnauthorized();

    expect(Payment::count())->toBe(0);
});

test('starting a payment is blocked while the shop is closed', function () {
    actingAs($this->customer);
    app(ShopSettings::class)->set(ShopSettingKey::ShopEnabled, false);

    post(route('shop.payment.start', $this->order))->assertRedirect(route('shop.index'))->assertSessionHas('error');

    expect(Payment::count())->toBe(0);
});

test('an order that can not be paid any more sends the customer back to the order with the reason', function () {
    actingAs($this->customer);
    $this->order->forceFill(['status' => OrderStatus::Cancelled])->save();

    post(route('shop.payment.start', $this->order))
        ->assertRedirect(route('dashboard.orders.show', $this->order))
        ->assertSessionHas('error');

    expect(Payment::count())->toBe(0);
});

test('an expired reservation can not be paid', function () {
    actingAs($this->customer);
    $this->order->forceFill(['reserved_until' => now()->subMinute()])->save();

    post(route('shop.payment.start', $this->order))->assertRedirect(route('dashboard.orders.show', $this->order))->assertSessionHas('error');

    expect(Payment::count())->toBe(0);
});

// ───────────── بازگشت از درگاه ─────────────

test('a verified callback marks the order paid and shows the success page', function () {
    $payment = shopStartedPayment($this->order);

    get(shopCallbackUrl($payment->authority))->assertRedirect(route('shop.payment.result', $this->order));

    $order = $this->order->fresh();

    expect($order->payment_status)->toBe(OrderPaymentStatus::Paid)
        ->and($order->status)->toBe(OrderStatus::Paid)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($payment->fresh()->ref_id)->toBe('123456')
        ->and($this->product->fresh()->stock)->toBe(8)
        ->and($this->product->fresh()->reserved)->toBe(0);

    actingAs($this->customer);

    get(route('shop.payment.result', $this->order))
        ->assertOk()
        ->assertSee(PaymentOutcome::Paid->label())
        ->assertSee('123456')
        ->assertSee((string) $this->order->order_number)
        ->assertDontSee('پرداخت مجدد');
});

test('the callback works without a login and even while the shop is closed', function () {
    app(ShopSettings::class)->set(ShopSettingKey::ShopEnabled, false);
    $payment = shopStartedPayment($this->order);

    get(shopCallbackUrl($payment->authority))->assertRedirect(route('shop.payment.result', $this->order));

    expect($this->order->fresh()->payment_status)->toBe(OrderPaymentStatus::Paid);
});

test('a callback alone never means paid: the server verifies with the gateway', function () {
    $payment = shopStartedPayment($this->order);
    $this->gateway->verificationResult = FakePaymentGateway::rejected();

    get(shopCallbackUrl($payment->authority, 'OK'))->assertRedirect(route('shop.payment.result', $this->order));

    expect($payment->fresh()->status)->toBe(PaymentStatus::Failed)
        ->and($this->order->fresh()->payment_status)->not->toBe(OrderPaymentStatus::Paid)
        ->and($this->order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($this->product->fresh()->stock)->toBe(10);
});

test('a cancelled payment at the gateway fails the payment and keeps the order payable', function () {
    $payment = shopStartedPayment($this->order);

    get(shopCallbackUrl($payment->authority, 'NOK'))->assertRedirect(route('shop.payment.result', $this->order));

    expect($payment->fresh()->status)->toBe(PaymentStatus::Failed)
        ->and($this->order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($this->gateway->verifications)->toBe([]);

    actingAs($this->customer);

    get(route('shop.payment.result', $this->order))
        ->assertOk()
        ->assertSee(PaymentOutcome::Failed->label())
        ->assertSee('action="' . route('shop.payment.start', $this->order) . '"', false)
        ->assertSee('پرداخت مجدد');
});

test('after a failed attempt the customer can pay again', function () {
    $first = shopStartedPayment($this->order);
    get(shopCallbackUrl($first->authority, 'NOK'));

    actingAs($this->customer);
    post(route('shop.payment.start', $this->order->fresh()))->assertRedirect();

    $second = Payment::latest('id')->first();

    expect(Payment::count())->toBe(2)->and($second->id)->not->toBe($first->id);

    get(shopCallbackUrl($second->authority));

    expect($this->order->fresh()->payment_status)->toBe(OrderPaymentStatus::Paid)
        ->and($this->product->fresh()->stock)->toBe(8);
});

test('the same callback twice charges and deducts stock only once', function () {
    $payment = shopStartedPayment($this->order);

    get(shopCallbackUrl($payment->authority));
    get(shopCallbackUrl($payment->authority))->assertRedirect(route('shop.payment.result', $this->order));

    expect($this->gateway->verifications)->toHaveCount(1)
        ->and($this->product->fresh()->stock)->toBe(8)
        ->and(Payment::where('status', PaymentStatus::Paid->value)->count())->toBe(1);
});

test('an unknown or malformed callback goes back to the shop with a message', function (string $query) {
    get('/shop/payment/callback/zarinpal' . $query)->assertRedirect(route('shop.index'))->assertSessionHas('error');

    expect(Payment::count())->toBe(0);
})->with([
    'unknown authority' => ['?Authority=A000000000000000000000000000000unknown&Status=OK'],
    'no authority' => ['?Status=OK'],
    'empty authority' => ['?Authority=&Status=OK'],
    'authority as an array' => ['?Authority[]=x&Status=OK'],
    'nothing at all' => [''],
]);

test('an authority that is far too long is refused before any lookup', function () {
    get('/shop/payment/callback/zarinpal?Authority=' . str_repeat('A', 101) . '&Status=OK')
        ->assertRedirect(route('shop.index'))
        ->assertSessionHas('error');
});

test('an unknown gateway in the callback address is a 404', function () {
    get('/shop/payment/callback/not-a-gateway?Authority=A1&Status=OK')->assertNotFound();
});

// ───────────── صفحه‌ی نتیجه ─────────────

test('only the owner can see the result page', function () {
    $payment = shopStartedPayment($this->order);
    get(shopCallbackUrl($payment->authority));

    get(route('shop.payment.result', $this->order))->assertRedirect(route('home'));

    actingAs(User::factory()->create());
    get(route('shop.payment.result', $this->order))->assertForbidden();

    actingAs($this->customer);
    get(route('shop.payment.result', $this->order))->assertOk();
});

test('an order without any payment attempt redirects to the order page', function () {
    actingAs($this->customer);

    get(route('shop.payment.result', $this->order))->assertRedirect(route('dashboard.orders.show', $this->order));
});

test('a payment that is still waiting is shown as checking, with a way to look again', function () {
    shopStartedPayment($this->order);
    actingAs($this->customer);

    get(route('shop.payment.result', $this->order))
        ->assertOk()
        ->assertSee(PaymentOutcome::Pending->label())
        ->assertSee('بررسی دوباره')
        ->assertDontSee('پرداخت مجدد');
});

test('the result page reads the stored state, so editing the url changes nothing', function () {
    $payment = shopStartedPayment($this->order);
    get(shopCallbackUrl($payment->authority, 'NOK'));
    actingAs($this->customer);

    get(route('shop.payment.result', $this->order) . '?status=paid&Status=OK&outcome=paid')
        ->assertOk()
        ->assertSee(PaymentOutcome::Failed->label())
        ->assertDontSee(PaymentOutcome::Paid->label());
});

test('the result page is not indexed', function () {
    $payment = shopStartedPayment($this->order);
    get(shopCallbackUrl($payment->authority));
    actingAs($this->customer);

    get(route('shop.payment.result', $this->order))->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});
