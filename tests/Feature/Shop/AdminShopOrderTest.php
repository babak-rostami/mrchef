<?php

use App\Enums\Shop\OrderPaymentStatus;
use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\PaymentGateway;
use App\Enums\Shop\PaymentStatus;
use App\Enums\Shop\ReviewReason;
use App\Enums\Shop\StockState;
use App\Models\Shop\Order;
use App\Models\Shop\OrderNote;
use App\Models\Shop\OrderStatusHistory;
use App\Models\Shop\Payment;
use App\Models\User;
use App\Services\Shop\InventoryService;
use App\Services\Shop\OrderAdminService;
use App\Services\Shop\PaymentService;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakePaymentGateway;
use Tests\Support\Shop;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create(['name' => 'مدیر فروشگاه']);
    $this->actingAs($this->admin);
});

/** سفارش با وضعیت دلخواه؛ برای وضعیت‌های بعد از پرداخت، پرداخت و کسر موجودی هم ثبت‌شده فرض میشه */
function shopAdminOrder(OrderStatus $status = OrderStatus::Paid, array $state = [], ?User $customer = null): Order
{
    $product = Shop::product(price: 1000, stock: 20, attributes: ['title' => 'روغن زیتون فرابکر']);
    $order = Shop::reservedOrder($product, quantity: 2, total: 2000, user: $customer ?? User::factory()->create(['name' => 'مشتری تست']));

    $afterPayment = ! in_array($status, [OrderStatus::Pending, OrderStatus::Cancelled], true);

    $order->forceFill(array_merge([
        'status' => $status,
        'payment_status' => $afterPayment ? OrderPaymentStatus::Paid : OrderPaymentStatus::Unpaid,
        'stock_state' => $afterPayment ? StockState::Deducted : $order->stock_state,
        'paid_at' => $afterPayment ? now() : null,
    ], $state))->save();

    return $order->fresh();
}

function shopAdminPayment(Order $order, PaymentStatus $status, array $state = []): Payment
{
    static $sequence = 0;
    $sequence++;

    $payment = new Payment();
    $payment->forceFill(array_merge([
        'order_id' => $order->id,
        'gateway' => PaymentGateway::Zarinpal,
        'authority' => 'A' . str_pad((string) $sequence, 35, '0', STR_PAD_LEFT),
        'amount' => $order->total,
        'status' => $status,
        'order_paid_key' => $status === PaymentStatus::Paid ? $order->id : null,
        'ref_id' => $status === PaymentStatus::Paid ? (string) (900000 + $sequence) : null,
        'paid_at' => $status === PaymentStatus::Paid ? now() : null,
    ], $state))->save();

    return $payment;
}

// ───────────── دسترسی ─────────────

test('only admins reach the order pages and actions', function () {
    $order = shopAdminOrder();
    actingAs(User::factory()->create());

    get(route('admin.shop.orders.index'))->assertRedirect(route('home'));
    get(route('admin.shop.orders.show', $order->order_number))->assertRedirect(route('home'));
    post(route('admin.shop.orders.status', $order->order_number), ['status' => 'confirmed'])->assertRedirect(route('home'));
    post(route('admin.shop.orders.ship', $order->order_number))->assertRedirect(route('home'));
    post(route('admin.shop.orders.notes.store', $order->order_number), ['body' => 'یادداشت'])->assertRedirect(route('home'));
    post(route('admin.shop.orders.review.resolve', $order->order_number))->assertRedirect(route('home'));

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)->and(OrderNote::count())->toBe(0);
});

test('a guest gets the same redirect even for an order that does not exist', function () {
    auth()->logout();

    get('/admin_page/shop/orders/999999')->assertRedirect(route('home'));
    get('/admin_page/shop/orders/1')->assertRedirect(route('home'));
});

// ───────────── لیست ─────────────

test('the list shows every order with its recipient, status and total, newest first', function () {
    $older = shopAdminOrder(OrderStatus::Paid);
    $newer = shopAdminOrder(OrderStatus::Pending);

    $response = get(route('admin.shop.orders.index'))
        ->assertOk()
        ->assertSee('#' . $older->order_number)
        ->assertSee('#' . $newer->order_number)
        ->assertSee('علی رضایی')
        ->assertSee(OrderStatus::Pending->label())
        ->assertSee('2,000')
        ->assertSee('href="' . route('admin.shop.orders.show', $older->order_number) . '"', false);

    expect(strpos($response->getContent(), '#' . $newer->order_number))
        ->toBeLessThan(strpos($response->getContent(), '#' . $older->order_number));
});

