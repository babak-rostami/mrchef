<?php

use App\Enums\Shop\ProductStatus;
use App\Enums\Shop\ShopSettingKey;
use App\Models\Shop\Cart;
use App\Models\Shop\CartItem;
use App\Models\User;
use App\Services\Shop\ShopSettings;
use Tests\Support\Shop;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(fn () => $this->withoutVite());

/** یک سبد مهمان با توکن مشخص می‌سازه و درخواست‌های بعدی تست رو با همون کوکی می‌فرسته */
function shopGuestCart(object $test, string $token = 'g'): Cart
{
    $token = str_pad($token, 40, 'x');
    $cart = Cart::create(['token' => $token]);

    $test->withCookie(config('shop.cart.cookie'), $token);

    return $cart;
}

function shopAddRequest(int $productId, int $quantity = 1, ?int $variantId = null): array
{
    return array_filter(['product_id' => $productId, 'variant_id' => $variantId, 'quantity' => $quantity], fn ($value) => $value !== null);
}

// ───────────── افزودن ─────────────

test('a guest adding a product gets a cart cookie and lands on the cart page', function () {
    $product = Shop::product();

    $response = post(route('shop.cart.add'), shopAddRequest($product->id, 2))
        ->assertRedirect(route('shop.cart.show'))
        ->assertSessionHas('success');

    $cart = Cart::sole();

    expect($cart->user_id)->toBeNull()
        ->and(strlen($cart->token))->toBe(40)
        ->and($cart->items->sole()->quantity)->toBe(2)
        ->and($cart->items->sole()->product_id)->toBe($product->id);

    $response->assertCookie(config('shop.cart.cookie'), $cart->token);
});

test('adding the same product twice sums the quantities in one line', function () {
    $product = Shop::product(stock: 10);
    $cart = shopGuestCart($this);

    post(route('shop.cart.add'), shopAddRequest($product->id, 2));
    post(route('shop.cart.add'), shopAddRequest($product->id, 3));

    expect($cart->items()->count())->toBe(1)->and($cart->items()->sole()->quantity)->toBe(5);
});

test('a logged-in user gets a cart bound to the account, not a cookie', function () {
    $user = User::factory()->create();

    actingAs($user)->post(route('shop.cart.add'), shopAddRequest(Shop::product()->id))->assertSessionHas('success');

    expect(Cart::sole()->user_id)->toBe($user->id)->and(Cart::sole()->token)->toBeNull();
});

test('a variant product needs a variant, and only one of its own', function () {
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 5]]);
    [, $otherVariants] = Shop::variantProduct(['1l' => [450000, 5]]);

    post(route('shop.cart.add'), shopAddRequest($product->id))
        ->assertSessionHas('error', trans('shop.errors.variant_required', [], 'fa'));

    post(route('shop.cart.add'), shopAddRequest($product->id, 1, $otherVariants['1l']->id))->assertSessionHas('error');

    post(route('shop.cart.add'), shopAddRequest($product->id, 1, $variants['500ml']->id))->assertSessionHas('success');

    expect(CartItem::count())->toBe(1)->and(CartItem::sole()->variant_id)->toBe($variants['500ml']->id);
});

test('more than the available stock is refused and nothing is added', function () {
    $product = Shop::product(stock: 3);
    Shop::reservedOrder($product, quantity: 1);

    post(route('shop.cart.add'), shopAddRequest($product->id, 3))->assertSessionHas('error');
    post(route('shop.cart.add'), shopAddRequest($product->id, 2))->assertSessionHas('success');

    expect(CartItem::sole()->quantity)->toBe(2);
});

test('a product that is not on sale can not be added', function (ProductStatus $status) {
    $product = Shop::product(attributes: ['status' => $status]);

    post(route('shop.cart.add'), shopAddRequest($product->id))
        ->assertSessionHas('error', trans('shop.errors.unavailable', [], 'fa'));

    expect(CartItem::count())->toBe(0);
})->with([ProductStatus::Draft, ProductStatus::Inactive]);

test('invalid add requests are rejected by validation', function (array $payload, string $field) {
    post(route('shop.cart.add'), $payload)->assertSessionHasErrors($field);

    expect(CartItem::count())->toBe(0);
})->with([
    'no product' => [['quantity' => 1], 'product_id'],
    'unknown product' => [['product_id' => 999999, 'quantity' => 1], 'product_id'],
    'quantity zero' => [['product_id' => 1, 'quantity' => 0], 'quantity'],
    'quantity above the line limit' => [['product_id' => 1, 'quantity' => 999], 'quantity'],
    'quantity not a number' => [['product_id' => 1, 'quantity' => 'abc'], 'quantity'],
]);

test('adding to the cart is blocked while the shop is closed', function () {
    app(ShopSettings::class)->set(ShopSettingKey::ShopEnabled, false);

    post(route('shop.cart.add'), shopAddRequest(Shop::product()->id))
        ->assertRedirect(route('shop.index'))
        ->assertSessionHas('error', trans('shop.errors.shop_disabled', [], 'fa'));

    $this->postJson(route('shop.cart.add'), shopAddRequest(Shop::product()->id))->assertStatus(503);

    expect(CartItem::count())->toBe(0);
});

// ───────────── صفحه‌ی سبد ─────────────

