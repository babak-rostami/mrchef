<?php

use App\Enums\Shop\OrderPaymentStatus;
use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\PaymentGateway;
use App\Enums\Shop\PaymentStatus;
use App\Enums\Shop\ReviewReason;
use App\Enums\Shop\StockState;
use App\Models\Shop\Order;
use App\Models\Shop\Payment;
use Tests\Support\Shop;

/*
| ReviewReason دو جا تعریف شده: appliesTo (روی یک سفارش، برای نشان‌ها) و applyTo (روی کوئری، برای فیلتر لیست).
| اگه این دو از هم جدا بشن، ادمین یا سفارشی رو توی لیست نمی‌بینه که نشان داره، یا برعکس. این تست همه‌ی
| ترکیب‌های مهم وضعیت رو می‌سازه و می‌گه هر دو تعریف همیشه یک جواب میدن.
*/

function shopReviewOrder(OrderStatus $status, OrderPaymentStatus $payment, StockState $stock): Order
{
    $order = Shop::draftOrder([[Shop::product(), null, 1]]);
    $order->forceFill(['status' => $status, 'payment_status' => $payment, 'stock_state' => $stock])->save();

    return $order->fresh();
}

function shopReviewPayment(Order $order, PaymentStatus $status, bool $extra = false): void
{
    static $sequence = 0;
    $sequence++;

    (new Payment())->forceFill([
        'order_id' => $order->id,
        'gateway' => PaymentGateway::Zarinpal,
        'authority' => 'R' . str_pad((string) $sequence, 35, '0', STR_PAD_LEFT),
        'amount' => $order->total,
        'status' => $status,
        'order_paid_key' => ($status === PaymentStatus::Paid && ! $extra) ? $order->id : null,
    ])->save();
}

test('the model check and the list query agree for every combination of states', function () {
    $orders = [];

    foreach ([OrderStatus::Pending, OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Cancelled, OrderStatus::Returned] as $status) {
        foreach ([OrderPaymentStatus::Unpaid, OrderPaymentStatus::Paid] as $payment) {
            foreach ([StockState::Reserved, StockState::Deducted, StockState::Released] as $stock) {
                $orders[] = shopReviewOrder($status, $payment, $stock);
            }
        }
    }

    // پرداخت تکراری روی چند سفارش با وضعیت‌های متفاوت
    $withDuplicate = [
        shopReviewOrder(OrderStatus::Paid, OrderPaymentStatus::Paid, StockState::Deducted),
        shopReviewOrder(OrderStatus::Shipped, OrderPaymentStatus::Paid, StockState::Deducted),
        shopReviewOrder(OrderStatus::Pending, OrderPaymentStatus::Unpaid, StockState::Reserved),
    ];
    foreach ($withDuplicate as $order) {
        shopReviewPayment($order, PaymentStatus::Paid);
        shopReviewPayment($order, PaymentStatus::Paid, extra: true);
    }

    // سفارش با یک پرداخت موفقِ عادی و یک پرداخت ناموفق: تکراری نیست
    $normal = shopReviewOrder(OrderStatus::Paid, OrderPaymentStatus::Paid, StockState::Deducted);
    shopReviewPayment($normal, PaymentStatus::Paid);
    shopReviewPayment($normal, PaymentStatus::Failed);

    $all = [...$orders, ...$withDuplicate, $normal];

    foreach (ReviewReason::cases() as $reason) {
        $byQuery = $reason->applyTo(Order::query())->pluck('id')->sort()->values()->all();
        $byModel = collect($all)
            ->map(fn (Order $order) => Order::query()->find($order->id))
            ->filter(fn (Order $order) => $reason->appliesTo($order))
            ->pluck('id')->sort()->values()->all();

        expect($byQuery)->toBe($byModel, "{$reason->value}: appliesTo و applyTo باید یکسان باشن");
    }

    // نشان‌های لیست (withExists) با بررسی تکی هم یکی هستن
    $needing = Order::query()->needingReview()->pluck('id')->sort()->values()->all();
    $expected = collect($all)->map(fn (Order $order) => Order::query()->find($order->id))
        ->filter(fn (Order $order) => $order->reviewReasons() !== [])
        ->pluck('id')->sort()->values()->all();

    expect($needing)->toBe($expected)->and($needing)->not->toBe([]);
});

test('each reason matches exactly the states it describes', function () {
    $afterClose = shopReviewOrder(OrderStatus::Cancelled, OrderPaymentStatus::Paid, StockState::Released);
    $shortage = shopReviewOrder(OrderStatus::Paid, OrderPaymentStatus::Paid, StockState::Released);
    $healthy = shopReviewOrder(OrderStatus::Paid, OrderPaymentStatus::Paid, StockState::Deducted);
    $unpaidCancelled = shopReviewOrder(OrderStatus::Cancelled, OrderPaymentStatus::Unpaid, StockState::Released);
    $returned = shopReviewOrder(OrderStatus::Returned, OrderPaymentStatus::Paid, StockState::Released);

    expect($afterClose->reviewReasons())->toBe([ReviewReason::PaymentAfterClose])
        ->and($shortage->reviewReasons())->toBe([ReviewReason::StockShortage])
        ->and($healthy->reviewReasons())->toBe([])
        ->and($unpaidCancelled->reviewReasons())->toBe([])
        // سفارش مرجوعی شده: کالا برگشته و پول هم قبلاً طبق روال رسیدگی میشه، هشدار کمبود موجودی نمیده
        ->and($returned->reviewReasons())->toBe([]);
});

test('a resolved order reports no reasons, whatever its state', function () {
    $order = shopReviewOrder(OrderStatus::Cancelled, OrderPaymentStatus::Paid, StockState::Released);
    $order->forceFill(['review_resolved_at' => now()])->save();

    expect($order->fresh()->reviewReasons())->toBe([])->and(Order::query()->needingReview()->count())->toBe(0);
});

test('one order can carry several reasons at once', function () {
    $order = shopReviewOrder(OrderStatus::Paid, OrderPaymentStatus::Paid, StockState::Released);
    shopReviewPayment($order, PaymentStatus::Paid);
    shopReviewPayment($order, PaymentStatus::Paid, extra: true);

    expect($order->fresh()->reviewReasons())->toBe([ReviewReason::DuplicatePayment, ReviewReason::StockShortage]);
});

test('every reason has a label, a hint and a unique value', function () {
    $values = ReviewReason::values();

    expect($values)->toHaveCount(3)->and(array_unique($values))->toBe($values);

    foreach (ReviewReason::cases() as $reason) {
        expect($reason->label())->not->toBe('')->and($reason->hint())->not->toBe('');
    }
});
