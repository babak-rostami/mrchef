<?php

use App\Enums\Shop\OrderPaymentStatus;
use App\Enums\Shop\OrderStatus;
use App\Models\Shop\Order;
use App\Models\Shop\OrderNote;
use App\Models\Shop\OrderStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\Shop;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function () {
    $this->withoutVite();
    $this->customer = User::factory()->create();
});

function shopCustomerOrder(User $user, array $state = [], int $quantity = 2): Order
{
    $order = Shop::reservedOrder(Shop::product(price: 1000, stock: 20, attributes: ['title' => 'روغن زیتون فرابکر']), quantity: $quantity, total: 2000, user: $user);

    return $state === [] ? $order : tap($order)->forceFill($state)->save();
}

// ───────────── لیست ─────────────

test('the list shows only my own orders, newest first', function () {
    $mine = shopCustomerOrder($this->customer);
    $newer = shopCustomerOrder($this->customer);
    $someoneElses = shopCustomerOrder(User::factory()->create());

    $response = actingAs($this->customer)->get(route('dashboard.orders.index'))->assertOk();

    $response->assertSee((string) $mine->order_number)
        ->assertSee((string) $newer->order_number)
        ->assertDontSee((string) $someoneElses->order_number)
        ->assertSee('href="' . route('dashboard.orders.show', $mine) . '"', false);

    expect(strpos($response->getContent(), '#' . $newer->order_number))
        ->toBeLessThan(strpos($response->getContent(), '#' . $mine->order_number));
});

test('the list shows status, payment state, item count and total', function () {
    shopCustomerOrder($this->customer, ['status' => OrderStatus::Shipped, 'payment_status' => OrderPaymentStatus::Paid], quantity: 3);

    actingAs($this->customer)->get(route('dashboard.orders.index'))
        ->assertOk()
        ->assertSee(OrderStatus::Shipped->label())
        ->assertSee(OrderPaymentStatus::Paid->label())
        ->assertSee('3 عدد کالا')
        ->assertSee('2,000');
});

test('a customer without orders sees a friendly empty state', function () {
    actingAs($this->customer)->get(route('dashboard.orders.index'))
        ->assertOk()
        ->assertSee('هنوز سفارشی ثبت نکرده‌اید')
        ->assertSee(route('shop.index'), false);
});

test('the list is paginated ten per page and needs a constant number of queries', function () {
    foreach (range(1, 12) as $i) {
        shopCustomerOrder($this->customer);
    }

    actingAs($this->customer)->get(route('dashboard.orders.index'))
        ->assertOk()
        ->assertViewHas('orders', fn ($page) => count($page->items()) === 10 && $page->total() === 12);

    DB::enableQueryLog();
    get(route('dashboard.orders.index', ['page' => 2]))->assertOk();

    expect(count(DB::getQueryLog()))->toBeLessThan(16);
});

test('the dashboard pages for orders need a login', function () {
    $order = shopCustomerOrder($this->customer);

    get(route('dashboard.orders.index'))->assertRedirect(route('home'))->assertSessionHas('error');
    get(route('dashboard.orders.show', $order))->assertRedirect(route('home'))->assertSessionHas('error');
});

// ───────────── جزئیات ─────────────

test('an order page shows the items, totals and delivery data of my own order', function () {
    $order = shopCustomerOrder($this->customer);
    $order->forceFill(['postal_code' => '1234567890', 'customer_note' => 'لطفاً زنگ بزنید'])->save();

    actingAs($this->customer)->get(route('dashboard.orders.show', $order))
        ->assertOk()
        ->assertSee('روغن زیتون فرابکر')
        ->assertSee('2,000')
        ->assertSee('علی رضایی')
        ->assertSee('09123456789')
        ->assertSee('رشت')
        ->assertSee('1234567890')
        ->assertSee('لطفاً زنگ بزنید')
        ->assertSee('aria-current="step"', false);
});

test('nobody can see an order of somebody else', function () {
    $order = shopCustomerOrder(User::factory()->create());

    actingAs($this->customer)->get(route('dashboard.orders.show', $order))->assertForbidden();
});

test('an unknown order number is a 404', function () {
    actingAs($this->customer)->get('/dashboard/orders/999999')->assertNotFound();
});

test('even an admin sees only own orders in the customer dashboard', function () {
    $order = shopCustomerOrder($this->customer);

    actingAs(User::factory()->admin()->create())->get(route('dashboard.orders.show', $order))->assertForbidden();
});

test('the order timeline follows the status of the order', function (OrderStatus $status, int $currentStep) {
    $order = shopCustomerOrder($this->customer, ['status' => $status]);

    $html = actingAs($this->customer)->get(route('dashboard.orders.show', $order))->assertOk()->getContent();

    foreach (OrderStatus::timelineLabels() as $label) {
        expect($html)->toContain($label);
    }

    expect(substr_count($html, 'aria-current="step"'))->toBe(1)
        ->and($status->timelineIndex())->toBe($currentStep);
})->with([
    'pending' => [OrderStatus::Pending, 0],
    'paid' => [OrderStatus::Paid, 1],
    'shipped' => [OrderStatus::Shipped, 4],
]);

