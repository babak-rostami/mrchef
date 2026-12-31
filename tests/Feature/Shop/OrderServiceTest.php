<?php

use App\Enums\Shop\OrderPaymentStatus;
use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\ShopSettingKey;
use App\Enums\Shop\StockState;
use App\Events\Shop\OrderPlaced;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Cart;
use App\Models\Shop\CartItem;
use App\Models\Shop\Order;
use App\Models\User;
use App\Services\Shop\CartService;
use App\Services\Shop\OrderService;
use App\Services\Shop\ShopSettings;
use Illuminate\Support\Facades\Event;
use Tests\Support\Shop;

use function Pest\Laravel\actingAs;

test('placing an order snapshots lines, totals and recipient and reserves the stock', function () {
    $user = User::factory()->create();
    actingAs($user);
    $product = Shop::product(price: 200000, stock: 10, salePrice: 150000);
    app(ShopSettings::class)->set(ShopSettingKey::ShippingCost, 40000);
    app(CartService::class)->add($product->id, null, 2);

    $order = app(OrderService::class)->place($user, Cart::sole(), Shop::checkoutData());

    expect($order->order_number)->toBe(1000 + $order->id)
        ->and($order->user_id)->toBe($user->id)
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->payment_status)->toBe(OrderPaymentStatus::Unpaid)
        ->and($order->stock_state)->toBe(StockState::Reserved)
        ->and($order->recipient_name)->toBe('علی رضایی')
        ->and($order->recipient_mobile)->toBe('09123456789')
        ->and($order->postal_code)->toBeNull()
        ->and($order->subtotal)->toBe(400000)
        ->and($order->discount_total)->toBe(100000)
        ->and($order->shipping_cost)->toBe(40000)
        ->and($order->total)->toBe(340000)
        ->and($order->reserved_until->isFuture())->toBeTrue();

    $item = $order->items->sole();

    expect($item->product_id)->toBe($product->id)
        ->and($item->product_title)->toBe($product->title)
        ->and($item->unit_regular_price)->toBe(200000)
        ->and($item->unit_price)->toBe(150000)
        ->and($item->quantity)->toBe(2)
        ->and($item->line_total)->toBe(300000);

    expect($product->fresh()->reserved)->toBe(2)
        ->and($product->fresh()->stock)->toBe(10)
        ->and(CartItem::count())->toBe(0)
        ->and($order->histories)->toHaveCount(1)
        ->and($order->histories->first()->to_status)->toBe(OrderStatus::Pending);
});

test('a variant line stores the variant title and options as a snapshot', function () {
    $user = User::factory()->create();
    actingAs($user);
    [$product, $variants] = Shop::variantProduct(['1l' => [450000, 5]]);
    app(CartService::class)->add($product->id, $variants['1l']->id, 1);

    $order = app(OrderService::class)->place($user, Cart::sole(), Shop::checkoutData());
    $item = $order->items->sole();

    expect($item->variant_id)->toBe($variants['1l']->id)
        ->and($item->variant_title)->toBe('1l')
        ->and($item->unit_price)->toBe(450000)
        ->and($item->options())->toHaveCount(1)
        ->and($item->options()[0]->attribute)->toBe('حجم')
        ->and($variants['1l']->fresh()->reserved)->toBe(1);
});

test('later price or product changes never touch an existing order', function () {
    $user = User::factory()->create();
    actingAs($user);
    $product = Shop::product(price: 100000, stock: 10);
    app(CartService::class)->add($product->id, null, 1);
    $order = app(OrderService::class)->place($user, Cart::sole(), Shop::checkoutData());

    $product->update(['price' => 999999, 'title' => 'عنوان جدید']);

    $item = Order::find($order->id)->items->sole();

    expect($item->unit_price)->toBe(100000)
        ->and($item->product_title)->not->toBe('عنوان جدید')
        ->and(Order::find($order->id)->total)->toBe(100000);
});

