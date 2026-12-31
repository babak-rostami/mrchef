<?php

use App\Enums\Shop\CartLineProblem;
use App\Enums\Shop\ProductStatus;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Cart;
use App\Models\Shop\CartItem;
use App\Models\User;
use App\Services\Shop\CartService;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Tests\Support\Shop;

use function Pest\Laravel\actingAs;

test('a guest gets a cart with a token cookie on the first add', function () {
    $product = Shop::product();

    app(CartService::class)->add($product->id, null, 2);

    $cart = Cart::sole();

    expect($cart->user_id)->toBeNull()
        ->and($cart->token)->toHaveLength(40)
        ->and(Cookie::hasQueued(config('shop.cart.cookie')))->toBeTrue()
        ->and(CartItem::sole()->quantity)->toBe(2);
});

test('a guest keeps using the same cart as long as the cookie is sent', function () {
    $product = Shop::product();
    $service = app(CartService::class);

    $service->add($product->id, null, 1);
    request()->cookies->set(config('shop.cart.cookie'), Cart::sole()->token);
    $service->add($product->id, null, 1);

    expect(Cart::count())->toBe(1)
        ->and(CartItem::sole()->quantity)->toBe(2);
});

test('the same line is merged while different variants stay separate lines', function () {
    actingAs(User::factory()->create());
    [$product, $variants] = Shop::variantProduct(['500ml' => [250000, 10], '1l' => [450000, 10]]);
    $service = app(CartService::class);

    $service->add($product->id, $variants['500ml']->id, 1);
    $service->add($product->id, $variants['500ml']->id, 2);
    $service->add($product->id, $variants['1l']->id, 1);

    expect(CartItem::count())->toBe(2)
        ->and(CartItem::where('variant_id', $variants['500ml']->id)->sole()->quantity)->toBe(3);
});

test('a variant product needs a variant and a simple product refuses one', function () {
    actingAs(User::factory()->create());
    [$variantProduct, $variants] = Shop::variantProduct();
    $simple = Shop::product();
    $service = app(CartService::class);

    expect(fn () => $service->add($variantProduct->id, null, 1))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('variant_required'));

    expect(fn () => $service->add($simple->id, $variants['500ml']->id, 1))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('variant_invalid'));

    expect(CartItem::count())->toBe(0);
});

test('a variant of another product is rejected', function () {
    actingAs(User::factory()->create());
    [$productA] = Shop::variantProduct();
    [, $variantsB] = Shop::variantProduct();

    expect(fn () => app(CartService::class)->add($productA->id, $variantsB['500ml']->id, 1))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('variant_invalid'));
});

test('an inactive variant can not be bought', function () {
    actingAs(User::factory()->create());
    [$product, $variants] = Shop::variantProduct();
    $variants['500ml']->update(['is_active' => false]);

    expect(fn () => app(CartService::class)->add($product->id, $variants['500ml']->id, 1))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('unavailable'));
});

test('the quantity can not exceed the available stock, even across several adds', function () {
    actingAs(User::factory()->create());
    $product = Shop::product(stock: 3);
    $service = app(CartService::class);

    expect(fn () => $service->add($product->id, null, 4))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('insufficient_stock'));

    $service->add($product->id, null, 3);

    expect(fn () => $service->add($product->id, null, 1))->toThrow(ShopException::class)
        ->and(CartItem::sole()->quantity)->toBe(3);
});

test('the per-line maximum is enforced even when stock is plentiful', function () {
    actingAs(User::factory()->create());
    $product = Shop::product(stock: 500);
    $max = config('shop.cart.max_line_quantity');

    expect(fn () => app(CartService::class)->add($product->id, null, $max + 1))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('max_quantity'));
});

test('products that are not published can not be added', function () {
    actingAs(User::factory()->create());

    foreach ([ProductStatus::Draft, ProductStatus::Inactive] as $status) {
        $product = Shop::product(attributes: ['status' => $status]);

        expect(fn () => app(CartService::class)->add($product->id, null, 1))
            ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('unavailable'));
    }
});