test('the search finds orders by number, recipient, mobile and tracking code, with persian digits too', function () {
    $first = shopAdminOrder(OrderStatus::Shipped, ['recipient_name' => 'سارا احمدی', 'recipient_mobile' => '09121110000', 'tracking_code' => 'RR123456789IR']);
    $second = shopAdminOrder(OrderStatus::Paid, ['recipient_name' => 'بهزاد کریمی', 'recipient_mobile' => '09352220000']);

    $find = fn (string $term) => get(route('admin.shop.orders.index', ['q' => $term]))->assertOk();

    $find('#' . $first->order_number)->assertSee('سارا احمدی')->assertDontSee('بهزاد کریمی');
    $find(strtr((string) $second->order_number, '0123456789', '۰۱۲۳۴۵۶۷۸۹'))->assertSee('بهزاد کریمی')->assertDontSee('سارا احمدی');
    $find('احمدی')->assertSee('سارا احمدی')->assertDontSee('بهزاد کریمی');
    $find('09352220000')->assertSee('بهزاد کریمی')->assertDontSee('سارا احمدی');
    $find('۰۹۳۵۲۲۲۰۰۰۰')->assertSee('بهزاد کریمی');
    $find('rr123456789')->assertSee('سارا احمدی')->assertDontSee('بهزاد کریمی');
    $find('نامی که وجود نداره')->assertSee('سفارشی با این مشخصات پیدا نشد');
});

test('the list can be filtered by order status and payment status', function () {
    shopAdminOrder(OrderStatus::Paid, ['recipient_name' => 'گیرنده الف']);
    shopAdminOrder(OrderStatus::Pending, ['recipient_name' => 'گیرنده ب']);
    shopAdminOrder(OrderStatus::Shipped, ['recipient_name' => 'گیرنده ج']);

    get(route('admin.shop.orders.index', ['status' => 'pending']))->assertSee('گیرنده ب')->assertDontSee('گیرنده الف')->assertDontSee('گیرنده ج');
    get(route('admin.shop.orders.index', ['status' => 'shipped']))->assertSee('گیرنده ج')->assertDontSee('گیرنده ب');
    get(route('admin.shop.orders.index', ['payment' => 'unpaid']))->assertSee('گیرنده ب')->assertDontSee('گیرنده الف')->assertDontSee('گیرنده ج');
    get(route('admin.shop.orders.index', ['payment' => 'paid', 'status' => 'shipped']))->assertSee('گیرنده ج')->assertDontSee('گیرنده ب')->assertDontSee('گیرنده الف');
});

test('unknown or malformed filters never break the list', function () {
    shopAdminOrder();

    get('/admin_page/shop/orders?status=hacked&payment[]=x&review=zzz&q[]=y&page=abc')->assertOk();
});

test('the review filter shows each kind of order that needs attention and hides resolved ones', function () {
    $clean = shopAdminOrder(OrderStatus::Paid, ['recipient_name' => 'سفارش سالم']);

    $afterClose = shopAdminOrder(OrderStatus::Cancelled, ['recipient_name' => 'بعد از لغو', 'payment_status' => OrderPaymentStatus::Paid]);

    $shortage = shopAdminOrder(OrderStatus::Paid, ['recipient_name' => 'کمبود موجودی', 'stock_state' => StockState::Released]);

    $duplicate = shopAdminOrder(OrderStatus::Paid, ['recipient_name' => 'پرداخت تکراری']);
    shopAdminPayment($duplicate, PaymentStatus::Paid);
    shopAdminPayment($duplicate, PaymentStatus::Paid, ['order_paid_key' => null, 'meta' => ['duplicate' => true]]);

    $resolved = shopAdminOrder(OrderStatus::Cancelled, ['recipient_name' => 'رسیدگی‌شده', 'payment_status' => OrderPaymentStatus::Paid, 'review_resolved_at' => now()]);

    $names = fn (string $review) => collect(get(route('admin.shop.orders.index', ['review' => $review]))->assertOk()->viewData('orders')->items())->pluck('recipient_name')->sort()->values()->all();

    expect($names(OrderAdminService::REVIEW_ANY))->toBe(collect(['بعد از لغو', 'کمبود موجودی', 'پرداخت تکراری'])->sort()->values()->all())
        ->and($names(ReviewReason::PaymentAfterClose->value))->toBe(['بعد از لغو'])
        ->and($names(ReviewReason::StockShortage->value))->toBe(['کمبود موجودی'])
        ->and($names(ReviewReason::DuplicatePayment->value))->toBe(['پرداخت تکراری']);
});

