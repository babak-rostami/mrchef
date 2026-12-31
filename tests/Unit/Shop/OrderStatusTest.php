<?php

use App\Enums\Shop\OrderStatus;

test('every status has a label, a badge class and a transition list', function () {
    foreach (OrderStatus::cases() as $status) {
        expect($status->label())->toBeString()->not->toBeEmpty()
            ->and($status->badge())->toBeIn(['success', 'warning', 'danger', 'light'])
            ->and($status->allowedTransitions())->toBeArray();
    }
});

test('an order can move forward step by step or skip ahead, but never backwards', function () {
    expect(OrderStatus::Pending->canTransitionTo(OrderStatus::Paid))->toBeTrue()
        ->and(OrderStatus::Paid->canTransitionTo(OrderStatus::Confirmed))->toBeTrue()
        ->and(OrderStatus::Paid->canTransitionTo(OrderStatus::Shipped))->toBeTrue()
        ->and(OrderStatus::Confirmed->canTransitionTo(OrderStatus::ReadyToShip))->toBeTrue()
        ->and(OrderStatus::Pending->canTransitionTo(OrderStatus::Shipped))->toBeFalse()
        ->and(OrderStatus::Confirmed->canTransitionTo(OrderStatus::Paid))->toBeFalse()
        ->and(OrderStatus::Shipped->canTransitionTo(OrderStatus::Processing))->toBeFalse();
});

test('an order can be cancelled until it is shipped, never after', function () {
    foreach ([OrderStatus::Pending, OrderStatus::Paid, OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::ReadyToShip] as $status) {
        expect($status->canTransitionTo(OrderStatus::Cancelled))->toBeTrue();
    }

    expect(OrderStatus::Shipped->canTransitionTo(OrderStatus::Cancelled))->toBeFalse();
});

test('only shipped orders can be returned', function () {
    foreach (OrderStatus::cases() as $status) {
        expect($status->canTransitionTo(OrderStatus::Returned))->toBe($status === OrderStatus::Shipped);
    }
});

test('cancelled and returned are final', function () {
    expect(OrderStatus::Cancelled->isFinal())->toBeTrue()
        ->and(OrderStatus::Returned->isFinal())->toBeTrue()
        ->and(OrderStatus::Pending->isFinal())->toBeFalse()
        ->and(OrderStatus::Shipped->isFinal())->toBeFalse();
});

test('no status can transition to itself', function () {
    foreach (OrderStatus::cases() as $status) {
        expect($status->canTransitionTo($status))->toBeFalse();
    }
});

test('the admin dropdown never offers pending, paid or shipped', function () {
    $selectable = OrderStatus::adminSelectable();

    expect($selectable)->not->toContain(OrderStatus::Pending)
        ->not->toContain(OrderStatus::Paid)
        ->not->toContain(OrderStatus::Shipped)
        ->toContain(OrderStatus::Cancelled);
});

test('the customer timeline has one label per step and cancelled orders have no step', function () {
    $steps = array_filter(array_map(fn (OrderStatus $status) => $status->timelineIndex(), OrderStatus::cases()), fn ($index) => $index !== null);

    expect(count(OrderStatus::timelineLabels()))->toBe(max($steps) + 1)
        ->and(OrderStatus::Pending->timelineIndex())->toBe(0)
        ->and(OrderStatus::Shipped->timelineIndex())->toBe(count(OrderStatus::timelineLabels()) - 1)
        ->and(OrderStatus::ReadyToShip->timelineIndex())->toBe(OrderStatus::Processing->timelineIndex())
        ->and(OrderStatus::Cancelled->timelineIndex())->toBeNull();
});