test('an empty cart page offers a way back to the shop', function () {
    get(route('shop.cart.show'))->assertOk()->assertSee('سبد خرید شما خالی است')->assertSee(route('shop.index'), false);
});

test('the cart page lists the lines with live prices and the totals', function () {
    $product = Shop::product(price: 200000, salePrice: 150000, attributes: ['title' => 'روغن زیتون']);
    $cart = shopGuestCart($this);
    post(route('shop.cart.add'), shopAddRequest($product->id, 2));

    get(route('shop.cart.show'))
        ->assertOk()
        ->assertSee('روغن زیتون')
        ->assertSee('150,000')
        ->assertSee('300,000')
        ->assertSee('href="' . route('shop.checkout.show') . '"', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

test('a price change shows up in the cart right away, because the cart never stores prices', function () {
    $product = Shop::product(price: 100000);
    shopGuestCart($this);
    post(route('shop.cart.add'), shopAddRequest($product->id));

    $product->update(['price' => 120000]);

    get(route('shop.cart.show'))->assertSee('120,000')->assertDontSee('100,000');
});

test('a line that became unavailable is flagged and blocks the checkout button', function () {
    $product = Shop::product(attributes: ['title' => 'محصول ناپدید شده']);
    shopGuestCart($this);
    post(route('shop.cart.add'), shopAddRequest($product->id));

    $product->update(['status' => ProductStatus::Inactive]);

    get(route('shop.cart.show'))
        ->assertOk()
        ->assertSee('role="alert"', false)
        ->assertSee('aria-disabled="true"', false)
        ->assertDontSee('href="' . route('shop.checkout.show') . '"', false);
});

// ───────────── تغییر و حذف ─────────────

test('the quantity of a line can be changed, and zero removes it', function () {
    $product = Shop::product(stock: 10);
    $cart = shopGuestCart($this);
    post(route('shop.cart.add'), shopAddRequest($product->id, 2));
    $item = $cart->items()->sole();

    $this->patch(route('shop.cart.update', $item->id), ['quantity' => 5])->assertSessionHas('success');
    expect($item->fresh()->quantity)->toBe(5);

    $this->patch(route('shop.cart.update', $item->id), ['quantity' => 0])->assertSessionHas('success');
    expect(CartItem::count())->toBe(0);
});

test('a quantity above the stock is refused and the line stays as it was', function () {
    $product = Shop::product(stock: 3);
    $cart = shopGuestCart($this);
    post(route('shop.cart.add'), shopAddRequest($product->id, 2));
    $item = $cart->items()->sole();

    $this->patch(route('shop.cart.update', $item->id), ['quantity' => 4])->assertSessionHas('error');

    expect($item->fresh()->quantity)->toBe(2);
});

test('an invalid quantity is rejected by validation', function (mixed $quantity) {
    $product = Shop::product();
    $cart = shopGuestCart($this);
    post(route('shop.cart.add'), shopAddRequest($product->id, 2));

    $this->patch(route('shop.cart.update', $cart->items()->sole()->id), ['quantity' => $quantity])->assertSessionHasErrors('quantity');

    expect($cart->items()->sole()->quantity)->toBe(2);
})->with(['-1', 'abc', '999', '']);

test('a line can be removed', function () {
    $product = Shop::product();
    $cart = shopGuestCart($this);
    post(route('shop.cart.add'), shopAddRequest($product->id));

    $this->delete(route('shop.cart.remove', $cart->items()->sole()->id))->assertSessionHas('success');

    expect(CartItem::count())->toBe(0);
});

test('a line of somebody else can neither be changed nor removed', function () {
    $product = Shop::product(stock: 10);
    $other = Cart::create(['token' => str_repeat('o', 40)]);
    $foreign = $other->items()->create(['product_id' => $product->id, 'variant_id' => null, 'quantity' => 2]);

    shopGuestCart($this, 'mine');

    $this->patch(route('shop.cart.update', $foreign->id), ['quantity' => 9])->assertSessionHas('error');
    $this->delete(route('shop.cart.remove', $foreign->id));

    expect($foreign->fresh())->not->toBeNull()->and($foreign->fresh()->quantity)->toBe(2);

    // کاربر لاگین‌شده هم همین‌طور
    actingAs(User::factory()->create());
    $this->patch(route('shop.cart.update', $foreign->id), ['quantity' => 9])->assertSessionHas('error');
    $this->delete(route('shop.cart.remove', $foreign->id));

    expect($foreign->fresh()->quantity)->toBe(2);
});

test('cart line routes only accept numeric ids', function () {
    $this->patch('/shop/cart/items/abc', ['quantity' => 1])->assertNotFound();
    $this->delete('/shop/cart/items/abc')->assertNotFound();
});

test('the cart stays editable while the shop is closed, so customers can still clean it up', function () {
    $product = Shop::product();
    $cart = shopGuestCart($this);
    post(route('shop.cart.add'), shopAddRequest($product->id));

    app(ShopSettings::class)->set(ShopSettingKey::ShopEnabled, false);

    get(route('shop.cart.show'))->assertOk()->assertSee('فروشگاه موقتاً بسته است');
    $this->delete(route('shop.cart.remove', $cart->items()->sole()->id))->assertSessionHas('success');

    expect(CartItem::count())->toBe(0);
});
