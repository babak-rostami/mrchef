<?php

use App\Enums\Shop\OrderPaymentStatus;
use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\PaymentGateway;
use App\Enums\Shop\PaymentOutcome;
use App\Enums\Shop\PaymentStatus;
use App\Enums\Shop\ShopSettingKey;
use App\Enums\Shop\StockState;
use App\Events\Shop\OrderStatusChanged;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Order;
use App\Models\Shop\Payment;
use App\Services\Shop\InventoryService;
use App\Services\Shop\OrderStatusService;
use App\Services\Shop\PaymentService;
use App\Services\Shop\ShopSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Tests\Support\FakePaymentGateway;
use Tests\Support\Shop;

const SHOP_TEST_CALLBACK = 'https://shop.test/shop/payment/callback/zarinpal';

beforeEach(function () {
    $this->gateway = FakePaymentGateway::install();
    $this->payments = app(PaymentService::class);
});

/** پرداخت رو شروع می‌کنه و ردیف پرداخت ساخته‌شده رو برمی‌گردونه */
function shopStartPayment(Order $order): Payment
{
    app(PaymentService::class)->start($order, PaymentGateway::Zarinpal, SHOP_TEST_CALLBACK);

    return Payment::query()->where('order_id', $order->id)->latest('id')->firstOrFail();
}

// ───────────── شروع پرداخت ─────────────

test('starting a payment records a pending payment in toman and returns the gateway redirect', function () {
    $order = Shop::reservedOrder(total: 250000);

    $result = $this->payments->start($order, PaymentGateway::Zarinpal, SHOP_TEST_CALLBACK);
    $payment = Payment::sole();

    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->gateway)->toBe(PaymentGateway::Zarinpal)
        ->and($payment->amount)->toBe(250000)
        ->and($payment->order_id)->toBe($order->id)
        ->and($payment->authority)->toBe($result->authority)
        ->and($result->redirectUrl)->toBe('https://gateway.test/pay/' . $result->authority);

    $request = $this->gateway->requests[0];

    expect($this->gateway->requests)->toHaveCount(1)
        ->and($request->amount)->toBe(250000)
        ->and($request->callbackUrl)->toBe(SHOP_TEST_CALLBACK)
        ->and($request->orderNumber)->toBe($order->order_number)
        ->and($request->mobile)->toBe('09123456789')
        ->and($request->description)->toContain((string) $order->order_number);
});

test('an order that can not be paid never reaches the gateway', function (OrderStatus $status) {
    $order = Shop::reservedOrder();
    $order->forceFill(['status' => $status])->save();

    expect(fn () => $this->payments->start($order, PaymentGateway::Zarinpal, SHOP_TEST_CALLBACK))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('order_not_payable'));

    expect(Payment::count())->toBe(0)
        ->and($this->gateway->requests)->toBe([]);
})->with([OrderStatus::Paid, OrderStatus::Cancelled, OrderStatus::Shipped]);

test('a disabled gateway can not be used', function () {
    app(ShopSettings::class)->set(ShopSettingKey::ZarinpalEnabled, false);

    expect(fn () => $this->payments->start(Shop::reservedOrder(), PaymentGateway::Zarinpal, SHOP_TEST_CALLBACK))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('payment_unavailable'));

    expect(Payment::count())->toBe(0);
});

test('a gateway failure marks the attempt as failed and keeps the order payable', function () {
    $order = Shop::reservedOrder();
    $this->gateway->failRequest = true;

    expect(fn () => $this->payments->start($order, PaymentGateway::Zarinpal, SHOP_TEST_CALLBACK))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('payment_unavailable'));

    $payment = Payment::sole();
    $fresh = $order->fresh();

    expect($payment->status)->toBe(PaymentStatus::Failed)
        ->and($payment->gateway_code)->toBe(-9)
        ->and($payment->error_message)->not->toBeNull()
        ->and($fresh->payment_status)->toBe(OrderPaymentStatus::Failed)
        ->and($fresh->isPayable())->toBeTrue();
});

test('starting a payment extends the reservation', function () {
    $order = Shop::reservedOrder();
    $order->forceFill(['reserved_until' => now()->addMinute()])->save();

    $this->payments->start($order, PaymentGateway::Zarinpal, SHOP_TEST_CALLBACK);

    expect($order->fresh()->reserved_until->greaterThan(now()->addMinutes(20)))->toBeTrue();
});

test('an expired reservation is taken again while stock lasts', function () {
    $product = Shop::product(stock: 5);
    $order = Shop::reservedOrder($product, quantity: 2);
    app(InventoryService::class)->release($order);

    expect($product->fresh()->reserved)->toBe(0);

    $this->payments->start($order, PaymentGateway::Zarinpal, SHOP_TEST_CALLBACK);

    expect($order->fresh()->stock_state)->toBe(StockState::Reserved)
        ->and($product->fresh()->reserved)->toBe(2);
});

