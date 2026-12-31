<?php

namespace App\Http\Controllers\Frontend\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop\Order;
use App\Support\Shop\DashboardData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * «سفارش‌های من» توی داشبورد مشتری. فقط سفارش‌های خودِ کاربر؛ هر سفارشِ دیگه‌ای ۴۰۳ میده (OrderPolicy).
 * یادداشت‌های داخلی و متن تاریخچه‌ی وضعیت‌ها عمداً هیچ‌وقت به مشتری نشون داده نمیشن.
 */
class OrderController extends Controller
{
    public function __construct(private DashboardData $dashboard) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $orders = Order::query()
            ->where('user_id', $user->getKey())
            ->withSum('items as items_quantity', 'quantity')
            ->latest('id')
            ->paginate(10);

        return view('dashboard.orders.index', $this->dashboard->for($user) + ['orders' => $orders]);
    }

    public function show(Request $request, Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load('items');

        return view('dashboard.orders.show', $this->dashboard->for($request->user()) + [
            'order' => $order,
            'payable' => $order->isPayable() && $order->reserved_until?->isFuture(),
        ]);
    }
}