test('the list marks orders that need review with their reason', function () {
    shopAdminOrder(OrderStatus::Cancelled, ['payment_status' => OrderPaymentStatus::Paid]);

    get(route('admin.shop.orders.index'))->assertOk()->assertSee(ReviewReason::PaymentAfterClose->label());
});

test('the header counters show how many orders wait for processing and for review', function () {
    shopAdminOrder(OrderStatus::Paid);
    shopAdminOrder(OrderStatus::Confirmed);
    shopAdminOrder(OrderStatus::Shipped);
    shopAdminOrder(OrderStatus::Cancelled, ['payment_status' => OrderPaymentStatus::Paid]);

    expect(app(OrderAdminService::class)->counts())->toBe(['to_process' => 2, 'needs_review' => 1]);

    get(route('admin.shop.orders.index'))->assertViewHas('counts', ['to_process' => 2, 'needs_review' => 1]);
});

test('the list is paginated and needs a constant number of queries', function () {
    config(['shop.catalog.admin_per_page' => 5]);

    foreach (range(1, 8) as $i) {
        shopAdminOrder();
    }

    get(route('admin.shop.orders.index'))->assertViewHas('orders', fn ($page) => count($page->items()) === 5 && $page->total() === 8);

    DB::enableQueryLog();
    get(route('admin.shop.orders.index', ['page' => 2]))->assertOk();

    expect(count(DB::getQueryLog()))->toBeLessThan(18);
});

// ───────────── جزئیات ─────────────

test('the order page shows items, totals, customer, payments, history and notes', function () {
    $order = shopAdminOrder(OrderStatus::Paid, ['postal_code' => '1234567890', 'customer_note' => 'لطفاً زنگ بزنید']);
    shopAdminPayment($order, PaymentStatus::Paid, ['card_pan' => '603799******1234']);
    OrderNote::create(['order_id' => $order->id, 'user_id' => $this->admin->id, 'body' => 'یادداشت داخلی تست']);
    OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => OrderStatus::Pending, 'to_status' => OrderStatus::Paid, 'user_id' => $this->admin->id, 'note' => 'تایید دستی']);

    get(route('admin.shop.orders.show', $order->order_number))
        ->assertOk()
        ->assertSee('روغن زیتون فرابکر')
        ->assertSee('2,000')
        ->assertSee('علی رضایی')
        ->assertSee('09123456789')
        ->assertSee('رشت')
        ->assertSee('1234567890')
        ->assertSee('لطفاً زنگ بزنید')
        ->assertSee('603799******1234')
        ->assertSee('یادداشت داخلی تست')
        ->assertSee('تایید دستی')
        ->assertSee('مدیر فروشگاه')
        ->assertSee('مشتری تست');
});

test('an order number that does not exist, or is not a plain number, is a 404', function () {
    get(route('admin.shop.orders.show', 999999))->assertNotFound();
    get('/admin_page/shop/orders/abc')->assertNotFound();
    get('/admin_page/shop/orders/-5')->assertNotFound();
    get('/admin_page/shop/orders/99999999999999999999')->assertNotFound();
});

test('orders needing review show the reasons with what to do, a clean order shows none', function () {
    $clean = shopAdminOrder(OrderStatus::Paid);
    $closed = shopAdminOrder(OrderStatus::Cancelled, ['payment_status' => OrderPaymentStatus::Paid]);

    get(route('admin.shop.orders.show', $clean->order_number))->assertOk()->assertDontSee('رسیدگی شد (خروج از صف بررسی)');

    get(route('admin.shop.orders.show', $closed->order_number))
        ->assertOk()
        ->assertSee(ReviewReason::PaymentAfterClose->label())
        ->assertSee(ReviewReason::PaymentAfterClose->hint())
        ->assertSee('رسیدگی شد (خروج از صف بررسی)');
});