test('an expired reservation whose stock was sold meanwhile can not be paid', function () {
    $product = Shop::product(stock: 2);
    $order = Shop::reservedOrder($product, quantity: 2);
    app(InventoryService::class)->release($order);
    Shop::reservedOrder($product, quantity: 2); // یک نفر دیگه موجودی رو گرفت

    expect(fn () => $this->payments->start($order, PaymentGateway::Zarinpal, SHOP_TEST_CALLBACK))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('order_expired'));

    expect(Payment::count())->toBe(0)
        ->and($this->gateway->requests)->toBe([]);
});

// ───────────── Callback موفق ─────────────

test('a verified payment marks the order as paid and deducts the stock', function () {
    $product = Shop::product(stock: 10);
    $order = Shop::reservedOrder($product, quantity: 2, total: 200000);
    $payment = shopStartPayment($order);

    $result = $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'OK');

    expect($result->outcome)->toBe(PaymentOutcome::Paid)
        ->and($result->refId)->toBe('123456')
        ->and($result->order->is($order))->toBeTrue();

    $fresh = $order->fresh();
    $payment->refresh();

    expect($fresh->status)->toBe(OrderStatus::Paid)
        ->and($fresh->payment_status)->toBe(OrderPaymentStatus::Paid)
        ->and($fresh->paid_at)->not->toBeNull()
        ->and($fresh->stock_state)->toBe(StockState::Deducted)
        ->and($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->ref_id)->toBe('123456')
        ->and($payment->card_pan)->toBe('502229******5995')
        ->and($payment->paid_at)->not->toBeNull()
        ->and($payment->order_paid_key)->toBe($order->id);

    expect($product->fresh()->stock)->toBe(8)
        ->and($product->fresh()->reserved)->toBe(0);

    $history = $fresh->histories->last();

    expect($history->from_status)->toBe(OrderStatus::Pending)
        ->and($history->to_status)->toBe(OrderStatus::Paid)
        ->and($history->user_id)->toBeNull();

    expect($this->gateway->verifications)->toHaveCount(1)
        ->and($this->gateway->verifications[0]->authority)->toBe($payment->authority)
        ->and($this->gateway->verifications[0]->amount)->toBe(200000);
});

test('the paid event is announced once the order is paid', function () {
    Event::fake([OrderStatusChanged::class]);
    $payment = shopStartPayment(Shop::reservedOrder());

    $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'OK');

    Event::assertDispatched(
        OrderStatusChanged::class,
        fn (OrderStatusChanged $event) => $event->from === OrderStatus::Pending && $event->to === OrderStatus::Paid
    );
});

test('a repeated callback changes nothing and never verifies or deducts twice', function () {
    $product = Shop::product(stock: 10);
    $payment = shopStartPayment(Shop::reservedOrder($product, quantity: 2));

    $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'OK');
    $again = $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'OK');
    $late = $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'NOK');

    expect($again->outcome)->toBe(PaymentOutcome::Paid)
        ->and($late->outcome)->toBe(PaymentOutcome::Paid)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($this->gateway->verifications)->toHaveCount(1)
        ->and($product->fresh()->stock)->toBe(8);
});

test('a callback that is being verified right now is not processed twice', function () {
    $payment = shopStartPayment(Shop::reservedOrder());

    $lock = Cache::lock('shop:payment:verify:' . $payment->id, 30);
    expect($lock->get())->toBeTrue();

    $result = $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'OK');
    $lock->release();

    expect($result->outcome)->toBe(PaymentOutcome::Pending)
        ->and($this->gateway->verifications)->toBe([])
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending);
});

test('an unknown authority is reported as not found', function () {
    $result = $this->payments->complete(PaymentGateway::Zarinpal, 'A' . str_repeat('9', 35), 'OK');

    expect($result->outcome)->toBe(PaymentOutcome::NotFound)
        ->and($result->order)->toBeNull();
});

// ───────────── پرداخت ناموفق، لغو و قطعی درگاه ─────────────

test('a cancelled payment fails the attempt but keeps the order payable and its stock reserved', function () {
    $product = Shop::product(stock: 10);
    $order = Shop::reservedOrder($product, quantity: 2);
    $payment = shopStartPayment($order);

    $result = $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'NOK');

    $fresh = $order->fresh();

    expect($result->outcome)->toBe(PaymentOutcome::Cancelled)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Failed)
        ->and($fresh->payment_status)->toBe(OrderPaymentStatus::Failed)
        ->and($fresh->status)->toBe(OrderStatus::Pending)
        ->and($fresh->stock_state)->toBe(StockState::Reserved)
        ->and($fresh->isPayable())->toBeTrue()
        ->and($product->fresh()->reserved)->toBe(2)
        ->and($this->gateway->verifications)->toBe([]);
});

