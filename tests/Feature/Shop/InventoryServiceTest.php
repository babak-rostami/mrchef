<?php

use App\Enums\Shop\InventoryChangeType;
use App\Enums\Shop\StockState;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\InventoryLog;
use App\Models\User;
use App\Services\Shop\InventoryService;
use Tests\Support\Shop;

test('reserving holds stock without deducting it', function () {
    $product = Shop::product(stock: 5);
    $order = Shop::draftOrder([[$product, null, 2]]);

    app(InventoryService::class)->reserve($order);

    $fresh = $product->fresh();

    expect($fresh->reserved)->toBe(2)
        ->and($fresh->stock)->toBe(5)
        ->and($order->fresh()->stock_state)->toBe(StockState::Reserved);
});

test('reserving a variant line holds the variant stock, not the product', function () {
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 5], '1l' => [450000, 2]]);
    $order = Shop::draftOrder([[$product, $variants['1l'], 2]]);

    app(InventoryService::class)->reserve($order);

    expect($variants['1l']->fresh()->reserved)->toBe(2)
        ->and($variants['500ml']->fresh()->reserved)->toBe(0)
        ->and($product->fresh()->reserved)->toBe(0);
});

test('reserving never oversells and leaves nothing half-reserved', function () {
    $plenty = Shop::product(stock: 5);
    $scarce = Shop::product(stock: 1);
    $order = Shop::draftOrder([[$plenty, null, 2], [$scarce, null, 3]]);

    expect(fn () => app(InventoryService::class)->reserve($order))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('insufficient_stock'));

    expect($plenty->fresh()->reserved)->toBe(0)
        ->and($scarce->fresh()->reserved)->toBe(0)
        ->and($order->fresh()->stock_state)->toBe(StockState::None);
});

test('the last unit can only be reserved once', function () {
    $product = Shop::product(stock: 1);
    $inventory = app(InventoryService::class);

    $inventory->reserve(Shop::draftOrder([[$product, null, 1]]));

    expect(fn () => $inventory->reserve(Shop::draftOrder([[$product, null, 1]])))->toThrow(ShopException::class);
    expect($product->fresh()->reserved)->toBe(1);
});

test('the product summary follows reservations', function () {
    $product = Shop::product(stock: 2);
    $inventory = app(InventoryService::class);
    $order = Shop::draftOrder([[$product, null, 2]]);

    $inventory->reserve($order);
    expect($product->fresh()->in_stock)->toBeFalse();

    $inventory->release($order);
    expect($product->fresh()->in_stock)->toBeTrue();
});

test('commit turns the reservation into a permanent deduction exactly once', function () {
    $product = Shop::product(stock: 5);
    $order = Shop::draftOrder([[$product, null, 2]]);
    $inventory = app(InventoryService::class);
    $inventory->reserve($order);

    expect($inventory->commit($order))->toBeTrue()
        ->and($inventory->commit($order))->toBeTrue();

    $fresh = $product->fresh();

    expect($fresh->stock)->toBe(3)
        ->and($fresh->reserved)->toBe(0)
        ->and($fresh->sales_count)->toBe(2)
        ->and($order->fresh()->stock_state)->toBe(StockState::Deducted)
        ->and(InventoryLog::where('order_id', $order->id)->count())->toBe(1)
        ->and(InventoryLog::where('order_id', $order->id)->first()->quantity_change)->toBe(-2);
});

test('a paid order whose reservation expired is still fulfilled while stock lasts', function () {
    $product = Shop::product(stock: 5);
    $order = Shop::draftOrder([[$product, null, 2]]);
    $inventory = app(InventoryService::class);

    $inventory->reserve($order);
    $inventory->release($order);

    expect($inventory->commit($order))->toBeTrue()
        ->and($product->fresh()->stock)->toBe(3);
});

test('a paid order is reported when the stock was taken in the meantime', function () {
    $product = Shop::product(stock: 2);
    $inventory = app(InventoryService::class);

    $expired = Shop::draftOrder([[$product, null, 2]]);
    $inventory->reserve($expired);
    $inventory->release($expired);

    $other = Shop::draftOrder([[$product, null, 2]]);
    $inventory->reserve($other);

    expect($inventory->commit($expired))->toBeFalse();

    $fresh = $product->fresh();

    expect($fresh->stock)->toBe(2)
        ->and($fresh->reserved)->toBe(2)
        ->and($expired->fresh()->stock_state)->toBe(StockState::Released);
});

test('releasing a reservation gives the units back and does nothing the second time', function () {
    $product = Shop::product(stock: 5);
    $order = Shop::draftOrder([[$product, null, 2]]);
    $inventory = app(InventoryService::class);
    $inventory->reserve($order);

    $inventory->release($order);
    $inventory->release($order);

    expect($product->fresh()->reserved)->toBe(0)
        ->and($product->fresh()->stock)->toBe(5)
        ->and($order->fresh()->stock_state)->toBe(StockState::Released);
});

test('releasing an already deducted order restocks it and logs the return', function () {
    $product = Shop::product(stock: 5);
    $order = Shop::draftOrder([[$product, null, 2]]);
    $inventory = app(InventoryService::class);
    $inventory->reserve($order);
    $inventory->commit($order);

    $inventory->release($order);
    $inventory->release($order);

    expect($product->fresh()->stock)->toBe(5)
        ->and(InventoryLog::where('order_id', $order->id)->where('type', InventoryChangeType::OrderCancelled->value)->count())->toBe(1);
});

test('an admin adjustment sets the stock and is logged with the actor', function () {
    $admin = User::factory()->admin()->create();
    $product = Shop::product(stock: 5);

    app(InventoryService::class)->adjust($product, 8, $admin->id, 'ورود کالای جدید');

    $log = InventoryLog::sole();

    expect($product->fresh()->stock)->toBe(8)
        ->and($log->quantity_change)->toBe(3)
        ->and($log->stock_after)->toBe(8)
        ->and($log->type)->toBe(InventoryChangeType::Adjustment)
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->note)->toBe('ورود کالای جدید');
});

test('adjusting a variant logs the product and the variant', function () {
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 4]]);

    app(InventoryService::class)->adjust($variants['500ml'], 1);

    $log = InventoryLog::sole();

    expect($variants['500ml']->fresh()->stock)->toBe(1)
        ->and($log->variant_id)->toBe($variants['500ml']->id)
        ->and($log->product_id)->toBe($product->id)
        ->and($log->quantity_change)->toBe(-3);
});

test('the stock can not be adjusted below what is reserved, and an unchanged value logs nothing', function () {
    $product = Shop::product(stock: 5);
    $inventory = app(InventoryService::class);
    $inventory->reserve(Shop::draftOrder([[$product, null, 3]]));

    expect(fn () => $inventory->adjust($product, 2))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('stock_below_reserved'));

    $inventory->adjust($product, 5);

    expect(InventoryLog::count())->toBe(0);
});