test('an extra successful payment is marked in the payments table', function () {
    $order = shopAdminOrder(OrderStatus::Paid);
    shopAdminPayment($order, PaymentStatus::Paid);
    shopAdminPayment($order, PaymentStatus::Paid, ['order_paid_key' => null]);

    get(route('admin.shop.orders.show', $order->order_number))
        ->assertOk()
        ->assertSee('پرداخت اضافه')
        ->assertSee(ReviewReason::DuplicatePayment->label());
});

test('the available actions follow the status of the order', function () {
    $paid = shopAdminOrder(OrderStatus::Paid);
    $shipped = shopAdminOrder(OrderStatus::Shipped, ['tracking_code' => 'RR111', 'shipped_at' => now()]);
    $cancelled = shopAdminOrder(OrderStatus::Cancelled);

    get(route('admin.shop.orders.show', $paid->order_number))
        ->assertOk()
        ->assertSee('action="' . route('admin.shop.orders.status', $paid->order_number) . '"', false)
        ->assertSee('action="' . route('admin.shop.orders.ship', $paid->order_number) . '"', false)
        ->assertSee('لغو سفارش')
        ->assertDontSee('action="' . route('admin.shop.orders.tracking', $paid->order_number) . '"', false);

    get(route('admin.shop.orders.show', $shipped->order_number))
        ->assertOk()
        ->assertSee('action="' . route('admin.shop.orders.tracking', $shipped->order_number) . '"', false)
        ->assertSee('value="RR111"', false)
        ->assertSee('ثبت مرجوعی')
        ->assertDontSee('action="' . route('admin.shop.orders.ship', $shipped->order_number) . '"', false);

    get(route('admin.shop.orders.show', $cancelled->order_number))->assertOk()->assertSee('وضعیت این سفارش نهایی است');
});

// ───────────── تغییر وضعیت ─────────────