test('a payment the gateway rejects stays unpaid', function () {
    $product = Shop::product(stock: 10);
    $order = Shop::reservedOrder($product, quantity: 2);
    $payment = shopStartPayment($order);
    $this->gateway->verificationResult = FakePaymentGateway::rejected(-51);

    $result = $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'OK');

    expect($result->outcome)->toBe(PaymentOutcome::Failed)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Failed)
        ->and($payment->fresh()->gateway_code)->toBe(-51)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Failed)
        ->and($product->fresh()->stock)->toBe(10);
});

test('a gateway that does not answer leaves everything untouched until the next try', function () {
    $product = Shop::product(stock: 10);
    $order = Shop::reservedOrder($product, quantity: 2);
    $payment = shopStartPayment($order);

    $this->gateway->unreachable = true;
    $first = $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'OK');

    expect($first->outcome)->toBe(PaymentOutcome::Pending)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Unpaid)
        ->and($product->fresh()->stock)->toBe(10);

    $this->gateway->unreachable = false;
    $second = $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'OK');

    expect($second->outcome)->toBe(PaymentOutcome::Paid)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);
});

test('a successful callback is still honoured after the attempt was marked as failed', function () {
    $order = Shop::reservedOrder();
    $payment = shopStartPayment($order);

    $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'NOK');
    $result = $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'OK');

    expect($result->outcome)->toBe(PaymentOutcome::Paid)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Paid);
});

// ───────────── موارد حاشیه‌ای که نیاز به بررسی ادمین دارن ─────────────

test('a second successful payment for the same order is flagged and never deducts stock again', function () {
    $product = Shop::product(stock: 10);
    $order = Shop::reservedOrder($product, quantity: 2);

    $first = shopStartPayment($order);
    $second = shopStartPayment($order);

    $this->payments->complete(PaymentGateway::Zarinpal, $first->authority, 'OK');
    $result = $this->payments->complete(PaymentGateway::Zarinpal, $second->authority, 'OK');

    expect($result->outcome)->toBe(PaymentOutcome::Paid)
        ->and(Payment::where('status', PaymentStatus::Paid->value)->count())->toBe(2)
        ->and(Payment::whereNotNull('order_paid_key')->count())->toBe(1)
        ->and($second->fresh()->order_paid_key)->toBeNull()
        ->and($second->fresh()->meta)->toBe(['duplicate' => true])
        ->and($product->fresh()->stock)->toBe(8)
        ->and($order->fresh()->histories->last()->note)->toBe(trans('shop.history.duplicate_payment', [], 'fa'));
});

test('the database itself refuses two successful payments for one order', function () {
    $order = Shop::reservedOrder();
    $first = shopStartPayment($order);
    $second = shopStartPayment($order);

    $first->forceFill(['order_paid_key' => $order->id])->save();

    expect(fn () => $second->forceFill(['order_paid_key' => $order->id])->save())
        ->toThrow(Illuminate\Database\UniqueConstraintViolationException::class);
});

test('a payment that arrives after the order was cancelled is recorded and flagged for a refund', function () {
    $product = Shop::product(stock: 10);
    $order = Shop::reservedOrder($product, quantity: 2);
    $payment = shopStartPayment($order);

    app(OrderStatusService::class)->transition($order, OrderStatus::Cancelled);
    expect($product->fresh()->reserved)->toBe(0);

    $result = $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'OK');

    $fresh = $order->fresh();

    expect($result->outcome)->toBe(PaymentOutcome::Paid)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($fresh->status)->toBe(OrderStatus::Cancelled)
        ->and($fresh->payment_status)->toBe(OrderPaymentStatus::Paid)
        ->and($fresh->paid_at)->not->toBeNull()
        ->and($fresh->histories->last()->note)->toBe(trans('shop.history.payment_after_close', [], 'fa'))
        ->and($product->fresh()->stock)->toBe(10)
        ->and($product->fresh()->reserved)->toBe(0);
});

test('a paid order whose stock was sold meanwhile is paid but flagged for manual follow-up', function () {
    $product = Shop::product(stock: 2);
    $order = Shop::reservedOrder($product, quantity: 2);
    $payment = shopStartPayment($order);

    app(InventoryService::class)->release($order);
    Shop::reservedOrder($product, quantity: 2); // موجودی به یک نفر دیگه رسید

    $result = $this->payments->complete(PaymentGateway::Zarinpal, $payment->authority, 'OK');

    $fresh = $order->fresh();

    expect($result->outcome)->toBe(PaymentOutcome::Paid)
        ->and($fresh->status)->toBe(OrderStatus::Paid)
        ->and($fresh->payment_status)->toBe(OrderPaymentStatus::Paid)
        ->and($fresh->stock_state)->toBe(StockState::Released)
        ->and($fresh->histories->last()->note)->toBe(trans('shop.history.payment_stock_shortage', [], 'fa'))
        ->and($product->fresh()->stock)->toBe(2);
});