test('a cancelled or returned order shows a plain notice instead of the timeline', function (OrderStatus $status) {
    $order = shopCustomerOrder($this->customer, ['status' => $status]);

    actingAs($this->customer)->get(route('dashboard.orders.show', $order))
        ->assertOk()
        ->assertSee('این سفارش ' . $status->label() . ' است.')
        ->assertDontSee('aria-current="step"', false);
})->with([OrderStatus::Cancelled, OrderStatus::Returned]);

// ───────────── ارسال و کد رهگیری ─────────────

test('a shipped order shows the tracking code with a copy button', function () {
    $order = shopCustomerOrder($this->customer, [
        'status' => OrderStatus::Shipped,
        'payment_status' => OrderPaymentStatus::Paid,
        'tracking_code' => 'RR123456789IR',
        'shipped_at' => now(),
    ]);

    actingAs($this->customer)->get(route('dashboard.orders.show', $order))
        ->assertOk()
        ->assertSee('سفارش شما ارسال شد')
        ->assertSee('value="RR123456789IR"', false)
        ->assertSee('data-copy-btn', false)
        ->assertSee('کپی کد رهگیری');
});

test('a shipped order without a tracking code says so instead of showing an empty box', function () {
    $order = shopCustomerOrder($this->customer, ['status' => OrderStatus::Shipped, 'payment_status' => OrderPaymentStatus::Paid, 'shipped_at' => now()]);

    actingAs($this->customer)->get(route('dashboard.orders.show', $order))
        ->assertOk()
        ->assertSee('کد رهگیری برای این مرسوله ثبت نشده است')
        ->assertDontSee('data-copy-btn', false);
});

test('the tracking code stays hidden until the order is shipped', function () {
    $order = shopCustomerOrder($this->customer, ['status' => OrderStatus::Processing, 'payment_status' => OrderPaymentStatus::Paid, 'tracking_code' => 'RR111111111IR']);

    actingAs($this->customer)->get(route('dashboard.orders.show', $order))->assertOk()->assertDontSee('RR111111111IR');
});

// ───────────── چیزهایی که مشتری نباید ببینه ─────────────

test('internal notes and the history notes are never shown to the customer', function () {
    $order = shopCustomerOrder($this->customer);
    OrderNote::create(['order_id' => $order->id, 'user_id' => User::factory()->admin()->create()->id, 'body' => 'یادداشت داخلی محرمانه']);
    OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => OrderStatus::Pending, 'to_status' => OrderStatus::Pending, 'note' => 'پرداخت تکراری؛ نیازمند بررسی دستی']);

    actingAs($this->customer)->get(route('dashboard.orders.show', $order))
        ->assertOk()
        ->assertDontSee('یادداشت داخلی محرمانه')
        ->assertDontSee('پرداخت تکراری؛ نیازمند بررسی دستی');
});

// ───────────── پرداخت از صفحه‌ی سفارش ─────────────

test('an unpaid order within its reservation offers payment', function () {
    $order = shopCustomerOrder($this->customer, ['reserved_until' => now()->addMinutes(20)]);

    actingAs($this->customer)->get(route('dashboard.orders.show', $order))
        ->assertOk()
        ->assertSee('پرداخت این سفارش هنوز انجام نشده')
        ->assertSee('action="' . route('shop.payment.start', $order) . '"', false);
});

test('an unpaid order whose reservation ended offers no payment button', function () {
    $order = shopCustomerOrder($this->customer, ['reserved_until' => now()->subMinute()]);

    actingAs($this->customer)->get(route('dashboard.orders.show', $order))
        ->assertOk()
        ->assertSee('مهلت پرداخت این سفارش تمام شده است')
        ->assertDontSee('action="' . route('shop.payment.start', $order) . '"', false);
});

test('a paid or cancelled order offers no payment at all', function (OrderStatus $status, OrderPaymentStatus $payment) {
    $order = shopCustomerOrder($this->customer, ['status' => $status, 'payment_status' => $payment, 'reserved_until' => now()->addMinutes(20)]);

    actingAs($this->customer)->get(route('dashboard.orders.show', $order))
        ->assertOk()
        ->assertDontSee('action="' . route('shop.payment.start', $order) . '"', false)
        ->assertDontSee('مهلت پرداخت این سفارش تمام شده است');
})->with([
    'paid' => [OrderStatus::Paid, OrderPaymentStatus::Paid],
    'cancelled' => [OrderStatus::Cancelled, OrderPaymentStatus::Unpaid],
]);

test('the order pages are not indexed', function () {
    $order = shopCustomerOrder($this->customer);

    actingAs($this->customer)->get(route('dashboard.orders.show', $order))->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    get(route('dashboard.orders.index'))->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});
