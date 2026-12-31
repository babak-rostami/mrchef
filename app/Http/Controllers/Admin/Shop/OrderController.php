<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Enums\Shop\OrderPaymentStatus;
use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\ReviewReason;
use App\Exceptions\Shop\ShopException;
use App\Http\Controllers\Controller;
use App\Http\Requests\shop\ChangeOrderStatusRequest;
use App\Http\Requests\shop\ShipOrderRequest;
use App\Http\Requests\shop\StoreOrderNoteRequest;
use App\Models\Shop\Order;
use App\Services\Shop\OrderAdminService;
use App\Services\Shop\OrderStatusService;
use App\Support\Shop\ListFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * مدیریت سفارش‌ها توی پنل ادمین. دسترسی با میدلور role:admin روی گروه روت‌ها و can:manage توی Form Requestها.
 *
 * سفارش با «شماره سفارش» پیدا میشه، ولی عمداً با route model binding نه: bindingِ ناموفق قبل از میدلور ادمین
 * ۴۰۴ میده و برای مهمان وجود/عدم‌وجود سفارش رو لو میده؛ اینجا اول میدلور اجرا میشه.
 */
class OrderController extends Controller
{
    public function __construct(
        private OrderAdminService $orders,
        private OrderStatusService $statuses,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'q' => ListFilters::text($request, 'q', 100),
            'status' => ListFilters::choice($request, 'status', array_map(fn (OrderStatus $s) => $s->value, OrderStatus::cases())),
            'payment' => ListFilters::choice($request, 'payment', array_map(fn (OrderPaymentStatus $s) => $s->value, OrderPaymentStatus::cases())),
            'review' => ListFilters::choice($request, 'review', [OrderAdminService::REVIEW_ANY, ...ReviewReason::values()]),
        ];

        return view('admin.shop.order.index', [
            'orders' => $this->orders->paginate($filters),
            'filters' => $filters,
            'counts' => $this->orders->counts(),
        ]);
    }

    public function show(string $order): View
    {
        $order = $this->find($order)->load([
            'items',
            'user:id,name,username,email',
            'payments',
            'notes.author:id,name',
            'histories.actor:id,name',
        ]);

        return view('admin.shop.order.show', [
            'order' => $order,
            'reviewReasons' => $order->reviewReasons(),
            'nextStatuses' => array_values(array_filter(
                OrderStatus::adminSelectable(),
                fn (OrderStatus $status) => $order->status->canTransitionTo($status)
            )),
            'canShip' => $order->status->canTransitionTo(OrderStatus::Shipped),
        ]);
    }

    public function changeStatus(ChangeOrderStatusRequest $request, string $order): RedirectResponse
    {
        $order = $this->find($order);

        try {
            $this->statuses->transition($order, $request->toStatus(), $request->user());
        } catch (ShopException $e) {
            return $this->back($order)->with('error', $e->getMessage());
        }

        return $this->back($order)->with('success', 'وضعیت سفارش تغییر کرد.');
    }

    public function ship(ShipOrderRequest $request, string $order): RedirectResponse
    {
        $order = $this->find($order);

        try {
            $this->statuses->ship($order, $request->toData(), $request->user());
        } catch (ShopException $e) {
            return $this->back($order)->with('error', $e->getMessage());
        }

        return $this->back($order)->with('success', 'ارسال سفارش ثبت شد.');
    }

    public function updateTracking(ShipOrderRequest $request, string $order): RedirectResponse
    {
        $order = $this->find($order);

        try {
            $this->statuses->updateTracking($order, $request->toData(), $request->user());
        } catch (ShopException $e) {
            return $this->back($order)->with('error', $e->getMessage());
        }

        return $this->back($order)->with('success', 'شماره رهگیری ذخیره شد.');
    }

    public function addNote(StoreOrderNoteRequest $request, string $order): RedirectResponse
    {
        $order = $this->find($order);

        $this->orders->addNote($order, $request->user(), $request->validated('body'));

        return $this->back($order, '#notes')->with('success', 'یادداشت ثبت شد.');
    }

    public function resolveReview(Request $request, string $order): RedirectResponse
    {
        $order = $this->find($order);

        try {
            $this->orders->resolveReview($order, $request->user());
        } catch (ShopException $e) {
            return $this->back($order)->with('info', $e->getMessage());
        }

        return $this->back($order)->with('success', 'سفارش از صف بررسی خارج شد.');
    }

    private function find(string $orderNumber): Order
    {
        // پارامتر روت فقط عدده؛ این چک جلوی مقدارهای عجیب (مثل علامت منفی یا خیلی بزرگ) رو هم می‌گیره
        if (! ctype_digit($orderNumber) || strlen($orderNumber) > 12) {
            abort(404);
        }

        return Order::query()->where('order_number', (int) $orderNumber)->firstOrFail();
    }

    private function back(Order $order, string $fragment = ''): RedirectResponse
    {
        return redirect(route('admin.shop.orders.show', $order->order_number) . $fragment);
    }
}
