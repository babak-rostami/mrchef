<?php

use App\Enums\Shop\OrderStatus;
use App\Http\Requests\shop\AddToCartRequest;
use App\Http\Requests\shop\ChangeOrderStatusRequest;
use App\Http\Requests\shop\CheckoutRequest;
use App\Http\Requests\shop\ShipOrderRequest;
use App\Http\Requests\shop\UpdateCartItemRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\Shop;

/** Form Request رو مستقل از روت اجرا می‌کنه (نرمال‌سازی، مجوز و اعتبارسنجی). */
function runShopRequest(string $class, array $payload, ?User $user = null): FormRequest
{
    $request = $class::create('/shop-test', 'POST', $payload);
    $request->setContainer(app())->setRedirector(app('redirect'));
    $request->setUserResolver(fn () => $user);
    $request->validateResolved();

    return $request;
}

function shopCheckoutPayload(array $overrides = []): array
{
    return array_merge([
        'checkout_token' => (string) Str::uuid(),
        'recipient_name' => 'علی رضایی',
        'recipient_mobile' => '09123456789',
        'address' => 'گیلان، رشت، خیابان نمونه، کوچه ۳، پلاک ۱۲',
        'postal_code' => '',
        'customer_note' => '',
    ], $overrides);
}

// ───────────── تسویه حساب ─────────────

test('a checkout without postal code and note is valid', function () {
    $data = runShopRequest(CheckoutRequest::class, shopCheckoutPayload(), User::factory()->create())->toData();

    expect($data->recipientName)->toBe('علی رضایی')
        ->and($data->recipientMobile)->toBe('09123456789')
        ->and($data->postalCode)->toBeNull()
        ->and($data->customerNote)->toBeNull();
});

test('the checkout input is normalized before validation', function () {
    $data = runShopRequest(CheckoutRequest::class, shopCheckoutPayload([
        'recipient_name' => '  علی    رضایی ',
        'recipient_mobile' => '۰۹۱۲ ۳۴۵ ۶۷۸۹',
        'postal_code' => '۱۲۳۴۵۶۷۸۹۰',
        'customer_note' => '  لطفاً قبل از ارسال تماس بگیرید  ',
    ]), User::factory()->create())->toData();

    expect($data->recipientName)->toBe('علی رضایی')
        ->and($data->recipientMobile)->toBe('09123456789')
        ->and($data->postalCode)->toBe('1234567890')
        ->and($data->customerNote)->toBe('لطفاً قبل از ارسال تماس بگیرید');
});

test('an international mobile format is converted to the local one', function () {
    $data = runShopRequest(CheckoutRequest::class, shopCheckoutPayload(['recipient_mobile' => '+989123456789']), User::factory()->create())->toData();

    expect($data->recipientMobile)->toBe('09123456789');
});

test('invalid checkout data is rejected', function (array $overrides, string $field) {
    try {
        runShopRequest(CheckoutRequest::class, shopCheckoutPayload($overrides), User::factory()->create());
        $this->fail('expected a validation error');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey($field);
    }
})->with([
    'name too short' => [['recipient_name' => 'ab'], 'recipient_name'],
    'mobile malformed' => [['recipient_mobile' => '12345'], 'recipient_mobile'],
    'address too short' => [['address' => 'تهران'], 'address'],
    'address missing' => [['address' => ''], 'address'],
    'postal code too short' => [['postal_code' => '123'], 'postal_code'],
    'token is not a uuid' => [['checkout_token' => 'not-a-uuid'], 'checkout_token'],
]);

test('a guest can not submit the checkout', function () {
    expect(fn () => runShopRequest(CheckoutRequest::class, shopCheckoutPayload()))
        ->toThrow(AuthorizationException::class);
});

// ───────────── سبد خرید ─────────────

test('adding to the cart only needs ids and a quantity', function () {
    $product = Shop::product();

    $request = runShopRequest(AddToCartRequest::class, ['product_id' => $product->id, 'quantity' => 2]);

    expect($request->validated())->toMatchArray(['product_id' => $product->id, 'quantity' => 2]);
});

test('invalid cart input is rejected', function (array $payload, string $field) {
    try {
        runShopRequest(AddToCartRequest::class, $payload);
        $this->fail('expected a validation error');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey($field);
    }
})->with([
    'unknown product' => [['product_id' => 999999, 'quantity' => 1], 'product_id'],
    'unknown variant' => [['product_id' => 1, 'variant_id' => 999999, 'quantity' => 1], 'variant_id'],
    'zero quantity' => [['product_id' => 1, 'quantity' => 0], 'quantity'],
    'missing quantity' => [['product_id' => 1], 'quantity'],
]);

test('the cart quantity is capped by the configured maximum', function () {
    $product = Shop::product();

    expect(fn () => runShopRequest(AddToCartRequest::class, [
        'product_id' => $product->id,
        'quantity' => config('shop.cart.max_line_quantity') + 1,
    ]))->toThrow(ValidationException::class);
});

test('a cart line quantity may be zero (removal) but never negative', function () {
    expect(runShopRequest(UpdateCartItemRequest::class, ['quantity' => 0])->validated())->toBe(['quantity' => 0]);

    expect(fn () => runShopRequest(UpdateCartItemRequest::class, ['quantity' => -1]))
        ->toThrow(ValidationException::class);
});

// ───────────── ادمین ─────────────

test('the tracking code is optional and normalized', function () {
    $admin = User::factory()->admin()->create();

    expect(runShopRequest(ShipOrderRequest::class, ['tracking_code' => ' ۲۴۰۱۲۳ '], $admin)->toData()->trackingCode)->toBe('240123')
        ->and(runShopRequest(ShipOrderRequest::class, ['tracking_code' => ''], $admin)->toData()->trackingCode)->toBeNull()
        ->and(runShopRequest(ShipOrderRequest::class, [], $admin)->toData()->trackingCode)->toBeNull();
});

test('an invalid tracking code is rejected', function (string $code) {
    expect(fn () => runShopRequest(ShipOrderRequest::class, ['tracking_code' => $code], User::factory()->admin()->create()))
        ->toThrow(ValidationException::class);
})->with([
    'spaces inside' => ['abc def'],
    'special characters' => ['abc!@#'],
    'too long' => [str_repeat('1', 65)],
]);

test('only admins can ship an order or change its status', function () {
    $user = User::factory()->create();

    expect(fn () => runShopRequest(ShipOrderRequest::class, [], $user))->toThrow(AuthorizationException::class)
        ->and(fn () => runShopRequest(ChangeOrderStatusRequest::class, ['status' => 'confirmed'], $user))->toThrow(AuthorizationException::class);
});

test('the admin can only pick the statuses that are meant to be set by hand', function () {
    $admin = User::factory()->admin()->create();

    expect(runShopRequest(ChangeOrderStatusRequest::class, ['status' => 'confirmed'], $admin)->toStatus())->toBe(OrderStatus::Confirmed);

    foreach (['pending', 'paid', 'shipped', 'bogus', ''] as $status) {
        expect(fn () => runShopRequest(ChangeOrderStatusRequest::class, ['status' => $status], $admin))
            ->toThrow(ValidationException::class);
    }
});