test('the summary reads live prices and flags lines that stopped being buyable', function () {
    actingAs(User::factory()->create());
    $product = Shop::product(price: 100000, stock: 5);
    $service = app(CartService::class);
    $service->add($product->id, null, 2);

    // قیمت از دیتابیس خونده میشه، نه از چیزی که موقع افزودن بوده
    $product->update(['price' => 120000, 'sale_price' => 100000]);
    $line = $service->summary()->lines[0];

    expect($line->unitRegularPrice)->toBe(120000)
        ->and($line->unitPrice)->toBe(100000)
        ->and($line->lineDiscount())->toBe(40000)
        ->and($line->problem)->toBeNull();

    $product->update(['stock' => 1]);
    expect($service->summary()->lines[0]->problem)->toBe(CartLineProblem::InsufficientStock);

    $product->update(['status' => ProductStatus::Draft]);
    expect($service->summary()->lines[0]->problem)->toBe(CartLineProblem::Unavailable);
});

test('a variant line carries its options and the variant price', function () {
    actingAs(User::factory()->create());
    [$product, $variants] = Shop::variantProduct(['1l' => [450000, 5]]);
    app(CartService::class)->add($product->id, $variants['1l']->id, 1);

    $line = app(CartService::class)->summary()->lines[0];

    expect($line->unitPrice)->toBe(450000)
        ->and($line->variantTitle)->toBe('1l')
        ->and($line->options)->toHaveCount(1)
        ->and($line->options[0]->attribute)->toBe('حجم')
        ->and($line->options[0]->value)->toBe('1l');
});

test('setting a quantity to zero removes the line and removing works', function () {
    actingAs(User::factory()->create());
    $first = Shop::product();
    $second = Shop::product();
    $service = app(CartService::class);

    $item = $service->add($first->id, null, 2);
    $other = $service->add($second->id, null, 1);

    $service->updateQuantity($item->id, 5);
    expect(CartItem::find($item->id)->quantity)->toBe(5);

    $service->updateQuantity($item->id, 0);
    $service->remove($other->id);

    expect(CartItem::count())->toBe(0);
});

test('a user can not touch the cart line of someone else', function () {
    $owner = User::factory()->create();
    $product = Shop::product();

    actingAs($owner);
    $item = app(CartService::class)->add($product->id, null, 1);

    actingAs(User::factory()->create());

    expect(fn () => app(CartService::class)->updateQuantity($item->id, 3))->toThrow(ShopException::class);
    app(CartService::class)->remove($item->id);

    expect(CartItem::sole()->quantity)->toBe(1);
});

test('a guest cart is merged into the user cart and then removed', function () {
    $product = Shop::product(stock: 20);
    $service = app(CartService::class);

    $service->add($product->id, null, 2);
    $token = Cart::sole()->token;

    $user = User::factory()->create();
    actingAs($user);
    $service->add($product->id, null, 3);

    $service->mergeGuestCartInto($user, $token);

    expect(Cart::count())->toBe(1)
        ->and(Cart::sole()->user_id)->toBe($user->id)
        ->and(CartItem::sole()->quantity)->toBe(5);
});

test('lines that only exist in the guest cart are moved over', function () {
    $first = Shop::product();
    $second = Shop::product();
    $service = app(CartService::class);

    $service->add($first->id, null, 1);
    request()->cookies->set(config('shop.cart.cookie'), Cart::sole()->token); // مرورگر کوکی رو برمی‌گردونه
    $service->add($second->id, null, 1);

    $token = Cart::sole()->token;
    $user = User::factory()->create();

    $service->mergeGuestCartInto($user, $token);

    expect(Cart::count())->toBe(1)
        ->and(Cart::where('user_id', $user->id)->sole()->items)->toHaveCount(2);
});

test('logging in merges the guest cart through the Login event', function () {
    $product = Shop::product(stock: 20);
    app(CartService::class)->add($product->id, null, 2);
    $token = Cart::sole()->token;

    $user = User::factory()->create(['password' => Hash::make('secret123')]);

    $this->withCookie(config('shop.cart.cookie'), $token)
        ->postJson(route('login'), ['email' => $user->email, 'password' => 'secret123'])
        ->assertOk();

    expect(Cart::count())->toBe(1)
        ->and(Cart::where('user_id', $user->id)->sole()->items->sole()->quantity)->toBe(2);
});

test('a broken guest token never breaks the login', function () {
    $user = User::factory()->create(['password' => Hash::make('secret123')]);

    $this->withCookie(config('shop.cart.cookie'), str_repeat('x', 40))
        ->postJson(route('login'), ['email' => $user->email, 'password' => 'secret123'])
        ->assertOk();

    expect(Cart::count())->toBe(0);
});
