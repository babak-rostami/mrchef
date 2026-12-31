<?php

use App\Enums\Shop\OrderPaymentStatus;
use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\PaymentGateway;
use App\Enums\Shop\PaymentStatus;
use App\Enums\Shop\StockState;
use App\Models\Shop\Payment;
use App\Services\Shop\PaymentService;
use Tests\Support\FakePaymentGateway;
use Tests\Support\Shop;

// ───────────── آزادسازی رزروهای منقضی ─────────────

test('unpaid orders past the reservation and the grace period are cancelled and their stock is released', function () {
    $product = Shop::product(stock: 10);
    $expired = Shop::reservedOrder($product, quantity: 2);
    $expired->forceFill(['reserved_until' => now()->subMinutes(60)])->save();

    $this->artisan('shop:release-expired-reservations')->assertSuccessful();

    $fresh = $expired->fresh();

    expect($fresh->status)->toBe(OrderStatus::Cancelled)
        ->and($fresh->stock_state)->toBe(StockState::Released)
        ->and($fresh->histories->last()->note)->toBe(trans('shop.history.cancelled_unpaid', [], 'fa'))
        ->and($product->fresh()->reserved)->toBe(0)
        ->and($product->fresh()->stock)->toBe(10);
});

test('orders still inside the reservation or the grace period are left alone', function () {
    $product = Shop::product(stock: 10);

    $fresh = Shop::reservedOrder($product, quantity: 1);

    $inGrace = Shop::reservedOrder($product, quantity: 1);
    $inGrace->forceFill(['reserved_until' => now()->subMinutes(5)])->save(); // رزرو تموم شده ولی هنوز توی مهلت اضافه است

    $this->artisan('shop:release-expired-reservations')->assertSuccessful();

    expect($fresh->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($inGrace->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($product->fresh()->reserved)->toBe(2);
});

test('a paid order with an old reservation date is not touched', function () {
    FakePaymentGateway::install();
    $product = Shop::product(stock: 10);
    $order = Shop::reservedOrder($product, quantity: 2);

    $payments = app(PaymentService::class);
    $payments->start($order, PaymentGateway::Zarinpal, 'https://shop.test/callback');
    $payments->complete(PaymentGateway::Zarinpal, Payment::sole()->authority, 'OK');

    $order->forceFill(['reserved_until' => now()->subDay()])->save();

    $this->artisan('shop:release-expired-reservations')->assertSuccessful();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($product->fresh()->stock)->toBe(8);
});

// ───────────── پیگیری پرداخت‌هایی که Callback نرسیده ─────────────

test('a payment whose callback never arrived is verified and completed by the reconcile command', function () {
    $gateway = FakePaymentGateway::install();
    $order = Shop::reservedOrder();
    $payments = app(PaymentService::class);

    $payments->start($order, PaymentGateway::Zarinpal, 'https://shop.test/callback');
    $payment = Payment::sole();
    $payment->forceFill(['created_at' => now()->subMinutes(20)])->save();

    $this->artisan('shop:reconcile-payments')->assertSuccessful();

    expect($gateway->verifications)->toHaveCount(1)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);
});

test('reconcile marks a payment the gateway never confirmed as failed', function () {
    $gateway = FakePaymentGateway::install();
    $gateway->verificationResult = FakePaymentGateway::rejected(-51);
    $order = Shop::reservedOrder();

    app(PaymentService::class)->start($order, PaymentGateway::Zarinpal, 'https://shop.test/callback');
    $payment = Payment::sole();
    $payment->forceFill(['created_at' => now()->subMinutes(20)])->save();

    $this->artisan('shop:reconcile-payments')->assertSuccessful();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Failed)
        ->and($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Failed)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending);
});

test('reconcile only looks at pending payments inside its time window', function () {
    $gateway = FakePaymentGateway::install();
    $payments = app(PaymentService::class);

    $tooRecent = Shop::reservedOrder();
    $payments->start($tooRecent, PaymentGateway::Zarinpal, 'https://shop.test/callback');

    $tooOld = Shop::reservedOrder();
    $payments->start($tooOld, PaymentGateway::Zarinpal, 'https://shop.test/callback');
    Payment::where('order_id', $tooOld->id)->first()->forceFill(['created_at' => now()->subHours(7)])->save();

    $withoutAuthority = Shop::reservedOrder();
    $pendingWithoutAuthority = new Payment();
    $pendingWithoutAuthority->forceFill([
        'order_id' => $withoutAuthority->id,
        'gateway' => PaymentGateway::Zarinpal,
        'amount' => 200000,
        'created_at' => now()->subMinutes(30),
    ])->save();

    $this->artisan('shop:reconcile-payments')->assertSuccessful();

    expect($gateway->verifications)->toBe([]);
});

test('a gateway outage during reconcile leaves the payment pending for the next run', function () {
    $gateway = FakePaymentGateway::install();
    $gateway->unreachable = true;
    $order = Shop::reservedOrder();

    app(PaymentService::class)->start($order, PaymentGateway::Zarinpal, 'https://shop.test/callback');
    $payment = Payment::sole();
    $payment->forceFill(['created_at' => now()->subMinutes(20)])->save();

    $this->artisan('shop:reconcile-payments')->assertSuccessful();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending);
});

// ───────────── زمان‌بندی ─────────────

test('both maintenance commands are scheduled', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('shop:release-expired-reservations')
        ->expectsOutputToContain('shop:reconcile-payments')
        ->assertSuccessful();
});
