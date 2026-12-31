<?php

use App\Models\Shop\Order;
use App\Models\User;
use Tests\Support\Shop;

test('only the owner can view an order', function () {
    $owner = User::factory()->create();
    $order = Shop::draftOrder([[Shop::product(), null, 1]], $owner);

    expect($owner->can('view', $order))->toBeTrue()
        ->and(User::factory()->create()->can('view', $order))->toBeFalse();
});

test('managing orders is limited to admins', function () {
    expect(User::factory()->admin()->create()->can('manage', Order::class))->toBeTrue()
        ->and(User::factory()->create()->can('manage', Order::class))->toBeFalse();
});

test('an order is addressed by its order number', function () {
    $order = Shop::draftOrder([[Shop::product(), null, 1]]);

    expect($order->getRouteKeyName())->toBe('order_number')
        ->and(Order::where('order_number', $order->order_number)->sole()->is($order))->toBeTrue();
});