test('an admin moves an order forward and the history remembers who did it', function () {
    $order = shopAdminOrder(OrderStatus::Paid);

    post(route('admin.shop.orders.status', $order->order_number), ['status' => 'confirmed'])
        ->assertRedirect(route('admin.shop.orders.show', $order->order_number))
        ->assertSessionHas('success');

    $history = $order->fresh()->histories->last();

    expect($order->fresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($history->to_status)->toBe(OrderStatus::Confirmed)
        ->and($history->from_status)->toBe(OrderStatus::Paid)
        ->and($history->user_id)->toBe($this->admin->id);
});

test('a jump the status machine does not allow is refused with a message', function () {
    $order = shopAdminOrder(OrderStatus::Pending);

    post(route('admin.shop.orders.status', $order->order_number), ['status' => 'ready_to_ship'])->assertSessionHas('error');

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});

test('shipped, paid and unknown statuses can not be set through the status form', function (string $status) {
    $order = shopAdminOrder(OrderStatus::ReadyToShip);

    post(route('admin.shop.orders.status', $order->order_number), ['status' => $status])->assertSessionHasErrors('status');

    expect($order->fresh()->status)->toBe(OrderStatus::ReadyToShip);
})->with(['shipped', 'paid', 'pending', 'nonsense', '']);

test('cancelling an unpaid order gives its reserved stock back', function () {
    $product = Shop::product(stock: 10);
    $order = Shop::reservedOrder($product, quantity: 3, user: User::factory()->create());

    expect($product->fresh()->reserved)->toBe(3);

    post(route('admin.shop.orders.status', $order->order_number), ['status' => 'cancelled'])->assertSessionHas('success');

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($product->fresh()->reserved)->toBe(0)
        ->and($product->fresh()->stock)->toBe(10);
});

// ───────────── ارسال و کد رهگیری ─────────────

test('shipping with a tracking code makes the order shipped and saves the code', function () {
    $order = shopAdminOrder(OrderStatus::ReadyToShip);

    post(route('admin.shop.orders.ship', $order->order_number), ['tracking_code' => 'RR123456789IR'])->assertSessionHas('success');

    $fresh = $order->fresh();

    expect($fresh->status)->toBe(OrderStatus::Shipped)
        ->and($fresh->tracking_code)->toBe('RR123456789IR')
        ->and($fresh->shipped_at)->not->toBeNull()
        ->and($fresh->histories->last()->note)->toContain('RR123456789IR')
        ->and($fresh->histories->last()->user_id)->toBe($this->admin->id);
});

test('the tracking code is optional when shipping', function () {
    $order = shopAdminOrder(OrderStatus::Paid);

    post(route('admin.shop.orders.ship', $order->order_number), ['tracking_code' => ''])->assertSessionHas('success');

    expect($order->fresh()->status)->toBe(OrderStatus::Shipped)->and($order->fresh()->tracking_code)->toBeNull();
});

test('a bad tracking code is rejected and the order stays as it was', function (string $code) {
    $order = shopAdminOrder(OrderStatus::ReadyToShip);

    post(route('admin.shop.orders.ship', $order->order_number), ['tracking_code' => $code])->assertSessionHasErrors('tracking_code');

    expect($order->fresh()->status)->toBe(OrderStatus::ReadyToShip);
})->with(['with spaces' => 'RR 123', 'persian letters' => 'کدرهگیری', 'too long' => str_repeat('1', 65), 'symbols' => 'RR#123']);

test('persian digits in the tracking code are converted', function () {
    $order = shopAdminOrder(OrderStatus::Paid);

    post(route('admin.shop.orders.ship', $order->order_number), ['tracking_code' => '۲۴۰۱۲۳۴۵۶'])->assertSessionHasNoErrors();

    expect($order->fresh()->tracking_code)->toBe('240123456');
});

test('an order that is not ready can not be shipped', function () {
    $order = shopAdminOrder(OrderStatus::Pending);

    post(route('admin.shop.orders.ship', $order->order_number), ['tracking_code' => 'RR1'])->assertSessionHas('error');

    expect($order->fresh()->status)->toBe(OrderStatus::Pending)->and($order->fresh()->tracking_code)->toBeNull();
});

test('the tracking code of a shipped order can be changed and cleared, with history', function () {
    $order = shopAdminOrder(OrderStatus::Shipped, ['tracking_code' => 'OLD111', 'shipped_at' => now()]);

    put(route('admin.shop.orders.tracking', $order->order_number), ['tracking_code' => 'NEW222'])->assertSessionHas('success');
    expect($order->fresh()->tracking_code)->toBe('NEW222')->and($order->fresh()->histories->last()->note)->toContain('NEW222');

    put(route('admin.shop.orders.tracking', $order->order_number), ['tracking_code' => ''])->assertSessionHas('success');
    expect($order->fresh()->tracking_code)->toBeNull()
        ->and($order->fresh()->status)->toBe(OrderStatus::Shipped);
});

test('a tracking code can only be set on a shipped order', function () {
    $order = shopAdminOrder(OrderStatus::Processing);

    put(route('admin.shop.orders.tracking', $order->order_number), ['tracking_code' => 'RR1'])->assertSessionHas('error');

    expect($order->fresh()->tracking_code)->toBeNull();
});

// ───────────── یادداشت داخلی ─────────────

test('an admin can add internal notes that remember their author', function () {
    $order = shopAdminOrder();

    post(route('admin.shop.orders.notes.store', $order->order_number), ['body' => "  با مشتری تماس گرفته شد  "])
        ->assertRedirect(route('admin.shop.orders.show', $order->order_number) . '#notes')
        ->assertSessionHas('success');

    $note = OrderNote::sole();

    expect($note->body)->toBe('با مشتری تماس گرفته شد')
        ->and($note->order_id)->toBe($order->id)
        ->and($note->user_id)->toBe($this->admin->id);
});

test('invalid notes are rejected', function (string $body) {
    $order = shopAdminOrder();

    post(route('admin.shop.orders.notes.store', $order->order_number), ['body' => $body])->assertSessionHasErrors('body');

    expect(OrderNote::count())->toBe(0);
})->with(['empty' => '', 'only spaces' => '   ', 'one character' => 'ا', 'too long' => str_repeat('ا', 1001)]);

// ───────────── «رسیدگی شد» ─────────────

test('resolving a review takes the order out of the queue and writes it in the history', function () {
    $order = shopAdminOrder(OrderStatus::Cancelled, ['payment_status' => OrderPaymentStatus::Paid]);

    expect(Order::query()->needingReview()->count())->toBe(1);

    post(route('admin.shop.orders.review.resolve', $order->order_number))->assertSessionHas('success');

    $fresh = $order->fresh();

    expect($fresh->review_resolved_at)->not->toBeNull()
        ->and($fresh->reviewReasons())->toBe([])
        ->and(Order::query()->needingReview()->count())->toBe(0)
        ->and($fresh->histories->last()->note)->toBe(trans('shop.history.review_resolved', [], 'fa'))
        ->and($fresh->histories->last()->user_id)->toBe($this->admin->id)
        ->and($fresh->status)->toBe(OrderStatus::Cancelled);

    get(route('admin.shop.orders.show', $order->order_number))->assertDontSee('رسیدگی شد (خروج از صف بررسی)');
});

test('resolving an order that needs no review is harmless and says so', function () {
    $order = shopAdminOrder(OrderStatus::Paid);

    post(route('admin.shop.orders.review.resolve', $order->order_number))->assertSessionHas('info');

    expect($order->fresh()->review_resolved_at)->toBeNull()->and($order->fresh()->histories->count())->toBe($order->histories->count());
});

// ───────────── هماهنگی با جریان واقعی پرداخت ─────────────

test('the three review reasons really come out of the real payment flows', function () {
    FakePaymentGateway::install();
    $payments = app(PaymentService::class);
    $callback = route('shop.payment.callback', 'zarinpal');
    $start = function (Order $order) use ($payments, $callback): Payment {
        $payments->start($order, PaymentGateway::Zarinpal, $callback);

        return Payment::where('order_id', $order->id)->latest('id')->firstOrFail();
    };

    // ۱) دو پرداخت موفق برای یک سفارش
    $duplicate = Shop::reservedOrder(Shop::product(stock: 10), quantity: 1, user: User::factory()->create());
    $first = $start($duplicate);
    $second = $start($duplicate);
    $payments->complete(PaymentGateway::Zarinpal, $first->authority, 'OK');
    $payments->complete(PaymentGateway::Zarinpal, $second->authority, 'OK');

    // ۲) پرداخت بعد از لغو
    $closed = Shop::reservedOrder(Shop::product(stock: 10), quantity: 1, user: User::factory()->create());
    $late = $start($closed);
    app(App\Services\Shop\OrderStatusService::class)->transition($closed, OrderStatus::Cancelled);
    $payments->complete(PaymentGateway::Zarinpal, $late->authority, 'OK');

    // ۳) موجودی بین رزرو و پرداخت به یکی دیگه رسیده
    $shortProduct = Shop::product(stock: 2);
    $short = Shop::reservedOrder($shortProduct, quantity: 2, user: User::factory()->create());
    $pending = $start($short);
    app(InventoryService::class)->release($short);
    Shop::reservedOrder($shortProduct, quantity: 2);
    $payments->complete(PaymentGateway::Zarinpal, $pending->authority, 'OK');

    expect($duplicate->fresh()->reviewReasons())->toBe([ReviewReason::DuplicatePayment])
        ->and($closed->fresh()->reviewReasons())->toBe([ReviewReason::PaymentAfterClose])
        ->and($short->fresh()->reviewReasons())->toBe([ReviewReason::StockShortage]);

    $listed = collect(get(route('admin.shop.orders.index', ['review' => OrderAdminService::REVIEW_ANY]))->viewData('orders')->items())->pluck('id')->sort()->values()->all();

    expect($listed)->toBe(collect([$duplicate->id, $closed->id, $short->id])->sort()->values()->all());
});

test('a fresh warning brings a resolved order back into the review queue', function () {
    FakePaymentGateway::install();
    $payments = app(PaymentService::class);

    $order = Shop::reservedOrder(Shop::product(stock: 10), quantity: 1, user: User::factory()->create());
    $payments->start($order, PaymentGateway::Zarinpal, route('shop.payment.callback', 'zarinpal'));
    $payments->complete(PaymentGateway::Zarinpal, Payment::sole()->authority, 'OK');

    // یک پرداخت دومِ در انتظار هم هست که بعداً (بعد از رسیدگی) تأیید میشه
    $late = shopAdminPayment($order, PaymentStatus::Pending);

    post(route('admin.shop.orders.review.resolve', $order->order_number))->assertSessionHas('info');

    $order->forceFill(['review_resolved_at' => now()])->save();
    $payments->complete(PaymentGateway::Zarinpal, $late->authority, 'OK');

    expect($order->fresh()->review_resolved_at)->toBeNull()
        ->and($order->fresh()->reviewReasons())->toBe([ReviewReason::DuplicatePayment]);
});
