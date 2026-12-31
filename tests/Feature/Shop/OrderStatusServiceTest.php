<?php

use App\DTOs\Shop\ShipOrderData;
use App\Enums\Shop\InventoryChangeType;
use App\Enums\Shop\OrderPaymentStatus;
use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\StockState;
use App\Events\Shop\OrderStatusChanged;
use App\Events\Shop\OrderTrackingUpdated;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\InventoryLog;
use App\Models\Shop\Order;
use App\Models\User;
use App\Services\Shop\InventoryService;
use App\Services\Shop\OrderStatusService;
use Illuminate\Support\Facades\Event;
use Tests\Support\Shop;

function shopOrderWithStatus(OrderStatus $status, bool $reserve = false): Order
{
    $product = Shop::product(stock: 5);
    $order = Shop::draftOrder([[$product, null, 2]]);

    if ($reserve) {
        app(InventoryService::class)->reserve($order);
    }

    $order->forceFill(['status' => $status])->save();

    return $order;
}

test('moving forward records the history with the actor', function () {
    $admin = User::factory()->admin()->create();
    $order = shopOrderWithStatus(OrderStatus::Paid);

    $updated = app(OrderStatusService::class)->transition($order, OrderStatus::Confirmed, $admin, 'تأیید شد');

    $history = $updated->histories->last();

    expect($updated->status)->toBe(OrderStatus::Confirmed)
        ->and($history->from_status)->toBe(OrderStatus::Paid)
        ->and($history->to_status)->toBe(OrderStatus::Confirmed)
        ->and($history->user_id)->toBe($admin->id)
        ->and($history->note)->toBe('تأیید شد');
});

test('shipping stores the tracking code and the shipping time', function () {
    $order = shopOrderWithStatus(OrderStatus::Confirmed);

    $shipped = app(OrderStatusService::class)->ship($order, new ShipOrderData('240123456789'));

    expect($shipped->status)->toBe(OrderStatus::Shipped)
        ->and($shipped->tracking_code)->toBe('240123456789')
        ->and($shipped->shipped_at)->not->toBeNull()
        ->and($shipped->histories->last()->note)->toContain('240123456789');
});

test('an order can be shipped without a tracking code', function () {
    $order = shopOrderWithStatus(OrderStatus::ReadyToShip);

    $shipped = app(OrderStatusService::class)->ship($order, new ShipOrderData());

    expect($shipped->status)->toBe(OrderStatus::Shipped)
        ->and($shipped->tracking_code)->toBeNull()
        ->and($shipped->shipped_at)->not->toBeNull();
});

test('an unpaid order can not be shipped', function () {
    $order = shopOrderWithStatus(OrderStatus::Pending);

    expect(fn () => app(OrderStatusService::class)->ship($order, new ShipOrderData()))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('invalid_transition'));

    expect($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($order->fresh()->shipped_at)->toBeNull()
        ->and($order->histories()->count())->toBe(0);
});

test('a final order can not move anywhere', function () {
    $order = shopOrderWithStatus(OrderStatus::Cancelled);

    expect(fn () => app(OrderStatusService::class)->transition($order, OrderStatus::Confirmed))
        ->toThrow(ShopException::class);
});

test('cancelling an unpaid order releases its reservation', function () {
    $order = shopOrderWithStatus(OrderStatus::Pending, reserve: true);
    $product = $order->items->first()->product;

    expect($product->fresh()->reserved)->toBe(2);

    app(OrderStatusService::class)->transition($order, OrderStatus::Cancelled);

    expect($product->fresh()->reserved)->toBe(0)
        ->and($product->fresh()->stock)->toBe(5)
        ->and($order->fresh()->stock_state)->toBe(StockState::Released)
        ->and($order->fresh()->status)->toBe(OrderStatus::Cancelled);
});

test('cancelling a paid order puts the stock back', function () {
    $order = shopOrderWithStatus(OrderStatus::Paid, reserve: true);
    $product = $order->items->first()->product;
    app(InventoryService::class)->commit($order);

    expect($product->fresh()->stock)->toBe(3);

    app(OrderStatusService::class)->transition($order, OrderStatus::Cancelled);

    expect($product->fresh()->stock)->toBe(5)
        ->and(InventoryLog::where('type', InventoryChangeType::OrderCancelled->value)->count())->toBe(1);
});

test('a shipped order can be returned without touching the stock', function () {
    $order = shopOrderWithStatus(OrderStatus::Paid, reserve: true);
    $product = $order->items->first()->product;
    app(InventoryService::class)->commit($order);
    app(OrderStatusService::class)->ship($order, new ShipOrderData());

    app(OrderStatusService::class)->transition($order, OrderStatus::Returned);

    expect($order->fresh()->status)->toBe(OrderStatus::Returned)
        ->and($product->fresh()->stock)->toBe(3);
});

test('a shipped order can not be cancelled', function () {
    $order = shopOrderWithStatus(OrderStatus::Shipped);

    expect(fn () => app(OrderStatusService::class)->transition($order, OrderStatus::Cancelled))
        ->toThrow(ShopException::class);
});

test('the tracking code can only be edited after shipping and can be cleared again', function () {
    $service = app(OrderStatusService::class);

    $notShipped = shopOrderWithStatus(OrderStatus::Confirmed);
    expect(fn () => $service->updateTracking($notShipped, new ShipOrderData('123')))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('tracking_needs_shipped'));

    $shipped = $service->ship(shopOrderWithStatus(OrderStatus::Confirmed), new ShipOrderData());

    $service->updateTracking($shipped, new ShipOrderData('987654'));
    expect($shipped->fresh()->tracking_code)->toBe('987654');

    $service->updateTracking($shipped, new ShipOrderData());
    expect($shipped->fresh()->tracking_code)->toBeNull()
        ->and($shipped->fresh()->status)->toBe(OrderStatus::Shipped);
});

test('status changes and tracking updates are announced through events', function () {
    Event::fake([OrderStatusChanged::class, OrderTrackingUpdated::class]);
    $service = app(OrderStatusService::class);

    $order = $service->ship(shopOrderWithStatus(OrderStatus::Confirmed), new ShipOrderData());
    $service->updateTracking($order, new ShipOrderData('555'));

    Event::assertDispatched(
        OrderStatusChanged::class,
        fn (OrderStatusChanged $event) => $event->from === OrderStatus::Confirmed
            && $event->to === OrderStatus::Shipped
            && $event->order->tracking_code === null
    );
    Event::assertDispatchedTimes(OrderTrackingUpdated::class, 1);
});

test('a failed transition announces nothing', function () {
    Event::fake([OrderStatusChanged::class]);

    try {
        app(OrderStatusService::class)->transition(shopOrderWithStatus(OrderStatus::Pending), OrderStatus::Shipped);
    } catch (ShopException) {
        // انتظار می‌رفت
    }

    Event::assertNotDispatched(OrderStatusChanged::class);
});

test('the payment status is independent of the order status', function () {
    $order = shopOrderWithStatus(OrderStatus::Paid);
    $order->forceFill(['payment_status' => OrderPaymentStatus::Paid])->save();

    app(OrderStatusService::class)->transition($order, OrderStatus::Confirmed);

    expect($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Paid);
});