test('submitting the same checkout form twice returns the same order and reserves only once', function () {
    $user = User::factory()->create();
    actingAs($user);
    $product = Shop::product(stock: 10);
    app(CartService::class)->add($product->id, null, 2);
    $cart = Cart::sole();
    $data = Shop::checkoutData();

    $first = app(OrderService::class)->place($user, $cart, $data);
    $second = app(OrderService::class)->place($user, $cart, $data);

    expect($second->id)->toBe($first->id)
        ->and(Order::count())->toBe(1)
        ->and($product->fresh()->reserved)->toBe(2);
});

test('an empty cart can not be ordered', function () {
    $user = User::factory()->create();
    $cart = Cart::create(['user_id' => $user->id]);

    expect(fn () => app(OrderService::class)->place($user, $cart, Shop::checkoutData()))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('empty_cart'));

    expect(Order::count())->toBe(0);
});

test('a line that became unavailable blocks the order and nothing is created', function () {
    $user = User::factory()->create();
    actingAs($user);
    $product = Shop::product(stock: 5);
    app(CartService::class)->add($product->id, null, 3);
    $product->update(['stock' => 1]);

    expect(fn () => app(OrderService::class)->place($user, Cart::sole(), Shop::checkoutData()))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('cart_has_problems'));

    expect(Order::count())->toBe(0)
        ->and($product->fresh()->reserved)->toBe(0)
        ->and(CartItem::count())->toBe(1);
});

test('two buyers can not both order the last unit', function () {
    $product = Shop::product(stock: 1);
    $buyerA = User::factory()->create();
    $buyerB = User::factory()->create();

    actingAs($buyerA);
    app(CartService::class)->add($product->id, null, 1);
    actingAs($buyerB);
    app(CartService::class)->add($product->id, null, 1);

    $orders = app(OrderService::class);
    $orders->place($buyerA, Cart::where('user_id', $buyerA->id)->first(), Shop::checkoutData());

    expect(fn () => $orders->place($buyerB, Cart::where('user_id', $buyerB->id)->first(), Shop::checkoutData()))
        ->toThrow(ShopException::class);

    expect(Order::count())->toBe(1)
        ->and($product->fresh()->reserved)->toBe(1);
});

test('a disabled shop refuses new orders', function () {
    $user = User::factory()->create();
    actingAs($user);
    $product = Shop::product();
    app(CartService::class)->add($product->id, null, 1);
    app(ShopSettings::class)->set(ShopSettingKey::ShopEnabled, false);

    expect(fn () => app(OrderService::class)->place($user, Cart::sole(), Shop::checkoutData()))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('shop_disabled'));
});

test('shipping is free once the payable amount reaches the threshold', function () {
    $user = User::factory()->create();
    actingAs($user);
    $settings = app(ShopSettings::class);
    $settings->set(ShopSettingKey::ShippingCost, 40000);
    $settings->set(ShopSettingKey::FreeShippingEnabled, true);
    $settings->set(ShopSettingKey::FreeShippingThreshold, 300000);

    $product = Shop::product(price: 150000, stock: 10);
    app(CartService::class)->add($product->id, null, 2);

    $order = app(OrderService::class)->place($user, Cart::sole(), Shop::checkoutData());

    expect($order->shipping_cost)->toBe(0)
        ->and($order->total)->toBe(300000);
});

test('the cart of another user can not be turned into an order', function () {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    actingAs($owner);
    $product = Shop::product();
    app(CartService::class)->add($product->id, null, 1);

    expect(fn () => app(OrderService::class)->place($stranger, Cart::sole(), Shop::checkoutData()))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('empty_cart'));

    expect(Order::count())->toBe(0);
});

test('the order placed event is dispatched once, even for a repeated submit', function () {
    Event::fake([OrderPlaced::class]);

    $user = User::factory()->create();
    actingAs($user);
    $product = Shop::product();
    app(CartService::class)->add($product->id, null, 1);
    $cart = Cart::sole();
    $data = Shop::checkoutData();

    app(OrderService::class)->place($user, $cart, $data);
    app(OrderService::class)->place($user, $cart, $data);

    Event::assertDispatchedTimes(OrderPlaced::class, 1);
});
